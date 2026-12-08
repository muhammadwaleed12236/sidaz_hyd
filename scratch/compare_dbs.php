<?php

/**
 * READ-ONLY comparison: current DB vs restore-test DB.
 * Only SELECT / information_schema queries. No writes.
 */

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$current = 'binsult1_sidaz_hyd_upd';
$temp = 'sidaz_restore_test';

$keyTables = [
    'customers', 'vendors', 'sales', 'sale_items', 'purchases', 'purchase_items',
    'journal_entries', 'customer_ledgers', 'vendor_ledgers', 'products',
    'settings', 'users', 'accounts', 'employees',
];

function pdo($host, $user, $pass, $db) {
    return new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function tableExists(PDO $pdo, $db, $t) {
    $st = $pdo->prepare('SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema=? AND table_name=?');
    $st->execute([$db, $t]);
    return (int)$st->fetch()['c'] > 0;
}

function columns(PDO $pdo, $db, $t) {
    $st = $pdo->prepare('SELECT column_name FROM information_schema.columns WHERE table_schema=? AND table_name=? ORDER BY ordinal_position');
    $st->execute([$db, $t]);
    return array_column($st->fetchAll(), 'column_name');
}

function scalar(PDO $pdo, $sql) {
    try { $r = $pdo->query($sql)->fetch(PDO::FETCH_NUM); return $r[0] ?? null; }
    catch (\Throwable $e) { return 'ERR: '.$e->getMessage(); }
}

function auditDb(PDO $pdo, $db, $keyTables) {
    $out = ['database' => $db, 'tables_total' => (int)scalar($pdo, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db'"), 'counts' => []];

    foreach ($keyTables as $t) {
        if (tableExists($pdo, $db, $t)) {
            $out['counts'][$t] = (int)scalar($pdo, "SELECT COUNT(*) FROM `$t`");
        } else {
            $out['counts'][$t] = 'MISSING';
        }
    }

    // Opening balances
    if (tableExists($pdo, $db, 'customers')) {
        $out['customers_opening'] = [
            'nonzero' => (int)scalar($pdo, "SELECT COUNT(*) FROM `customers` WHERE opening_balance IS NOT NULL AND opening_balance<>0"),
            'sum' => (float)scalar($pdo, "SELECT COALESCE(SUM(opening_balance),0) FROM `customers`"),
            'positive' => (int)scalar($pdo, "SELECT COUNT(*) FROM `customers` WHERE opening_balance>0"),
            'negative' => (int)scalar($pdo, "SELECT COUNT(*) FROM `customers` WHERE opening_balance<0"),
        ];
        $out['customers_opening_rows'] = $pdo->query("SELECT id, customer_id, customer_name, opening_balance FROM `customers` WHERE opening_balance IS NOT NULL AND opening_balance<>0 ORDER BY id")->fetchAll();
    }
    if (tableExists($pdo, $db, 'vendors')) {
        $cols = columns($pdo, $db, 'vendors');
        if (in_array('opening_balance', $cols, true)) {
            $nameCol = in_array('name', $cols, true) ? 'name' : (in_array('vendor_name', $cols, true) ? 'vendor_name' : null);
            $out['vendors_opening'] = [
                'nonzero' => (int)scalar($pdo, "SELECT COUNT(*) FROM `vendors` WHERE opening_balance IS NOT NULL AND opening_balance<>0"),
                'sum' => (float)scalar($pdo, "SELECT COALESCE(SUM(opening_balance),0) FROM `vendors`"),
            ];
            if ($nameCol) {
                $out['vendors_opening_rows'] = $pdo->query("SELECT id, `$nameCol` AS name, opening_balance FROM `vendors` WHERE opening_balance IS NOT NULL AND opening_balance<>0 ORDER BY id")->fetchAll();
            }
        }
    }

    // Date ranges
    if (tableExists($pdo, $db, 'sales')) {
        $cols = columns($pdo, $db, 'sales');
        $dateCol = in_array('created_at', $cols, true) ? 'created_at' : (in_array('sale_date', $cols, true) ? 'sale_date' : null);
        if ($dateCol) {
            $out['sales_date_range'] = $pdo->query("SELECT MIN(`$dateCol`) AS min_date, MAX(`$dateCol`) AS max_date FROM `sales`")->fetch();
        }
    }
    if (tableExists($pdo, $db, 'journal_entries')) {
        $out['journal_date_range'] = $pdo->query("SELECT MIN(entry_date) AS min_date, MAX(entry_date) AS max_date, COUNT(*) AS rows_total FROM `journal_entries`")->fetch();
        try {
            $out['journal_by_party_type'] = $pdo->query("SELECT party_type, COUNT(*) AS c FROM `journal_entries` GROUP BY party_type ORDER BY c DESC")->fetchAll();
        } catch (\Throwable $e) {}
    }
    if (tableExists($pdo, $db, 'purchases')) {
        $cols = columns($pdo, $db, 'purchases');
        $dateCol = in_array('created_at', $cols, true) ? 'created_at' : (in_array('purchase_date', $cols, true) ? 'purchase_date' : null);
        if ($dateCol) {
            $out['purchases_date_range'] = $pdo->query("SELECT MIN(`$dateCol`) AS min_date, MAX(`$dateCol`) AS max_date FROM `purchases`")->fetch();
        }
    }

    // Duplicate checks
    $dup = [];
    if (tableExists($pdo, $db, 'customers')) {
        $dup['customers.dup_customer_id'] = $pdo->query("SELECT customer_id, COUNT(*) c FROM `customers` WHERE customer_id IS NOT NULL AND customer_id<>'' GROUP BY customer_id HAVING c>1")->fetchAll();
        $dup['customers.dup_id'] = $pdo->query("SELECT id, COUNT(*) c FROM `customers` GROUP BY id HAVING c>1")->fetchAll();
    }
    if (tableExists($pdo, $db, 'sales')) {
        $cols = columns($pdo, $db, 'sales');
        if (in_array('invoice_no', $cols, true)) {
            $dup['sales.dup_invoice_no'] = $pdo->query("SELECT invoice_no, COUNT(*) c FROM `sales` WHERE invoice_no IS NOT NULL AND invoice_no<>'' GROUP BY invoice_no HAVING c>1")->fetchAll();
        }
        $dup['sales.dup_id'] = $pdo->query("SELECT id, COUNT(*) c FROM `sales` GROUP BY id HAVING c>1")->fetchAll();
    }
    $out['duplicates'] = $dup;

    return $out;
}

$pc = pdo($host, $user, $pass, $current);
$pt = pdo($host, $user, $pass, $temp);

$report = [
    'current' => auditDb($pc, $current, $keyTables),
    'restore_test' => auditDb($pt, $temp, $keyTables),
];

// Table set diff
$tc = array_column($pc->query("SELECT table_name FROM information_schema.tables WHERE table_schema='$current' ORDER BY table_name")->fetchAll(), 'table_name');
$tt = array_column($pt->query("SELECT table_name FROM information_schema.tables WHERE table_schema='$temp' ORDER BY table_name")->fetchAll(), 'table_name');
$report['tables_only_in_current'] = array_values(array_diff($tc, $tt));
$report['tables_only_in_dump'] = array_values(array_diff($tt, $tc));

// ID overlap + conflicts for key tables
function rowsById(PDO $pdo, $db, $table, $cols, $has) {
    $sql = 'SELECT '.implode(',', array_map(fn($c)=>"`$c`", $cols)).' FROM `'.$table.'` ORDER BY id';
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

$conflictTables = [
    'customers' => ['id','customer_id','customer_name','opening_balance'],
    'vendors'   => ['id','name','opening_balance'],
    'sales'     => ['id','invoice_no'],
    'purchases' => ['id'],
];

$overlap = [];
foreach ($conflictTables as $t => $cols) {
    if (!tableExists($pc, $current, $t) || !tableExists($pt, $temp, $t)) { continue; }
    $cc = columns($pc, $current, $t);
    $ct = columns($pt, $temp, $t);
    $use = array_values(array_filter($cols, fn($c) => in_array($c, $cc, true) && in_array($c, $ct, true)));
    if (!in_array('id', $use, true)) { continue; }

    $rowsC = rowsById($pc, $current, $t, $use, true);
    $rowsT = rowsById($pt, $temp, $t, $use, true);
    $mapC = []; foreach ($rowsC as $r) { $mapC[(string)$r['id']] = $r; }
    $mapT = []; foreach ($rowsT as $r) { $mapT[(string)$r['id']] = $r; }

    $both = array_values(array_intersect(array_keys($mapC), array_keys($mapT)));
    $onlyC = array_values(array_diff(array_keys($mapC), array_keys($mapT)));
    $onlyT = array_values(array_diff(array_keys($mapT), array_keys($mapC)));

    $diffs = [];
    foreach ($both as $id) {
        if ($mapC[$id] != $mapT[$id]) {
            $diffs[] = ['id'=>$id, 'current'=>$mapC[$id], 'dump'=>$mapT[$id]];
        }
    }

    $overlap[$t] = [
        'ids_in_both' => count($both),
        'ids_only_current' => $onlyC,
        'ids_only_dump' => $onlyT,
        'overlapping_ids_with_differences_count' => count($diffs),
        'overlap_samples' => array_slice($diffs, 0, 15),
    ];
}
$report['id_overlap_and_conflicts'] = $overlap;

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
