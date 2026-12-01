{{-- Shared Manual Stock In / Out / Adjustment Modal for Raw & Packaging Materials --}}
<div class="modal fade" id="materialStockAdjustModal" tabindex="-1" aria-labelledby="materialStockAdjustLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header px-4 py-3 text-white" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
                <h5 class="modal-title fw-bold mb-0 fs-6" id="materialStockAdjustLabel">
                    <i class="fas fa-exchange-alt me-2"></i> Manual Material Stock In / Out / Adjustment
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="background:none;border:none;font-size:1.4rem;line-height:1;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="materialStockAdjustForm" action="{{ $adjustRoute }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label text-dark small fw-bold d-block mb-1">Select {{ $materialLabel }} <span class="text-danger">*</span></label>
                            <select name="material_id" id="adj_material_id" class="form-control form-control-sm" required style="border-radius:6px; border:1px solid #cbd5e1;">
                                <option value="">-- Select Material --</option>
                                @foreach($materials as $mat)
                                    @php
                                        $uName = $mat->unit ? ($mat->unit->short_code ?: $mat->unit->name) : 'Units';
                                    @endphp
                                    <option value="{{ $mat->id }}"
                                            data-stock="{{ (float)($mat->current_stock ?? 0) }}"
                                            data-unit="{{ $uName }}"
                                            data-code="{{ $mat->code }}"
                                            data-name="{{ $mat->name }}">
                                        {{ $mat->name }} ({{ $mat->code }}) — Stock: {{ rtrim(rtrim(number_format((float)($mat->current_stock ?? 0), 4, '.', ''), '0'), '.') ?: '0' }} {{ $uName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <div class="p-2 rounded border text-center" style="background:#f8fafc;">
                                <div class="text-muted fw-bold" style="font-size:0.68rem; text-transform:uppercase;">Current Available</div>
                                <div class="fw-bold fs-5 text-primary" id="adj_current_stock_display">0 Units</div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label text-dark small fw-bold d-block mb-1">Action Type <span class="text-danger">*</span></label>
                            <input type="hidden" name="action" id="adj_action_input" value="out">
                            <div class="row g-2">
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-success w-100 fw-bold py-2 adj-action-btn" data-action="in" style="font-size:0.8rem;">
                                        <i class="fas fa-plus-circle me-1"></i> Stock IN (Add / Return)
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-danger w-100 fw-bold py-2 adj-action-btn active" data-action="out" style="font-size:0.8rem;">
                                        <i class="fas fa-minus-circle me-1"></i> Stock OUT (Reject / Use)
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button type="button" class="btn btn-outline-primary w-100 fw-bold py-2 adj-action-btn" data-action="set" style="font-size:0.8rem;">
                                        <i class="fas fa-equals me-1"></i> Set Exact Count
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label text-dark small fw-bold d-block mb-1" id="adj_qty_label">Quantity to Deduct <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.0001" min="0" name="qty" id="adj_qty_input" class="form-control fw-bold" placeholder="e.g. 30" required style="border-radius:6px 0 0 6px; border:1px solid #cbd5e1;">
                                <span class="input-group-text fw-bold" id="adj_unit_badge">Units</span>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label text-dark small fw-bold d-block mb-1">Reason / Category <span class="text-danger">*</span></label>
                            <select name="reason" id="adj_reason_select" class="form-control form-control-sm" required style="border-radius:6px; border:1px solid #cbd5e1;"></select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label text-dark small fw-bold d-block mb-1">Note / Reference (Optional Batch # or Remarks)</label>
                            <input type="text" name="note" id="adj_note_input" class="form-control form-control-sm" placeholder="e.g. 30 bottles broken during Syrup filling" style="border-radius:6px; border:1px solid #cbd5e1;">
                        </div>

                        <div class="col-md-12">
                            <div class="p-2 px-3 rounded d-flex justify-content-between align-items-center" id="adj_preview_box" style="background:#ecfdf5; border:1.5px dashed #10b981;">
                                <span class="fw-bold small text-dark"><i class="fas fa-calculator me-1 text-success"></i> Live Balance Preview:</span>
                                <span class="fw-bold small" id="adj_preview_text">Select material and enter quantity</span>
                            </div>
                        </div>

                        <div class="col-md-12" id="adj_history_wrap" style="display:none;">
                            <div class="border rounded p-2" style="background:#f8fafc; max-height:145px; overflow-y:auto;">
                                <div class="fw-bold text-muted mb-1" style="font-size:0.7rem; text-transform:uppercase;">
                                    <i class="fas fa-history me-1"></i> Recent Stock Movements
                                </div>
                                <div id="adj_history_list" class="small"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-2 border-top d-flex justify-content-between">
                    <span class="text-muted" style="font-size:0.74rem;">
                        <i class="fas fa-shield-alt text-warning me-1"></i> Every IN/OUT logs an entry in Material Stock Movement Ledger.
                    </span>
                    <div>
                        <button type="button" class="btn btn-sm btn-secondary px-3" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-warning fw-bold px-3 text-dark" id="adj_submit_btn">
                            <i class="fas fa-check-circle me-1"></i> Confirm Adjustment
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    const historyUrlTemplate = @json($historyRouteTemplate);
    const reasonOptions = {
        in: [
            'Opening Stock / Initial Balance',
            'Returned Unused from Production',
            'Physical Count Surplus (+)',
            'Other Stock In'
        ],
        out: [
            'Production Rejection / Wastage',
            'Damaged / Broken / Spoiled',
            'Expired Stock Removal',
            'Extra Issued to Production',
            'Sample / Lab Testing',
            'Other Stock Out'
        ],
        set: [
            'Physical Stock Audit Count',
            'Stock Reconciliation'
        ]
    };

    function fmtNum(v) {
        const n = parseFloat(v);
        if (isNaN(n)) return '0';
        return Number(n.toFixed(4)).toString();
    }

    function populateReasons(action) {
        const $sel = $('#adj_reason_select');
        $sel.empty();
        (reasonOptions[action] || reasonOptions.out).forEach(function(r) {
            $sel.append($('<option>', { value: r, text: r }));
        });
    }

    function updateAdjustPreview() {
        const $opt = $('#adj_material_id').find(':selected');
        const matId = $('#adj_material_id').val();
        const curStock = parseFloat($opt.data('stock')) || 0;
        const unit = $opt.data('unit') || 'Units';
        const action = $('#adj_action_input').val();
        const qtyRaw = $('#adj_qty_input').val();
        const qty = parseFloat(qtyRaw);

        $('#adj_unit_badge').text(unit);
        $('#adj_current_stock_display').text(matId ? (fmtNum(curStock) + ' ' + unit) : '0 Units');

        const $box = $('#adj_preview_box');
        const $txt = $('#adj_preview_text');

        if (!matId || qtyRaw === '' || isNaN(qty) || qty < 0) {
            $box.css({ background: '#f8fafc', borderColor: '#cbd5e1' });
            $txt.removeClass('text-danger text-success').text('Select material and enter quantity');
            return;
        }

        let newStock = curStock;
        if (action === 'in') {
            newStock = curStock + qty;
        } else if (action === 'out') {
            newStock = curStock - qty;
        } else {
            newStock = qty;
        }

        if (action === 'out' && qty > curStock) {
            $box.css({ background: '#fef2f2', borderColor: '#ef4444' });
            $txt.removeClass('text-success').addClass('text-danger')
                .html('Insufficient stock! Available: ' + fmtNum(curStock) + ' ' + unit + ' (Short by ' + fmtNum(qty - curStock) + ')');
            return;
        }

        const signLabel = action === 'in' ? ('+' + fmtNum(qty)) : (action === 'out' ? ('-' + fmtNum(qty)) : ('Set = ' + fmtNum(qty)));
        $box.css({ background: '#ecfdf5', borderColor: '#10b981' });
        $txt.removeClass('text-danger').addClass('text-success')
            .html(fmtNum(curStock) + ' ' + unit + ' &nbsp;(' + signLabel + ')&nbsp; &rarr; &nbsp;<strong>' + fmtNum(newStock) + ' ' + unit + '</strong>');
    }

    function loadMaterialHistory(matId) {
        if (!matId || !historyUrlTemplate) {
            $('#adj_history_wrap').hide();
            return;
        }
        const url = historyUrlTemplate.replace('__ID__', matId);
        $.get(url, function(res) {
            if (!res || !res.ok || !res.movements || res.movements.length === 0) {
                $('#adj_history_list').html('<div class="text-muted">No stock movement records yet.</div>');
                $('#adj_history_wrap').show();
                return;
            }
            let html = '<table class="table table-sm mb-0" style="font-size:0.73rem;"><tbody>';
            res.movements.slice(0, 6).forEach(function(m) {
                const isIn = m.type === 'in';
                const badge = isIn
                    ? '<span class="badge bg-success text-white">+' + fmtNum(m.qty) + '</span>'
                    : '<span class="badge bg-danger text-white">-' + fmtNum(m.qty) + '</span>';
                html += '<tr><td class="text-muted text-nowrap">' + m.date + '</td>' +
                        '<td><span class="badge bg-light text-dark border">' + m.ref_type + '</span></td>' +
                        '<td>' + badge + '</td>' +
                        '<td class="text-truncate" style="max-width:240px;" title="' + (m.note || '') + '">' + (m.note || '-') + '</td></tr>';
            });
            html += '</tbody></table>';
            $('#adj_history_list').html(html);
            $('#adj_history_wrap').show();
        }).fail(function() {
            $('#adj_history_wrap').hide();
        });
    }

    $(document).on('click', '.adj-action-btn', function() {
        const action = $(this).data('action');
        $('#adj_action_input').val(action);
        $('.adj-action-btn').each(function() {
            const a = $(this).data('action');
            $(this).removeClass('btn-success btn-danger btn-primary active')
                   .addClass(a === 'in' ? 'btn-outline-success' : (a === 'out' ? 'btn-outline-danger' : 'btn-outline-primary'));
        });
        $(this).removeClass('btn-outline-success btn-outline-danger btn-outline-primary')
               .addClass(action === 'in' ? 'btn-success active' : (action === 'out' ? 'btn-danger active' : 'btn-primary active'));

        $('#adj_qty_label').html(
            action === 'in' ? 'Quantity to Add <span class="text-danger">*</span>'
            : (action === 'out' ? 'Quantity to Deduct <span class="text-danger">*</span>'
            : 'Exact Physical Stock Count <span class="text-danger">*</span>')
        );
        populateReasons(action);
        updateAdjustPreview();
    });

    $(document).on('change', '#adj_material_id', function() {
        updateAdjustPreview();
        loadMaterialHistory($(this).val());
    });

    $(document).on('input', '#adj_qty_input', updateAdjustPreview);

    $(document).on('click', '.open-stock-adjust-btn', function() {
        const matId = $(this).data('id') || '';
        const defaultAction = $(this).data('action') || 'out';
        $('#materialStockAdjustForm')[0].reset();
        $('.adj-action-btn[data-action="' + defaultAction + '"]').trigger('click');
        $('#adj_material_id').val(matId).trigger('change');
        $('#materialStockAdjustModal').modal('show');
    });

    $(document).on('submit', '#materialStockAdjustForm', function(e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#adj_submit_btn');
        $btn.prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function(res) {
                $btn.prop('disabled', false);
                if (res.ok) {
                    $('#materialStockAdjustModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Stock Updated',
                        text: res.success,
                        confirmButtonColor: '#4f46e5'
                    }).then(function() {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: res.message || 'Could not update stock.' });
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                let msg = 'Something went wrong.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    } else if (xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                }
                Swal.fire({ icon: 'error', title: 'Adjustment Failed', text: msg });
            }
        });
    });

    // Initialize default reason list on page load
    populateReasons('out');
})();
</script>
