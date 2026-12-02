<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ ($isEstimate ?? false) ? 'Estimate' : 'Sales Invoice' }} {{ $sale->invoice_no ?: $sale->id }}</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#14203a;--mute:#6a7690;--line:#e2e7f0;--acc:#0f7a6d;--acc2:#6fd3c3;--accs:#e2f3f0;--accd:#0a5c52;--soft:#f4f7fb;--bg:#e9edf3;box-sizing:border-box;color-scheme:light;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
*{box-sizing:border-box}html{scroll-padding-top:env(safe-area-inset-top,0px)}
body{margin:0;background:var(--bg);color:var(--ink);font:13px/1.55 "Plus Jakarta Sans","Poppins",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:16px}
.tools{max-width:794px;margin:0 auto 12px;display:flex;justify-content:flex-end;gap:10px}
.tools button,.tools a{font:inherit;font-weight:700;border:0;background:var(--acc);color:#fff;padding:10px 20px;border-radius:10px;cursor:pointer;box-shadow:0 4px 12px rgba(15,122,109,.3);text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.tools a.back-btn{background:var(--ink);box-shadow:0 4px 12px rgba(20,32,58,.2)}
.sheet{max-width:794px;margin:0 auto;background:#fff;border-radius:10px;box-shadow:0 12px 36px rgba(15,27,51,.14);overflow:hidden;position:relative}
.band{height:9px;background:linear-gradient(90deg,var(--acc),var(--acc2))}
.top{background:linear-gradient(180deg,#f1faf8,#fff);padding:28px 38px 8px}
.pad{padding:0 38px 28px}
.head{display:flex;justify-content:space-between;gap:20px;align-items:center;flex-wrap:wrap}
.brand{display:flex;gap:14px;align-items:center}
.logo{width:58px;height:58px;border-radius:16px;background:linear-gradient(135deg,var(--acc),var(--acc2));display:grid;place-items:center;color:#fff;font-weight:800;font-size:21px;box-shadow:0 6px 14px rgba(15,122,109,.28)}
.brand h1{margin:0;font-size:25px;letter-spacing:.4px;font-weight:800;text-transform:uppercase}
.brand p{margin:3px 0 0;color:var(--mute);max-width:340px;font-size:12.5px}
.brand .ph{margin-top:4px;font-weight:600;color:var(--accd);font-size:12.5px}
.tag{text-align:right}
.tag .t{display:inline-block;background:var(--accs);color:var(--accd);border:1.5px solid var(--acc);font-weight:800;letter-spacing:2.5px;font-size:15px;padding:9px 20px;border-radius:10px}
.tag .n{margin-top:8px;font:700 17px ui-monospace,Menlo,Consolas,monospace;color:var(--acc)}
.rule{height:1px;margin:20px 0 0;background:repeating-linear-gradient(90deg,#cfd8e6 0 6px,transparent 6px 11px)}
.two{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:22px 0 16px}
@media(max-width:600px){.two{grid-template-columns:1fr}.top,.pad{padding-left:20px;padding-right:20px}}
.box{border:1px solid var(--line);border-radius:14px;padding:15px 18px;background:#fff;box-shadow:0 2px 8px rgba(15,27,51,.04);position:relative}
.box:before{content:"";position:absolute;left:0;top:16px;bottom:16px;width:3px;border-radius:0 3px 3px 0;background:var(--acc)}
.box h3{margin:0 0 8px;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:var(--acc)}
.kv{display:flex;gap:8px;padding:2.5px 0}.kv span{color:var(--mute);min-width:80px}.kv b{font-weight:600}
.st{background:var(--accs);color:var(--acc);font-weight:700;font-size:11px;letter-spacing:.8px;padding:2px 11px;border-radius:999px}
.rem{margin:0 0 18px;background:var(--soft);border-left:4px solid var(--acc);border-radius:8px;padding:11px 16px}
.rem span{color:var(--accd);font-weight:700;margin-right:6px}
.rem.warn{background:#fffbeb;border-left-color:#d97706}
.rem.warn span{color:#b45309}
.ts{overflow-x:auto;border-radius:12px;border:1px solid var(--line)}
table{width:100%;border-collapse:collapse;min-width:600px}
th{background:var(--accs);color:var(--accd);font-size:10.5px;letter-spacing:.9px;text-transform:uppercase;padding:12px 12px;text-align:right;white-space:nowrap;border-bottom:2px solid var(--acc)}
th:first-child,td:first-child{text-align:center;width:42px;color:var(--mute)}
th:nth-child(2),td:nth-child(2){text-align:left}
td{padding:15px 12px;text-align:right;border-bottom:1px solid var(--line);font-variant-numeric:tabular-nums}
td:nth-child(2) b{display:block}td small{color:var(--mute);display:block}
td:last-child{font-weight:800;color:var(--accd)}
tfoot td{background:var(--soft);font-weight:700;border-bottom:0;padding:11px 12px}
tfoot td:last-child{color:var(--accd)}
.bot{display:grid;grid-template-columns:1.1fr 1fr;gap:24px;margin-top:22px}
@media(max-width:600px){.bot{grid-template-columns:1fr}}
.words{background:var(--soft);border-radius:12px;padding:13px 16px;font-size:12px;color:var(--mute)}.words b{display:block;color:var(--ink);font-size:13px;margin-top:2px}
.terms{margin-top:16px}.terms h3{margin:0 0 6px;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:var(--acc)}
.terms p,.terms ul{margin:0;color:var(--mute);font-size:12px}.terms ul{padding-left:16px}
.sum{border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(15,27,51,.04)}
.sum div{display:flex;justify-content:space-between;gap:10px;padding:10px 18px;font-variant-numeric:tabular-nums}
.sum .net{background:var(--soft);font-weight:800;font-size:15.5px;padding:14px 18px;border-bottom:1px solid var(--line)}
.sum .m{color:var(--mute);border-bottom:1px solid var(--line)}
.sum .close{background:linear-gradient(90deg,var(--accs),#f3fbf9);color:var(--accd);font-weight:800;font-size:15px;padding:15px 18px}
.dr{font-size:10.5px;font-weight:700;background:#fde8dc;color:#a53a12;border-radius:5px;padding:1px 7px;margin-left:6px}
.foot{display:flex;justify-content:space-between;align-items:flex-end;margin-top:50px;gap:16px;flex-wrap:wrap}
.sig{width:220px;border-top:1.5px solid var(--ink);padding-top:6px;text-align:center;font-weight:600}
.pr{color:var(--mute);font-size:11px;font-family:ui-monospace,Menlo,Consolas,monospace}
.thx{margin-top:22px;text-align:center;color:var(--accd);font-size:12px;font-weight:600;background:var(--accs);padding:10px;border-radius:10px}
.ret-title{margin:20px 0 8px;font-size:11px;letter-spacing:1.2px;text-transform:uppercase;color:#a53a12;font-weight:800}
@media print{body{background:#fff;padding:0}.tools{display:none}.sheet{box-shadow:none;border-radius:0}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}@page{size:A4;margin:0}}
</style>
</head>
<body>

@php
    $companyName = \App\Models\Setting::get('company_name', 'SIDAZ PHARMACEUTICAL');
    $companyAddress = \App\Models\Setting::get('company_address', 'Hyderabad');
    $companyPhone = \App\Models\Setting::get('company_phone', '+92 317 3836223');

    $words = preg_split('/\s+/', trim($companyName));
    $initials = '';
    foreach ($words as $w) {
        if ($w !== '') {
            $initials .= strtoupper(substr($w, 0, 1));
        }
        if (strlen($initials) >= 2) break;
    }
    if ($initials === '') $initials = 'SP';

    $productionBatches = \App\Models\ProductionBatch::where('sale_id', $sale->id)->get();
    $producedByProduct = $productionBatches->groupBy('product_id')->map(fn($b) => $b->sum('quantity'));

    $totalBookedPcs = 0;
    $totalOutPcs = 0;
    foreach ($saleItems as $item) {
        $ordered = (float) ($item['total_pieces'] > 0 ? $item['total_pieces'] : ($item['qty'] * ($item['pieces_per_box'] ?? 1)));
        $totalBookedPcs += $ordered;
        $pId = $item['product_id'] ?? null;
        $totalOutPcs += (float) ($pId ? ($producedByProduct[$pId] ?? 0) : 0);
    }
    $totalRemPcs = max(0, $totalBookedPcs - $totalOutPcs);
    $hasPartialDispatch = ($totalBookedPcs > 0 && $totalRemPcs > 0 && $totalOutPcs > 0);
@endphp

<div class="tools">
    <a href="{{ route('sale.index') }}" class="back-btn">← Back</a>
    <button onclick="window.print()">🖨 Print / Save PDF</button>
</div>

<div class="sheet">
    <div class="band"></div>

    <div class="top">
        <div class="head">
            <div class="brand">
                <div class="logo">{{ $initials }}</div>
                <div>
                    <h1>{{ $companyName }}</h1>
                    <p>{{ $companyAddress }}</p>
                    <div class="ph">📞 {{ $companyPhone }}</div>
                </div>
            </div>
            <div class="tag">
                <div class="t">{{ ($isEstimate ?? false) ? 'ESTIMATE' : 'SALES INVOICE' }}</div>
                <div class="n">#{{ $sale->invoice_no }}</div>
            </div>
        </div>
        <div class="rule"></div>
    </div>

    <div class="pad">
        @if(!($isEstimate ?? false))
        <div class="two">
            <div class="box">
                <h3>Customer Information</h3>
                <div class="kv"><span>Code</span><b>{{ $sale->customer_relation?->customer_id ?? '—' }}</b></div>
                <div class="kv"><span>Name</span><b>{{ $sale->walkin_name ?? ($sale->customer_relation->customer_name ?? 'Walk-in Customer') }}</b></div>
                <div class="kv"><span>Address</span><b>{{ $sale->customer_relation->address ?? '—' }}</b></div>
                <div class="kv"><span>Mobile</span><b>{{ $sale->customer_relation->mobile ?? '—' }}</b></div>
            </div>
            <div class="box">
                <h3>Invoice Reference</h3>
                <div class="kv"><span>Invoice #</span><b>{{ $sale->invoice_no }}</b></div>
                <div class="kv"><span>Date</span><b>{{ $sale->created_at->format('d/m/Y') }}</b></div>
                <div class="kv"><span>Status</span><b><span class="st">{{ strtoupper($sale->sale_status ?? 'Posted') }}</span></b></div>
            </div>
        </div>
        @endif

        @if($sale->reference)
        <div class="rem"><span>Remarks:</span>{{ $sale->reference }}</div>
        @endif

        @if($sale->return_note)
        <div class="rem"><span>Note:</span>{{ $sale->return_note }}</div>
        @endif

        @if($hasPartialDispatch)
        <div class="rem warn">
            <span>Partial Dispatch:</span>
            Partially Dispatched ({{ number_format($totalOutPcs) }} / {{ number_format($totalBookedPcs) }} Pcs) — Remaining: {{ number_format($totalRemPcs) }} Pcs
        </div>
        @endif

        @php
            $totalOrderedPcs = 0;
            $grossTotal = collect($saleItems)->sum('total');
            $totalDisc = collect($saleItems)->sum('discount_amount');
        @endphp

        <div class="ts">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Description</th>
                        @if($hasPartialDispatch)
                            <th>Booked Qty</th>
                            <th>Current Out</th>
                            <th>Remaining</th>
                            <th>Booking Rate</th>
                        @else
                            <th>Shipped Qty</th>
                            <th>UOM</th>
                            <th>Unit Price</th>
                        @endif
                        <th>Disc</th>
                        <th>Net Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($saleItems as $item)
                        @php
                            $piecesPerBox = (int)($item['pieces_per_box'] ?? 1);
                            if ($piecesPerBox <= 0) $piecesPerBox = 1;

                            $orderedPcs = (float) ($item['total_pieces'] > 0 ? $item['total_pieces'] : ($item['qty'] * $piecesPerBox));
                            $totalOrderedPcs += $orderedPcs;

                            $pId = $item['product_id'] ?? null;
                            $outPcs = (float) ($pId ? ($producedByProduct[$pId] ?? 0) : 0);
                            $remPcs = max(0, $orderedPcs - $outPcs);

                            $unitRate = (float) ($item['price'] > 0 ? $item['price'] : ($item['price_per_piece'] > 0 ? $item['price_per_piece'] : ($orderedPcs > 0 ? $item['total'] / $orderedPcs : 0)));
                            $discAmt  = (float) ($item['discount_amount'] ?? 0);
                            $discPct  = (float) ($item['discount_percent'] ?? 0);
                            $lineTotal = (float) ($item['total'] ?? 0);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <b>{{ $item['item_name'] }}</b>
                                @if(!empty($item['item_code']))
                                    <small>{{ $item['item_code'] }}</small>
                                @endif
                                @if(!empty($item['color']) && is_array($item['color']))
                                    <small>{{ implode(', ', $item['color']) }}</small>
                                @endif
                                @if($piecesPerBox > 1)
                                    <small>Pack: {{ $piecesPerBox }} pcs</small>
                                @endif
                            </td>
                            @if($hasPartialDispatch)
                                <td>{{ number_format($orderedPcs) }} Pcs</td>
                                <td>{{ number_format($outPcs) }} Pcs</td>
                                <td>{{ number_format($remPcs) }} Pcs</td>
                            @else
                                <td>{{ number_format($orderedPcs) }} Pcs</td>
                                <td>Pieces</td>
                            @endif
                            <td>Rs. {{ number_format($unitRate, 2) }}</td>
                            <td>
                                @if($discAmt > 0)
                                    Rs. {{ number_format($discAmt, 2) }}
                                    @if($discPct > 0)
                                        <small>({{ number_format($discPct, 1) }}%)</small>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td>Rs. {{ number_format($lineTotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <td style="text-align:left">Total</td>
                        @if($hasPartialDispatch)
                            <td>{{ number_format($totalBookedPcs) }} Pcs</td>
                            <td>{{ number_format($totalOutPcs) }} Pcs</td>
                            <td>{{ number_format($totalRemPcs) }} Pcs</td>
                            <td></td>
                        @else
                            <td>{{ number_format($totalOrderedPcs) }} Pcs</td>
                            <td></td>
                            <td></td>
                        @endif
                        <td>@if($totalDisc > 0) Rs. {{ number_format($totalDisc, 2) }} @endif</td>
                        <td>Rs. {{ number_format($grossTotal, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @php
            $exchangeReturn = \App\Models\SaleReturn::with('items.product')->where('remarks', 'LIKE', '%Invoice #'.$sale->invoice_no.'%')->first();
            $exchangeReturnedAmount = 0;
            if ($exchangeReturn) {
                $exchangeReturnedAmount = $exchangeReturn->items->sum('line_total');
            }
        @endphp

        @if($exchangeReturn && $exchangeReturn->items->count() > 0)
        <div class="ret-title">Returned Items (Exchange)</div>
        <div class="ts">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Description</th>
                        <th>Qty</th>
                        <th>UOM</th>
                        <th>Price</th>
                        <th>Disc</th>
                        <th>Net Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($exchangeReturn->items as $retItem)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><b>{{ $retItem->product->item_name ?? 'Unknown' }}</b></td>
                        <td>{{ (float)$retItem->qty }} Pcs</td>
                        <td>Pieces</td>
                        <td>Rs. {{ number_format($retItem->price, 2) }}</td>
                        <td>—</td>
                        <td>-Rs. {{ number_format($retItem->line_total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @php
            $netBill      = $sale->total_net;
            $paidAmount   = (float)($sale->cash ?? 0);
            $finalPayable = $netBill - $exchangeReturnedAmount;
            $finalBal     = $previousBalance + $finalPayable - $paidAmount;

            $invoiceTerms = \App\Models\Setting::get('invoice_terms', "Payment due within 30 days. Late payments may incur additional charges.");
            $termLines = array_filter(array_map('trim', explode("\n", $invoiceTerms)));
        @endphp

        <div class="bot">
            <div>
                <div class="words">
                    Amount in words
                    <b>{{ $sale->total_amount_Words ?: '—' }}</b>
                </div>
                <div class="terms">
                    <h3>Terms &amp; Conditions</h3>
                    @if(count($termLines) <= 1)
                        <p>{{ $termLines[0] ?? 'Payment due within 30 days. Late payments may incur additional charges.' }}</p>
                    @else
                        <ul>
                            @foreach($termLines as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="sum">
                @if($totalDisc > 0)
                <div class="m"><span>Gross Total</span><span>Rs. {{ number_format($grossTotal + $totalDisc, 2) }}</span></div>
                <div class="m"><span>Total Discount</span><span>- Rs. {{ number_format($totalDisc, 2) }}</span></div>
                @endif
                @if($exchangeReturnedAmount > 0)
                <div class="m"><span>Return Value</span><span>- Rs. {{ number_format($exchangeReturnedAmount, 2) }}</span></div>
                @endif
                <div class="net"><span>{{ $finalPayable < 0 ? 'Refund To Customer' : 'Net Payable' }}</span><span>Rs. {{ number_format(abs($finalPayable), 2) }}</span></div>
                @if(round(abs($previousBalance), 2) > 0)
                <div class="m"><span>Previous Balance</span><span>Rs. {{ number_format(abs($previousBalance), 2) }} <span class="dr">{{ $previousBalance >= 0 ? 'Dr' : 'Cr' }}</span></span></div>
                @endif
                <div class="m"><span>Amount Paid</span><span>Rs. {{ number_format($paidAmount, 2) }}</span></div>
                <div class="close"><span>Closing Balance</span><span>Rs. {{ number_format(abs($finalBal), 2) }} <span class="dr">{{ $finalBal >= 0 ? 'Dr' : 'Cr' }}</span></span></div>
            </div>
        </div>

        <div class="foot">
            <div class="pr">Printed on: {{ date('d/m/Y h:i A') }}</div>
            <div class="sig">Authorized Signature</div>
        </div>
        <div class="thx">Thank you for your business</div>
    </div>
</div>

</body>
</html>
