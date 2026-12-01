@extends('admin_panel.layout.app')

@section('content')
<link href="{{ asset('assets/vendors/bootstrap5/css/bootstrap.min.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/fonts/inter/inter.css') }}">

<style>
    :root {
        --primary-color: #4f46e5;
        --primary-hover: #4338ca;
        --success-color: #10b981;
        --danger-color: #f43f5e;
        --bg-body: #f8fafc;
        --border-color: #e2e8f0;
        --radius-md: 10px;
    }

    body {
        font-family: 'Inter', sans-serif;
        background-color: var(--bg-body);
        color: #0f172a;
    }

    /* Remove top margin/gap */
    .main-content, .main-content-inner, .content-wrapper {
        padding-top: 0 !important;
        margin-top: 0 !important;
    }

    .prod-page-wrapper {
        padding: 10px 15px 30px !important;
        max-width: 100%;
    }

    /* Header Bar */
    .prod-header-card {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        padding: 12px 20px;
        margin-bottom: 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .prod-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Main Form Card */
    .prod-form-card {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        overflow: hidden;
    }

    .card-section-title {
        font-weight: 700;
        font-size: 0.88rem;
        color: #1e293b;
        padding-bottom: 8px;
        border-bottom: 1px dashed var(--border-color);
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Form Controls Styling */
    .form-label-compact {
        font-size: 0.78rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 4px;
    }

    .form-control-compact {
        font-size: 0.82rem;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        padding: 7px 12px;
    }

    .form-control-compact:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.12);
    }

    /* Recipe Audit Table Styling */
    .recipe-audit-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 16px;
        margin-top: 10px;
    }

    .mini-audit-table {
        width: 100%;
        font-size: 0.78rem;
        margin-bottom: 0;
    }

    .mini-audit-table th {
        background: #f1f5f9;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        padding: 6px 10px;
        border-bottom: 1px solid #e2e8f0;
    }

    .mini-audit-table td {
        padding: 7px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
</style>

<div class="prod-page-wrapper">
    <!-- HEADER BAR -->
    <div class="prod-header-card">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-success text-white rounded-circle p-2 d-flex align-items-center justify-content-center shadow-sm" style="width:42px; height:42px; background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;">
                <i class="fas fa-cogs"></i>
            </div>
            <div>
                <h3 class="prod-title">Produce Batch / Manufacturing</h3>
                <span class="text-muted small" style="font-size: 0.78rem;"><strong>Production Rule:</strong> Deducts raw material stock & manufactures finished product batch into warehouse</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('material-requisitions.index') }}" class="btn btn-outline-primary btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                <i class="fa fa-list-alt me-1"></i> Material Requisitions
            </a>
            <a href="{{ route('production.index') }}" class="btn btn-outline-secondary btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.78rem;">
                <i class="fas fa-arrow-left me-1"></i> Back to Production Batches
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2" role="alert" style="border-radius: 8px; background: #fff5f5; border-left: 4px solid #ef4444 !important;">
            <div>
                <i class="fa fa-exclamation-triangle me-2 text-danger fs-5"></i> 
                <strong>Production Stock Alert:</strong> {{ session('error') }}
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('material-purchases.create') }}" class="btn btn-sm btn-danger font-weight-bold px-3 py-1 shadow-sm" style="border-radius: 6px; font-size: 0.76rem;">
                    <i class="fas fa-shopping-cart me-1"></i> Purchase Raw Material
                </a>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    <div class="prod-form-card">
        <form action="{{ route('production.store') }}" method="POST" id="productionForm">
            @csrf
            <div class="p-3 p-md-4">
                
                <!-- SECTION 1: PRODUCT & DEMAND SELECTION -->
                <div class="card-section-title">
                    <i class="fas fa-boxes text-success"></i> 1. Product & Demand Selection
                </div>

                <!-- Production Destination / Customer Mode Selection -->
                <div class="mb-3 p-2 bg-light rounded border">
                    <label class="form-label-compact d-block mb-2 font-weight-bold">
                        <i class="fa fa-bullseye text-primary me-1"></i> Production Destination / Customer Order Mode:
                    </label>
                    <div class="d-flex align-items-center flex-wrap gap-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="customer_mode" id="mode_none" value="none" {{ empty($selectedSaleId) ? 'checked' : '' }} onchange="onCustomerModeChange()">
                            <label class="form-check-label small font-weight-bold" for="mode_none">
                                <i class="fa fa-warehouse text-secondary me-1"></i> General Warehouse Stock (No Customer)
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="customer_mode" id="mode_direct" value="direct_customer" onchange="onCustomerModeChange()">
                            <label class="form-check-label small font-weight-bold text-success" for="mode_direct">
                                <i class="fa fa-user-plus me-1"></i> Direct Customer / Instant Invoice
                            </label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="customer_mode" id="mode_existing" value="existing_order" {{ !empty($selectedSaleId) ? 'checked' : '' }} onchange="onCustomerModeChange()">
                            <label class="form-check-label small font-weight-bold text-primary" for="mode_existing">
                                <i class="fa fa-receipt me-1"></i> Link Existing Booked Order
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label-compact">Select Product to Produce <span class="text-danger">*</span></label>
                        <select name="product_id" id="product_id" class="form-control select2" required onchange="onProductChange()">
                            <option value="">-- Select Finished Product --</option>
                            @foreach($products as $p)
                                @php
                                    $pPrice = (float)($p->sale_price_per_piece ?: ($p->retail_price ?: ($p->wholesale_price ?: 0)));
                                @endphp
                                <option value="{{ $p->id }}" data-price="{{ $pPrice }}" data-code="{{ $p->item_code }}" {{ $selectedProductId == $p->id ? 'selected' : '' }}>
                                    {{ $p->item_name }} ({{ $p->item_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label-compact">Quantity to Produce (Pcs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.0001" name="quantity" id="quantity" class="form-control form-control-compact font-weight-bold text-success" placeholder="e.g. 100" required value="100" oninput="onQuantityInput()">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label-compact">Target Warehouse</label>
                        <select name="warehouse_id" class="form-control form-control-compact">
                            <option value="1">Main Warehouse (Store)</option>
                        </select>
                    </div>
                </div>

                <!-- CONTAINER A: EXISTING SALE ORDER SELECTION -->
                <div id="existingOrderContainer" class="mb-3 p-3 border rounded bg-white shadow-sm" style="{{ empty($selectedSaleId) ? 'display: none;' : '' }}">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-8">
                            <label class="form-label-compact text-primary font-weight-bold">Select Active Booked Sale Order</label>
                            <select name="sale_id" id="sale_id" class="form-control select2" onchange="onSaleChange()">
                                <option value="">-- Select Booked Customer Order --</option>
                                @foreach($sales as $s)
                                    <option value="{{ $s->id }}" {{ $selectedSaleId == $s->id ? 'selected' : '' }}>
                                        Order #{{ $s->invoice_no }} — {{ $s->customer_relation->customer_name ?? $s->walkin_name ?? 'Walk-in' }} (Total: {{ $s->total_items }} Pcs)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mt-3" style="font-size: 0.75rem;">
                                <i class="fa fa-info-circle text-primary me-1"></i> Producing for an existing order marks it <strong>"Ready for Delivery"</strong>.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- CONTAINER B: DIRECT CUSTOMER & INVOICE -->
                <div id="directCustomerContainer" class="mb-3 p-3 border rounded shadow-sm" style="background: #f0fdf4; border-color: #86efac !important; display: none;">
                    <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                        <span class="font-weight-bold text-success small">
                            <i class="fa fa-user-check me-1"></i> Direct Customer & Auto-Invoice Settings
                        </span>
                        <span class="badge bg-success text-white">Direct Customer Mode</span>
                    </div>

                    <div class="row g-3">
                        <!-- Customer Type Toggle -->
                        <div class="col-md-12">
                            <label class="form-label-compact font-weight-bold">Customer Type:</label>
                            <div class="d-flex align-items-center gap-3">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="customer_type" id="create_cust_reg" value="registered" checked onchange="toggleDirectCustType('registered')">
                                    <label class="form-check-label small font-weight-bold" for="create_cust_reg">Registered Customer</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="customer_type" id="create_cust_walkin" value="walkin" onchange="toggleDirectCustType('walkin')">
                                    <label class="form-check-label small font-weight-bold" for="create_cust_walkin">Walk-in Customer</label>
                                </div>
                            </div>
                        </div>

                        <!-- Registered Customer Selector -->
                        <div class="col-md-5" id="directRegCustBox">
                            <label class="form-label-compact">Choose Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="direct_customer_id" class="form-control select2">
                                <option value="">-- Select Customer --</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}">{{ $c->customer_name }} ({{ $c->mobile ?? 'No Mobile' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Walk-in Customer Input -->
                        <div class="col-md-5" id="directWalkinCustBox" style="display: none;">
                            <label class="form-label-compact">Walk-in Customer Name <span class="text-danger">*</span></label>
                            <input type="text" name="walkin_name" id="direct_walkin_name" class="form-control form-control-compact" placeholder="Enter customer name e.g. Dr. Salman / Al-Shifa Pharmacy">
                        </div>

                        <!-- Unit Price -->
                        <div class="col-md-3">
                            <label class="form-label-compact">Unit Sale Price (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="unit_price" id="direct_unit_price" class="form-control form-control-compact font-weight-bold" value="0" oninput="calcDirectNet()">
                        </div>

                        <!-- Total Net Estimate -->
                        <div class="col-md-4">
                            <label class="form-label-compact">Total Invoice Value</label>
                            <div class="form-control form-control-compact font-weight-bold text-success bg-white" id="direct_net_preview">Rs. 0.00</div>
                        </div>

                        <!-- Direct Options (Auto-invoice & paid) -->
                        <div class="col-md-12 pt-1">
                            <div class="d-flex align-items-center flex-wrap gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="auto_dispatch_invoice" id="auto_dispatch_invoice" value="1" checked>
                                    <label class="form-check-label small font-weight-bold text-dark" for="auto_dispatch_invoice">
                                        <i class="fa fa-truck text-success me-1"></i> Auto-Generate Sale Invoice & Stock Out Immediately to Customer
                                    </label>
                                    <small class="d-block text-muted" style="font-size: 0.72rem;">Batch bante hi foran official sale invoice ban jayegi, stock out hoga aur customer ledger update ho jayega.</small>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="paid_now" id="create_paid_now" value="1">
                                    <label class="form-check-label small font-weight-bold text-secondary" for="create_paid_now">
                                        Payment Received in Cash (Paid Now)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DEMAND BANNER FOR PARTIAL BATCH TRACKING -->
                <div id="saleOrderDemandBanner" style="display: none;"></div>

                <!-- LIVE BOM RECIPE & STOCK AUDIT PREVIEW -->
                <div id="recipeAuditContainer" class="mb-4" style="display: none;">
                    <div class="recipe-audit-box">
                        <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa fa-flask text-primary"></i>
                                <span class="font-weight-bold text-dark small" id="auditTitle">BOM Recipe Stock Readiness Audit</span>
                                <span class="text-muted" style="font-size: 0.72rem;" id="auditBatchSizeLabel"></span>
                            </div>
                            <div id="auditSummaryBadge"></div>
                        </div>

                        <div class="table-responsive">
                            <table class="table mini-audit-table">
                                <thead>
                                    <tr>
                                        <th>Material Ingredient</th>
                                        <th class="text-end">Standard Recipe</th>
                                        <th class="text-end">Current Stock</th>
                                        <th class="text-end">Formula Req</th>
                                        <th class="text-end" style="width:125px; background:#eff6ff; color:#1d4ed8;">Issued / Pulled</th>
                                        <th class="text-end" style="width:125px; background:#fef2f2; color:#b91c1c;">Extra Rejection</th>
                                        <th class="text-end" style="background:#ecfdf5; color:#047857;">Return to Store</th>
                                        <th class="text-end">Net Out / Status</th>
                                    </tr>
                                </thead>
                                <tbody id="auditTableBody">
                                    <!-- Dynamic rows injected via JS -->
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-2 pt-2 border-top d-flex justify-content-between flex-wrap gap-2" style="font-size:0.73rem; color:#475569;">
                            <span><strong>Tip:</strong> Agar Store se zyada material nikaala ho (e.g. <strong>5,000</strong> bottles) aur <strong>4,000</strong> bani + <strong>30</strong> reject huin, to <strong>Issued = 5000</strong> aur <strong>Extra Rejection = 30</strong> likhen &mdash; <strong>Return to Store (970)</strong> aur <strong>Net Out (4,030)</strong> auto-calculate ho jayega.</span>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: BATCH & EXPIRY METADATA -->
                <div class="card-section-title">
                    <i class="fas fa-barcode text-success"></i> 2. Batch & Expiry Details
                </div>

                <div class="row g-3 mb-2">
                    <div class="col-md-4">
                        <label class="form-label-compact">Batch Number <span class="text-danger">*</span></label>
                        <input type="text" name="batch_no" class="form-control form-control-compact font-weight-bold text-primary" value="{{ $nextBatchNo }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label-compact">Manufacturing Date (Mfg) <span class="text-danger">*</span></label>
                        <input type="date" name="mfg_date" class="form-control form-control-compact" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label-compact">Expiry Date (Exp) <span class="text-danger">*</span></label>
                        <input type="date" name="exp_date" class="form-control form-control-compact" value="{{ date('Y-m-d', strtotime('+2 years')) }}" required>
                    </div>
                </div>

            </div>

            <!-- ACTION FOOTER -->
            <div class="bg-light px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="text-muted small" style="font-size: 0.78rem;">
                    <i class="fas fa-info-circle text-success me-1"></i> Production deducts raw material stock & adds finished product batch to warehouse.
                </span>
                <button type="submit" class="btn btn-success px-4 font-weight-bold py-2 shadow-sm" style="border-radius: 8px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; font-size: 0.85rem;">
                    <i class="fas fa-check-circle me-1"></i> Produce Batch Now
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('js')
<script>
    const formulationsData = @json($formulations);
    const salesData = @json($sales);
    const unitsMap = @json($unitsMap ?? []);

    function getMetricUnitInfo(u) {
        if (!u) return null;
        const weightMap = {
            'MG': 0.001, 'MILLIGRAM': 0.001, 'MILLIGRAMS': 0.001,
            'G': 1, 'GM': 1, 'GMS': 1, 'GRAM': 1, 'GRAMS': 1,
            'KG': 1000, 'KGS': 1000, 'KILOGRAM': 1000, 'KILOGRAMS': 1000,
            'TON': 1000000, 'TONS': 1000000, 'MT': 1000000, 'TONNE': 1000000
        };
        const volumeMap = {
            'ML': 1, 'MILLILITER': 1, 'MILLILITRE': 1, 'MILLILITERS': 1, 'MILLILITRES': 1,
            'L': 1000, 'LT': 1000, 'LTR': 1000, 'LITER': 1000, 'LITRE': 1000, 'LITERS': 1000, 'LITRES': 1000
        };
        const candidates = [u.short_code, u.name].map(v => (v || '').toString().trim().toUpperCase()).filter(Boolean);
        for (const c of candidates) {
            if (weightMap[c] !== undefined) return { family: 'weight', factor: weightMap[c] };
            if (volumeMap[c] !== undefined) return { family: 'volume', factor: volumeMap[c] };
        }
        return null;
    }

    function resolveUnitRoot(unitId) {
        let factor = 1;
        let currentId = unitId;
        const visited = {};
        while (currentId) {
            if (visited[currentId]) break;
            visited[currentId] = true;
            const u = unitsMap[currentId];
            if (!u) return null;
            if (u.base_unit && u.base_unit != u.id) {
                const cf = parseFloat(u.conversion_factor);
                if (!cf || cf <= 0) return null;
                factor *= cf;
                currentId = u.base_unit;
            } else {
                return { root_id: u.id, factor: factor };
            }
        }
        return null;
    }

    function convertUnitQty(qty, fromUnitId, toUnitId) {
        if (!qty || !fromUnitId || !toUnitId || String(fromUnitId) === String(toUnitId)) {
            return qty;
        }
        const fromRoot = resolveUnitRoot(fromUnitId);
        const toRoot = resolveUnitRoot(toUnitId);
        if (fromRoot && toRoot && String(fromRoot.root_id) === String(toRoot.root_id) && toRoot.factor > 0) {
            return qty * (fromRoot.factor / toRoot.factor);
        }
        const fromMetric = getMetricUnitInfo(unitsMap[fromUnitId]);
        const toMetric = getMetricUnitInfo(unitsMap[toUnitId]);
        if (fromMetric && toMetric && fromMetric.family === toMetric.family && toMetric.factor > 0) {
            return qty * (fromMetric.factor / toMetric.factor);
        }
        return qty;
    }

    $(document).ready(function() {
        $('.select2').select2({ width: '100%' });
        
        // Auto-select product and quantity if sale_id is pre-selected in URL
        if ($('#sale_id').val()) {
            $('#mode_existing').prop('checked', true);
            onCustomerModeChange();
            onSaleChange(false);
        }
        
        syncDirectPrice();
        updateRecipeAudit();
    });

    function onCustomerModeChange() {
        const mode = $('input[name="customer_mode"]:checked').val();
        if (mode === 'none') {
            $('#existingOrderContainer').slideUp(150);
            $('#directCustomerContainer').slideUp(150);
            $('#sale_id').val('').trigger('change.select2');
            $('#saleOrderDemandBanner').slideUp(150).html('');
        } else if (mode === 'existing_order') {
            $('#existingOrderContainer').slideDown(150);
            $('#directCustomerContainer').slideUp(150);
            onSaleChange(false);
        } else if (mode === 'direct_customer') {
            $('#existingOrderContainer').slideUp(150);
            $('#directCustomerContainer').slideDown(150);
            $('#sale_id').val('').trigger('change.select2');
            $('#saleOrderDemandBanner').slideUp(150).html('');
            syncDirectPrice();
        }
    }

    function toggleDirectCustType(type) {
        if (type === 'walkin') {
            $('#directRegCustBox').hide();
            $('#directWalkinCustBox').show();
            $('#direct_customer_id').val('').trigger('change.select2');
        } else {
            $('#directRegCustBox').show();
            $('#directWalkinCustBox').hide();
            $('#direct_walkin_name').val('');
        }
    }

    function syncDirectPrice() {
        const $selectedOpt = $('#product_id').find(':selected');
        const price = parseFloat($selectedOpt.data('price') || 0);
        if (price > 0 && parseFloat($('#direct_unit_price').val() || 0) === 0) {
            $('#direct_unit_price').val(price);
        }
        calcDirectNet();
    }

    function calcDirectNet() {
        const qty = parseFloat($('#quantity').val()) || 0;
        const price = parseFloat($('#direct_unit_price').val()) || 0;
        const total = qty * price;
        $('#direct_net_preview').text('Rs. ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }

    function onQuantityInput() {
        updateRecipeAudit();
        calcDirectNet();
    }

    function onProductChange() {
        syncDirectPrice();
        updateRecipeAudit();
    }

    function onSaleChange(autoSelectProduct = true) {
        const saleId = $('#sale_id').val();
        const $infoBanner = $('#saleOrderDemandBanner');

        if (!saleId) {
            $infoBanner.slideUp(150).html('');
            updateRecipeAudit();
            return;
        }

        const sale = salesData.find(s => s.id == saleId);
        if (sale && sale.items && sale.items.length > 0) {
            const selectedProdId = $('#product_id').val();
            let targetItem = sale.items.find(i => i.product_id == selectedProdId);
            if (!targetItem) {
                targetItem = sale.items[0];
                if (targetItem.product_id && (autoSelectProduct || !selectedProdId)) {
                    $('#product_id').val(targetItem.product_id).trigger('change.select2');
                }
            }

            const totalOrdered = parseFloat(targetItem.total_ordered_pieces || targetItem.quantity || 0);
            const alreadyProduced = parseFloat(targetItem.already_produced_pieces || 0);
            const remainingNeeded = parseFloat(targetItem.remaining_pieces !== undefined ? targetItem.remaining_pieces : Math.max(0, totalOrdered - alreadyProduced));

            // Auto-fill quantity box with remaining pieces needed!
            if (remainingNeeded > 0) {
                $('#quantity').val(remainingNeeded);
            } else if (totalOrdered > 0) {
                $('#quantity').val(totalOrdered);
            }

            // Display customer order demand banner
            const bannerHtml = `
                <div class="alert alert-info border-0 shadow-sm mb-3 py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-radius: 8px; background: #e0f2fe; color: #0369a1; border-left: 4px solid #0284c7 !important; font-size: 0.8rem;">
                    <div>
                        <i class="fa fa-info-circle me-1 fs-6"></i>
                        <strong>Customer Order Demand (#${sale.invoice_no}):</strong>
                        Total Ordered: <strong>${formatQty(totalOrdered)} Pcs</strong> &bull;
                        Already Produced: <span class="badge bg-secondary px-2">${formatQty(alreadyProduced)} Pcs</span> &bull;
                        Remaining Needed: <span class="badge ${remainingNeeded > 0 ? 'bg-danger' : 'bg-success'} px-2">${formatQty(remainingNeeded)} Pcs</span>
                    </div>
                    <div>
                        ${remainingNeeded > 0 
                            ? `<span class="badge bg-warning text-dark font-weight-bold"><i class="fa fa-clock me-1"></i> Partial Order (Auto-set to ${formatQty(remainingNeeded)} Pcs)</span>`
                            : `<span class="badge bg-success font-weight-bold"><i class="fa fa-check me-1"></i> Order Demand 100% Produced</span>`
                        }
                    </div>
                </div>
            `;
            $infoBanner.html(bannerHtml).slideDown(150);
        } else {
            $infoBanner.slideUp(150).html('');
        }
        updateRecipeAudit();
    }

    function formatQty(val) {
        const num = parseFloat(val);
        if (isNaN(num)) return '0';
        return Number(num.toFixed(4)).toString();
    }

    function updateRecipeAudit() {
        const productId = $('#product_id').val();
        const qtyToProduce = parseFloat($('#quantity').val()) || 0;
        const $container = $('#recipeAuditContainer');
        const $tbody = $('#auditTableBody');
        const $badge = $('#auditSummaryBadge');
        const $batchLabel = $('#auditBatchSizeLabel');

        if (!productId || qtyToProduce <= 0) {
            $container.hide();
            return;
        }

        const productFormulations = formulationsData[productId];
        if (!productFormulations || productFormulations.length === 0) {
            $container.show();
            $batchLabel.text('');
            $tbody.html(`
                <tr>
                    <td colspan="8" class="text-center text-warning py-3">
                        <i class="fa fa-exclamation-circle me-1"></i> No active BOM formulation recipe found for this product.
                    </td>
                </tr>
            `);
            $badge.html('<span class="badge bg-warning text-dark">No Recipe Set</span>');
            return;
        }

        const formulation = productFormulations[0];
        const rawMaterials = formulation.raw_materials || [];
        const packagingMaterials = formulation.packaging_materials || [];
        const batchSize = parseFloat(formulation.batch_size) > 0 ? parseFloat(formulation.batch_size) : 1;

        $batchLabel.text(`(Formula Recipe Batch Size: ${formatQty(batchSize)} Pcs)`);

        if (rawMaterials.length === 0 && packagingMaterials.length === 0) {
            $container.show();
            $tbody.html(`
                <tr>
                    <td colspan="8" class="text-center text-warning py-3">
                        <i class="fa fa-exclamation-circle me-1"></i> Formulation recipe contains no raw or packaging material items.
                    </td>
                </tr>
            `);
            $badge.html('<span class="badge bg-warning text-dark">Empty Recipe</span>');
            return;
        }

        let html = '';

        // 1. Process Raw Materials
        rawMaterials.forEach(item => {
            const rm = item.raw_material;
            if (!rm) return;

            const wastePct = parseFloat(item.waste_percent) || 0;
            const baseRecipeQty = parseFloat(item.quantity) || 0;
            const convertedRecipeQty = convertUnitQty(baseRecipeQty, item.unit_id, rm.unit_id);
            const qtyPerPiece = (convertedRecipeQty / batchSize) * (1 + (wastePct / 100));
            const requiredQty = Math.round((qtyPerPiece * qtyToProduce) * 10000) / 10000;
            const currentStock = parseFloat(rm.current_stock) || 0;
            const recipeUnitName = item.unit ? item.unit.name : (rm.unit ? rm.unit.name : 'Units');
            const unitName = rm.unit ? rm.unit.name : 'Units';

            html += buildAuditRowHtml({
                kind: 'rm',
                id: rm.id,
                badgeHtml: '<span class="badge bg-primary-subtle text-primary border border-primary me-1" style="font-size: 0.68rem;">Raw Material</span>',
                name: rm.name || 'Material',
                baseRecipeQty: baseRecipeQty,
                recipeUnitName: recipeUnitName,
                qtyPerPiece: qtyPerPiece,
                requiredQty: requiredQty,
                currentStock: currentStock,
                unitName: unitName
            });
        });

        // 2. Process Packaging Materials
        packagingMaterials.forEach(item => {
            const pm = item.packaging_material;
            if (!pm) return;

            const wastePct = parseFloat(item.waste_percent) || 0;
            const baseRecipeQty = parseFloat(item.quantity) || 0;
            const qtyPerPiece = (baseRecipeQty / batchSize) * (1 + (wastePct / 100));
            const requiredQty = Math.round((qtyPerPiece * qtyToProduce) * 10000) / 10000;
            const currentStock = parseFloat(pm.current_stock) || 0;
            const unitName = pm.unit ? pm.unit.name : 'Piece';

            html += buildAuditRowHtml({
                kind: 'pm',
                id: pm.id,
                badgeHtml: '<span class="badge bg-purple-subtle text-purple border me-1" style="font-size: 0.68rem; color: #7c3aed; background: #f5f3ff; border-color: #ddd6fe !important;">Packaging</span>',
                name: pm.name || 'Packaging Material',
                baseRecipeQty: baseRecipeQty,
                recipeUnitName: unitName,
                qtyPerPiece: qtyPerPiece,
                requiredQty: requiredQty,
                currentStock: currentStock,
                unitName: unitName
            });
        });

        $tbody.html(html);
        $container.show();
        recalcAllAuditRows();
    }

    function buildAuditRowHtml(row) {
        const prefix = row.kind === 'rm' ? 'rm_adjustments' : 'pm_adjustments';
        const formattedBase = formatQty(row.baseRecipeQty);
        const formattedPerPc = formatQty(row.qtyPerPiece);
        const formattedReq = formatQty(row.requiredQty);
        const formattedStock = formatQty(row.currentStock);

        return `
            <tr class="audit-item-row" data-name="${$('<div>').text(row.name).html()}" data-kind-label="${row.kind === 'rm' ? 'Raw Material' : 'Packaging Material'}" data-formula="${row.requiredQty}" data-stock="${row.currentStock}" data-unit="${$('<div>').text(row.unitName).html()}">
                <td class="font-weight-bold text-dark">
                    ${row.badgeHtml}
                    ${$('<div>').text(row.name).html()}
                </td>
                <td class="text-end font-weight-bold text-secondary">
                    ${formattedBase} <span class="text-muted small">${row.recipeUnitName}</span>
                    <small class="d-block text-muted" style="font-size: 0.68rem; font-weight: 500;">(${formattedPerPc} ${row.unitName} / Pc)</small>
                </td>
                <td class="text-end font-weight-bold text-info">
                    ${formattedStock} <span class="text-muted small">${row.unitName}</span>
                </td>
                <td class="text-end font-weight-bold text-dark">
                    ${formattedReq} <span class="text-muted small">${row.unitName}</span>
                </td>
                <td class="text-end" style="background:#f8fbff;">
                    <input type="number" step="0.0001" min="0"
                        name="${prefix}[${row.id}][issued_qty]"
                        value="${row.requiredQty}"
                        class="form-control form-control-sm text-end fw-bold text-primary audit-issued-input"
                        style="width:105px; display:inline-block; border-color:#93c5fd;"
                        oninput="onAuditIssuedInput(this)">
                </td>
                <td class="text-end" style="background:#fff8f8;">
                    <input type="number" step="0.0001" min="0"
                        name="${prefix}[${row.id}][rejection_qty]"
                        value="0"
                        class="form-control form-control-sm text-end fw-bold text-danger audit-rejection-input"
                        style="width:105px; display:inline-block; border-color:#fca5a5;"
                        oninput="recalcAllAuditRows()">
                </td>
                <td class="text-end" style="background:#f4fbf7;">
                    <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 audit-return-badge">0 ${row.unitName}</span>
                </td>
                <td class="text-end audit-net-status-cell"></td>
            </tr>
        `;
    }

    function onAuditIssuedInput(el) {
        $(el).data('user-edited', true);
        recalcAllAuditRows();
    }

    function recalcAllAuditRows() {
        const $badge = $('#auditSummaryBadge');
        let totalShortageCount = 0;
        let shortageDetails = [];

        $('#auditTableBody .audit-item-row').each(function() {
            const $row = $(this);
            const name = $row.data('name');
            const kindLabel = $row.data('kind-label');
            const unitName = $row.data('unit');
            const formulaQty = parseFloat($row.data('formula')) || 0;
            const currentStock = parseFloat($row.data('stock')) || 0;

            const $issuedEl = $row.find('.audit-issued-input');
            const $rejEl = $row.find('.audit-rejection-input');

            const rejectionQty = Math.max(0, parseFloat($rejEl.val()) || 0);
            const netOut = Math.round((formulaQty + rejectionQty) * 10000) / 10000;

            if (!$issuedEl.data('user-edited')) {
                $issuedEl.val(netOut);
            }
            const issuedQty = Math.max(0, parseFloat($issuedEl.val()) || 0);
            const returnQty = Math.max(0, Math.round((issuedQty - netOut) * 10000) / 10000);
            const shortage = Math.max(0, Math.round((netOut - currentStock) * 10000) / 10000);

            $row.find('.audit-return-badge').text((returnQty > 0 ? '↩ ' : '') + formatQty(returnQty) + ' ' + unitName);

            let statusHtml = `<div class="fw-bold text-dark">-${formatQty(netOut)} ${unitName}</div>`;
            if (shortage > 0) {
                totalShortageCount++;
                shortageDetails.push(`Insufficient ${kindLabel} '${name}'. Required: ${formatQty(netOut)} ${unitName}, Available: ${formatQty(currentStock)} ${unitName}. (Shortage: ${formatQty(shortage)} ${unitName})`);
                $row.css('background', '#fff5f5');
                statusHtml += `<span class="badge bg-danger-subtle text-danger font-weight-bold px-2 py-1" style="font-size: 0.68rem;">
                    <i class="fa fa-arrow-down me-1"></i>Short ${formatQty(shortage)} ${unitName}
                </span>`;
            } else {
                $row.css('background', '');
                statusHtml += `<span class="badge bg-success-subtle text-success font-weight-bold px-2 py-1" style="font-size: 0.68rem;">
                    <i class="fa fa-check me-1"></i>In Stock
                </span>`;
            }
            $row.find('.audit-net-status-cell').html(statusHtml);
        });

        if (totalShortageCount > 0) {
            $badge.html(`
                <span class="badge bg-danger-subtle text-danger border border-danger font-weight-bold px-2 py-1" style="font-size: 0.75rem;">
                    <i class="fa fa-exclamation-triangle me-1"></i> ${totalShortageCount} Material Shortage(s)
                </span>
            `);

            const tickerHtml = `
                <div class="news-headline-ticker">
                    <div class="ticker-header-badge">
                        <span class="ticker-dot"></span>
                        <i class="fas fa-exclamation-triangle"></i> LOW STOCK PREVIEW
                    </div>
                    <div class="ticker-marquee-wrap">
                        <div class="ticker-marquee-content">
                            <span class="ticker-msg">
                                <strong>⚠️ SHORTAGE ALERT:</strong> ${shortageDetails.join(' &nbsp;&bull;&nbsp; ')} &nbsp;&mdash;&nbsp; 
                                <span class="ticker-highlight">Low Stock Warning: Please purchase stock so you can produce batch!</span>
                            </span>
                            <span class="ticker-msg">
                                <strong>⚠️ SHORTAGE ALERT:</strong> ${shortageDetails.join(' &nbsp;&bull;&nbsp; ')} &nbsp;&mdash;&nbsp; 
                                <span class="ticker-highlight">Low Stock Warning: Please purchase stock so you can produce batch!</span>
                            </span>
                        </div>
                    </div>
                    <a href="{{ route('material-purchases.create') }}" class="ticker-action-btn">
                        <i class="fas fa-shopping-cart"></i> Purchase Stock Now
                    </a>
                </div>
            `;
            $('#dynamicTickerContainer').html(tickerHtml).slideDown(200);
        } else {
            $badge.html(`
                <span class="badge bg-success-subtle text-success border border-success font-weight-bold px-2 py-1" style="font-size: 0.75rem;">
                    <i class="fa fa-check-circle me-1"></i> 100% Stock Ready
                </span>
            `);
            $('#dynamicTickerContainer').slideUp(200).html('');
        }
    }
</script>
@endsection
