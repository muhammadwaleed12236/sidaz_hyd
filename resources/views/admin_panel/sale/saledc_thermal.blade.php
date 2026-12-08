<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Challan - {{ $sale->id }}</title>
    <style>
        @page {
            size: A4;
            margin: 8mm;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            color: #1b3d6d;
            background: #eef2f7;
            margin: 0;
            padding: 0;
        }

        .dc-container {
            width: 210mm;
            min-height: 297mm;
            margin: 10px auto;
            padding: 10mm;
            background: #fff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .12);
        }

        @media print {
            body { background: #fff; }
            .dc-container {
                width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .no-print { display: none !important; }
        }

        .no-print {
            position: fixed;
            top: 14px;
            right: 14px;
            z-index: 1000;
        }

        /* Header */
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; padding: 0; }

        .logo-cell { width: 78px; }

        .title-cell { padding-left: 10px !important; }

        .company-name {
            font-size: 23px;
            font-weight: 800;
            color: #1b3d6d;
            letter-spacing: .5px;
            line-height: 1.05;
        }

        .company-sub {
            font-size: 9.5px;
            font-weight: 700;
            color: #1b3d6d;
            margin-top: 2px;
        }

        .company-addr {
            font-size: 9px;
            color: #1b3d6d;
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        .no-cell { width: 90px; text-align: right; }

        .no-badge {
            display: inline-block;
            border: 1.5px solid #1b3d6d;
            border-radius: 14px;
            padding: 3px 12px;
            font-size: 12px;
            font-weight: 700;
            color: #1b3d6d;
        }

        /* Banner */
        .banner {
            position: relative;
            margin: 10px 0 8px;
            background: #16386a;
            color: #fff;
            text-align: center;
            font-size: 17px;
            font-weight: 800;
            letter-spacing: 3px;
            padding: 6px 0;
            overflow: hidden;
        }

        .banner::before,
        .banner::after {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            width: 90px;
            background: repeating-linear-gradient(60deg,
                    transparent 0 5px,
                    rgba(255, 255, 255, .9) 5px 7px);
        }

        .banner::before { left: 0; }
        .banner::after { right: 0; }

        .banner span { position: relative; z-index: 2; }

        /* Info box */
        .info-box {
            background: #e2eefa;
            border: 1.5px solid #9db9dd;
            border-radius: 6px;
            padding: 7px 10px;
            margin-bottom: 8px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px 26px;
        }

        .info-item,
        .foot-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 10.5px;
            font-weight: 700;
            color: #1b3d6d;
        }

        .lbl { white-space: nowrap; }

        .fill {
            flex: 1;
            border-bottom: 1.4px solid #1b3d6d;
            height: 13px;
            font-weight: 600;
            padding: 0 3px;
            line-height: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Table */
        .table-wrap { position: relative; }

        .watermark {
            position: absolute;
            inset: 34px 0 30px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 0;
            pointer-events: none;
            opacity: .10;
        }

        table.dc-table {
            width: 100%;
            border-collapse: collapse;
            position: relative;
            z-index: 1;
            font-size: 10px;
            table-layout: fixed;
        }

        table.dc-table th,
        table.dc-table td {
            border: 1.4px solid #2c5aa0;
            padding: 5px 4px;
            text-align: center;
            color: #1b3d6d;
        }

        table.dc-table th {
            background: #1f4e8c;
            color: #fff;
            font-weight: 700;
            font-size: 10px;
        }

        table.dc-table td { background: transparent; height: 22px; }

        table.dc-table td.desc { text-align: left; padding-left: 6px; }

        table.dc-table td.sno { width: 42px; }

        .total-row td {
            background: #d7e6f8 !important;
            font-weight: 800;
            text-align: center;
            letter-spacing: 1px;
            height: 24px;
        }

        /* Footer */
        .footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 6px 20px;
            margin-top: 12px;
        }

        .foot-item .fill { min-width: 40px; }

        .time-item { display: flex; flex-direction: column; gap: 5px; }

        .sign-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 16px;
        }

        .sign-line {
            flex: 1;
            border-top: 1.5px solid #1b3d6d;
        }

        .sign-pill {
            background: #cfe0f5;
            border: 1.5px solid #1b3d6d;
            border-radius: 18px;
            padding: 5px 26px;
            font-size: 13px;
            font-weight: 800;
            color: #1b3d6d;
            white-space: nowrap;
        }
    </style>
</head>

