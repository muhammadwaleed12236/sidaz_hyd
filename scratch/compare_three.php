<?php

/**
 * READ-ONLY 3-way comparison:
 *   current  = binsult1_sidaz_hyd_upd (live/local)
 *   dump1    = sidaz_restore_test      (binsult1_sidaz (5).sql, Oct 16 18:08)
 *   dump2    = sidaz_restore_test2     (backup_sidaz_testing_prior_import.sql, Oct 16 18:30)
 *
 * Only SELECT / information_schema queries. No writes anywhere.
 */

$host = '127.0.0.1'; $user = 'root'; $pass = '';

$sources = [
    'current' => 'binsult1_sidaz_hyd_upd',
    'dump1'   => 'sidaz_restore_test',
    'dump2'   => 'sidaz_restore_test2',
];

function pdo($host, $user, $pass, $db) {
    return new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
function q($pdo, $sql) { return $pdo->query($sql); }
function scalar($pdo, $sql) {
    try { $r = q($pdo, $sql)->fetch(PDO::FETCH_NUM); return $r[0] ?? null; }
    catch (\Throwable $e) { return 'ERR: '.$e->getMessage(); }
}
function tblExists($pdo, $db, $t) {
    $st = $pdo->prepare('SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=? AND table_name=?');
    $st->execute([$db, $t]); return (int)$st->fetch()['c'] > 0;
}
function cols($pdo, $db, $t) {
    $st = $pdo->prepare('SELECT column_name FROM information_schema.columns WHERE table_schema=? AND table_name=? ORDER BY ordinal_position');
    $st->execute([$db, $t]); return array_column($st->fetchAll(), 'column_name');
}
function tablesOf($pdo, $db) {
    $st = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema=? ORDER BY table_name');
    $st->execute([$db]); return array_column($st->fetchAll(), 'table_name');
}
function pickCol(array $cols, array $candidates) {
    foreach ($candidates as $c) if (in_array($c, $cols, true)) return $c;
    return null;
}

$pdo = [];
$tablesByDb = [];
foreach ($sources as $key => $db) {
    $pdo[$key] = pdo($host, $user, $pass, $db);
    $tablesByDb[$key] = tablesOf($pdo[$key], $db);
}

// Core tables + any inventory/stock tables (union across all DBs)
$core = [
    'customers','vendors','sales','sale_items','purchases','purchase_items',
    'journal_entries','customer_ledgers','vendor_ledgers','products',
    'accounts','account_heads','settings','users','employees',
    'employee_salary_structures','customer_payments','vendor_payments','expenses',
    'transports','sales_officers','zones','warehouses','categories','units',
    'sale_returns','purchase_returns','production_requisitions','formulations',
];
$inventoryTables = [];
foreach ($tablesByDb as $list) {
    foreach ($list as $t) {
        if (preg_match('/stock|inventory/i', $t) && !in_array($t, $inventoryTables, true)) {
            $inventoryTables[] = $t;
        }
    }
}
sort($inventoryTables);
$allTables = array_values(array_unique(array_merge($core, $inventoryTables)));

// ---------- Per-DB audit ----------
$audit = [];
foreach ($sources as $key => $db) {
    $P = $pdo[$key];
    $a = [
        'database' => $db,
        'tables_total' => count($tablesByDb[$key]),
        'views_total' => (int)scalar($P, "SELECT COUNT(*) FROM information_schema.views WHERE table_schema='$db'"),
        'counts' => [],
    ];
    foreach ($allTables as $t) {
        $a['counts'][$t] = tblExists($P, $db, $t) ? (int)scalar($P, "SELECT COUNT(*) FROM `$t`") : 'MISSING';
    }

    // Opening balances
    if (tblExists($P, $db, 'customers')) {
        $a['customers'] = [
            'total' => (int)scalar($P, "SELECT COUNT(*) FROM `customers`"),
            'opening_nonzero' => (int)scalar($P, "SELECT COUNT(*) FROM `customers` WHERE opening_balance IS NOT NULL AND opening_balance<>0"),
            'opening_sum' => (float)scalar($P, "SELECT COALESCE(SUM(opening_balance),0) FROM `customers`"),
            'opening_rows' => q($P, "SELECT id, customer_id, customer_name, opening_balance FROM `customers` WHERE opening_balance IS NOT NULL AND opening_balance<>0 ORDER BY id")->fetchAll(),
        ];
    }
    if (tblExists($P, $db, 'vendors')) {
        $vc = cols($P, $db, 'vendors');
        $name = pickCol($vc, ['name','vendor_name','company_name']);
        $a['vendors'] = [
            'total' => (int)scalar($P, "SELECT COUNT(*) FROM `vendors`"),
            'opening_nonzero' => (int)scalar($P, "SELECT COUNT(*) FROM `vendors` WHERE opening_balance IS NOT NULL AND opening_balance<>0"),
            'opening_sum' => (float)scalar($P, "SELECT COALESCE(SUM(opening_balance),0) FROM `vendors`"),
            'opening_rows' => $name ? q($P, "SELECT id, `$name` AS name, opening_balance FROM `vendors` WHERE opening_balance IS NOT NULL AND opening_balance<>0 ORDER BY id")->fetchAll() : [],
        ];
    }

    // Date ranges
    if (tblExists($P, $db, 'sales')) {
        $sc = cols($P, $db, 'sales');
        $dc = pickCol($sc, ['created_at','sale_date','invoice_date','date']);
        if ($dc) $a['sales_date_range'] = q($P, "SELECT MIN(`$dc`) min_date, MAX(`$dc`) max_date FROM `sales`")->fetch();
    }
    if (tblExists($P, $db, 'purchases')) {
        $pc = cols($P, $db, 'purchases');
        $dc = pickCol($pc, ['created_at','purchase_date','invoice_date','date']);
        if ($dc) $a['purchases_date_range'] = q($P, "SELECT MIN(`$dc`) min_date, MAX(`$dc`) max_date FROM `purchases`")->fetch();
    }
    if (tblExists($P, $db, 'journal_entries')) {
        $a['journal_date_range'] = q($P, "SELECT MIN(entry_date) min_date, MAX(entry_date) max_date, COUNT(*) rows_total FROM `journal_entries`")->fetch();
        $a['journal_by_party_type'] = q($P, "SELECT party_type, COUNT(*) c FROM `journal_entries` GROUP BY party_type ORDER BY c DESC")->fetchAll();
    }

    // Inventory sums
    $inv = [];
    foreach ($inventoryTables as $t) {
        if (!tblExists($P, $db, $t)) continue;
        $tc = cols($P, $db, $t);
        $qc = pickCol($tc, ['quantity','qty','stock','available_quantity','on_hand']);
        $row = ['rows' => (int)scalar($P, "SELECT COUNT(*) FROM `$t`")];
        if ($qc) $row['qty_sum'] = (float)scalar($P, "SELECT COALESCE(SUM(`$qc`),0) FROM `$t`");
        $inv[$t] = $row;
    }
    $a['inventory'] = $inv;

    // Duplicates
    $dups = [];
    if (tblExists($P, $db, 'customers')) {
        $dups['customers.id'] = q($P, "SELECT id, COUNT(*) c FROM `customers` GROUP BY id HAVING c>1")->fetchAll();
        $dups['customers.customer_id'] = q($P, "SELECT customer_id, COUNT(*) c FROM `customers` WHERE customer_id IS NOT NULL AND customer_id<>'' GROUP BY customer_id HAVING c>1")->fetchAll();
    }
    if (tblExists($P, $db, 'vendors')) {
        $dups['vendors.id'] = q($P, "SELECT id, COUNT(*) c FROM `vendors` GROUP BY id HAVING c>1")->fetchAll();
        $vc = cols($P, $db, 'vendors'); $name = pickCol($vc, ['name','vendor_name','company_name']);
        if ($name) $dups['vendors.name'] = q($P, "SELECT `$name` nm, COUNT(*) c FROM `vendors` WHERE `$name` IS NOT NULL AND `$name`<>'' GROUP BY `$name` HAVING c>1")->fetchAll();
    }
    if (tblExists($P, $db, 'sales')) {
        $dups['sales.id'] = q($P, "SELECT id, COUNT(*) c FROM `sales` GROUP BY id HAVING c>1")->fetchAll();
        $sc = cols($P, $db, 'sales');
        if (in_array('invoice_no', $sc, true)) $dups['sales.invoice_no'] = q($P, "SELECT invoice_no, COUNT(*) c FROM `sales` WHERE invoice_no IS NOT NULL AND invoice_no<>'' GROUP BY invoice_no HAVING c>1")->fetchAll();
    }
    if (tblExists($P, $db, 'purchases')) {
        $dups['purchases.id'] = q($P, "SELECT id, COUNT(*) c FROM `purchases` GROUP BY id HAVING c>1")->fetchAll();
        $pc = cols($P, $db, 'purchases');
        if (in_array('invoice_no', $pc, true)) $dups['purchases.invoice_no'] = q($P, "SELECT invoice_no, COUNT(*) c FROM `purchases` WHERE invoice_no IS NOT NULL AND invoice_no<>'' GROUP BY invoice_no HAVING c>1")->fetchAll();
    }
    if (tblExists($P, $db, 'products')) {
        $dups['products.id'] = q($P, "SELECT id, COUNT(*) c FROM `products` GROUP BY id HAVING c>1")->fetchAll();
        $prc = cols($P, $db, 'products');
        $code = pickCol($prc, ['item_code','sku','code','product_code']);
        if ($code) $dups['products.item_code'] = q($P, "SELECT `$code` code, COUNT(*) c FROM `products` WHERE `$code` IS NOT NULL AND `$code`<>'' GROUP BY `$code` HAVING c>1")->fetchAll();
    }
    if (tblExists($P, $db, 'journal_entries')) {
        $dups['journal_entries.id'] = q($P, "SELECT id, COUNT(*) c FROM `journal_entries` GROUP BY id HAVING c>1")->fetchAll();
    }
    $a['duplicates'] = $dups;

    // settings company name
    if (tblExists($P, $db, 'settings')) {
        try {
            $s = q($P, "SELECT value FROM `settings` WHERE `key`='company_name' LIMIT 1")->fetch();
            $a['company_name'] = $s['value'] ?? '(not set)';
        } catch (\Throwable $e) { $a['company_name'] = 'ERR'; }
    }

    $audit[$key] = $a;
}

// ---------- Table set diff ----------
$tableSetDiff = [];
foreach ($sources as $key => $db) {
    $others = [];
    foreach ($sources as $k2 => $d2) if ($k2 !== $key) $others[] = array_diff($tablesByDb[$key], $tablesByDb[$k2]);
    $tableSetDiff[$key] = array_values(array_unique(array_merge([], ...$others)));
}

// ---------- Pairwise conflicts ----------
function rowsById(PDO $P, $db, $table, array $use) {
    $sql = 'SELECT '.implode(',', array_map(fn($c)=>"`$c`", $use)).' FROM `'.$table.'` ORDER BY id';
    return q($P, $sql)->fetchAll(PDO::FETCH_ASSOC);
}

$conflictTables = [
    'customers' => ['id','customer_id','customer_name','opening_balance'],
    'vendors'   => ['id','name','opening_balance'],
    'sales'     => ['id','invoice_no'],
    'purchases' => ['id'],
    'products'  => ['id','item_name','name'],
];

$pairwise = [];
$keys = array_keys($sources);
for ($i = 0; $i < count($keys); $i++) {
    for ($j = $i + 1; $j < count($keys); $j++) {
        $A = $keys[$i]; $B = $keys[$j];
        $pairName = "{$A}_vs_{$B}";
        $pairwise[$pairName] = [];
        foreach ($conflictTables as $t => $pref) {
            $dbA = $sources[$A]; $dbB = $sources[$B];
            if (!tblExists($pdo[$A], $dbA, $t) || !tblExists($pdo[$B], $dbB, $t)) continue;
            $cA = cols($pdo[$A], $dbA, $t); $cB = cols($pdo[$B], $dbB, $t);
            $use = array_values(array_filter($pref, fn($c) => in_array($c, $cA, true) && in_array($c, $cB, true)));
            if (!in_array('id', $use, true)) continue;

            $rA = rowsById($pdo[$A], $dbA, $t, $use);
            $rB = rowsById($pdo[$B], $dbB, $t, $use);
            $mA = []; foreach ($rA as $r) $mA[(string)$r['id']] = $r;
            $mB = []; foreach ($rB as $r) $mB[(string)$r['id']] = $r;
            $both = array_values(array_intersect(array_keys($mA), array_keys($mB)));
            $onlyA = array_values(array_diff(array_keys($mA), array_keys($mB)));
            $onlyB = array_values(array_diff(array_keys($mB), array_keys($mA)));
            $diffs = [];
            foreach ($both as $id) if ($mA[$id] != $mB[$id]) $diffs[] = ['id'=>$id, $A=>$mA[$id], $B=>$mB[$id]];

            $pairwise[$pairName][$t] = [
                'ids_in_both' => count($both),
                'only_in_'.$A => count($onlyA),
                'only_in_'.$B => count($onlyB),
                'only_in_'.$A.'_sample' => array_slice($onlyA, 0, 20),
                'only_in_'.$B.'_sample' => array_slice($onlyB, 0, 20),
                'conflicts' => count($diffs),
                'conflict_samples' => array_slice($diffs, 0, 10),
            ];
        }
    }
}

// ---------- Completeness scoring ----------
$scoreTables = ['customers','vendors','sales','sale_items','purchases','purchase_items','journal_entries','customer_ledgers','vendor_ledgers','products','accounts','employees','customer_payments','vendor_payments','expenses'];
$scores = [];
foreach ($audit as $key => $a) {
    $total = 0;
    foreach ($scoreTables as $t) {
        $c = $a['counts'][$t] ?? 0;
        if (is_int($c)) $total += $c;
    }
    $scores[$key] = ['business_rows' => $total];
}

$report = [
    'sources' => $sources,
    'audit' => $audit,
    'table_set_diff' => $tableSetDiff,
    'pairwise' => $pairwise,
    'completeness' => $scores,
];

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