<body>

    <div class="no-print">
        <button onclick="window.print()" style="background:#1f4e8c;color:#fff;border:none;border-radius:5px;padding:7px 14px;font-size:12px;font-weight:700;cursor:pointer;">&#128424; Print DC</button>
        <a href="{{ route('sale.index') }}" style="background:#e2e8f0;color:#1b3d6d;border:1px solid #9db9dd;border-radius:5px;padding:7px 14px;font-size:12px;font-weight:700;text-decoration:none;margin-left:6px;">&#8592; Back</a>
    </div>

    <div class="dc-container">

        <!-- Header -->
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    <svg viewBox="0 0 100 100" width="72" height="72" fill="none" stroke="#1b3d6d" stroke-width="5">
                        <circle cx="50" cy="28" r="20" />
                        <circle cx="72" cy="50" r="20" />
                        <circle cx="50" cy="72" r="20" />
                        <circle cx="28" cy="50" r="20" />
                        <circle cx="50" cy="50" r="7" />
                    </svg>
                </td>
                <td class="title-cell">
                    <div class="company-name">SIDAZ HEALTH FOODS</div>
                    <div class="company-sub">A Project of Sidaz International (Private) Limited</div>
                    <div class="company-addr">
                        <svg viewBox="0 0 24 24" width="9" height="9" fill="#1b3d6d">
                            <path d="M12 2C8.1 2 5 5.1 5 9c0 5.3 7 13 7 13s7-7.7 7-13c0-3.9-3.1-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z" />
                        </svg>
                        A-85, Sindh Small Industrial Estate, Hyderabad, Sindh.
                    </div>
                </td>
                <td class="no-cell">
                    <div class="no-badge">No. {{ $sale->id }}</div>
                </td>
            </tr>
        </table>

        <!-- Banner -->
        <div class="banner"><span>DELIVERY CHALLAN</span></div>

        <!-- Info box -->
        <div class="info-box">
            <div class="info-grid">
                <div class="info-item">
                    <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                        <path d="M9 2h6a2 2 0 0 1 2 2v1h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2V4a2 2 0 0 1 2-2zm0 2v2h6V4H9z" />
                    </svg>
                    <span class="lbl">DC No. :</span>
                    <span class="fill">{{ $sale->invoice_no }}</span>
                </div>
                <div class="info-item">
                    <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                        <path d="M7 2v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm-2 6h14v11H5V8z" />
                    </svg>
                    <span class="lbl">Date :</span>
                    <span class="fill">{{ $sale->created_at->format('d/m/Y') }}</span>
                </div>
                <div class="info-item">
                    <svg viewBox="0 0 24 24" width="12" height="12" fill="#1b3d6d">
                        <path d="M1 4h11v9h-1a3 3 0 0 1-5.6 0H7a3 3 0 0 1-5.6 0H1V4zm12 3h3.5l3.5 3.5V13h-1a3 3 0 0 1-5.6 0H13V7z" />
                    </svg>
                    <span class="lbl">Vehicle No. :</span>
                    <span class="fill"></span>
                </div>
                <div class="info-item">
                    <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                        <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-4 0-8 2-8 5v1h16v-1c0-3-4-5-8-5z" />
                    </svg>
                    <span class="lbl">Deliver To :</span>
                    <span class="fill">{{ $sale->walkin_name ?? ($sale->customer_relation->customer_name ?? 'Walk-in Customer') }}</span>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-wrap">
            <div class="watermark">
                <svg viewBox="0 0 100 100" width="300" height="300" fill="none" stroke="#1b3d6d" stroke-width="4">
                    <circle cx="50" cy="28" r="20" />
                    <circle cx="72" cy="50" r="20" />
                    <circle cx="50" cy="72" r="20" />
                    <circle cx="28" cy="50" r="20" />
                    <circle cx="50" cy="50" r="7" />
                </svg>
            </div>
            <table class="dc-table">
                <thead>
                    <tr>
                        <th style="width: 7%">S. No.</th>
                        <th style="width: 33%">Item Description</th>
                        <th style="width: 18%">Pack Size</th>
                        <th style="width: 15%">Quantity</th>
                        <th style="width: 12%">Unit</th>
                        <th style="width: 15%">Purpose</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $items = is_array($saleItems) ? $saleItems : $saleItems->all();
                    @endphp
                    @for ($i = 0; $i < 8; $i++)
                        @php $row = $items[$i] ?? null; @endphp
                        <tr>
                            <td class="sno">{{ $i + 1 }}</td>
                            <td class="desc">{{ $row['item_name'] ?? '' }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endfor
                    <tr class="total-row">
                        <td colspan="6">TOTAL :</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="footer-grid">
            <div class="foot-item">
                <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                    <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0 2c-4 0-8 2-8 5v1h16v-1c0-3-4-5-8-5z" />
                </svg>
                <span class="lbl">Driver Name :</span>
                <span class="fill"></span>
            </div>
            <div class="foot-item">
                <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                    <path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z" />
                </svg>
                <span class="lbl">Security Name :</span>
                <span class="fill"></span>
            </div>
            <div class="time-item">
                <div class="foot-item">
                    <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10V6h-2v7l5 3 1-1.7-4-2.3z" />
                    </svg>
                    <span class="lbl">Time In :</span>
                    <span class="fill"></span>
                </div>
                <div class="foot-item">
                    <svg viewBox="0 0 24 24" width="11" height="11" fill="#1b3d6d">
                        <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10V6h-2v7l5 3 1-1.7-4-2.3z" />
                    </svg>
                    <span class="lbl">Time Out :</span>
                    <span class="fill"></span>
                </div>
            </div>
        </div>

        <!-- Sign pill -->
        <div class="sign-row">
            <span class="sign-line"></span>
            <span class="sign-pill">Sender's Name &amp; Sign</span>
            <span class="sign-line"></span>
        </div>

    </div>

</body>

</html>
