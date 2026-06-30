<div class="card mt-3 mb-3" id="bdcm-product-manager"
     data-order-id="{{ $order->id }}"
     data-manage-url="{{ route('steadfast.orders.manage-products', $order->id) }}"
     data-search-url="{{ route('steadfast.orders.product-search') }}">

    {{-- Header --}}
    <div class="card-header d-flex align-items-center justify-content-between py-3">
        <div class="d-flex align-items-center gap-3">
            <div style="width:36px;height:36px;background:var(--tblr-primary-lt);border-radius:8px;
                        display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="ti ti-packages text-primary" style="font-size:18px;"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:14px;">পণ্য ম্যানেজ করুন</div>
                <div class="text-muted" style="font-size:12px;">অর্ডারে পণ্য যোগ বা বাদ দিন</div>
            </div>
        </div>
        <span class="badge bg-primary-lt text-primary rounded-pill" id="bdcm-pm-count" style="font-size:12px;">
            {{ $order->products->count() }} টি পণ্য
        </span>
    </div>

    {{-- Product rows --}}
    <div id="bdcm-pm-products">
        @foreach($order->products as $p)
        <div class="d-flex align-items-center px-4 py-3 border-bottom bdcm-pm-row" data-op-id="{{ $p->id }}">
            <div style="width:38px;height:38px;background:#f4f6fa;border:1px solid #e6e8ec;
                        border-radius:8px;display:flex;align-items:center;justify-content:center;
                        flex-shrink:0;margin-right:12px;">
                <i class="ti ti-box text-muted" style="font-size:16px;"></i>
            </div>
            <div class="flex-grow-1" style="min-width:0;">
                <div class="fw-semibold text-truncate" style="font-size:13px;">{{ $p->product_name }}</div>
                <div class="text-muted mt-1" style="font-size:12px;">
                    <span style="background:#f4f6fa;border:1px solid #e6e8ec;border-radius:4px;
                                 padding:1px 6px;font-size:11px;margin-right:4px;">× {{ $p->qty }}</span>
                    {{ number_format($p->price, 2) }} TK / পিস
                </div>
            </div>
            <div class="text-end ms-3 flex-shrink-0">
                <div class="fw-semibold" style="font-size:14px;">{{ number_format($p->price * $p->qty, 2) }} TK</div>
                <button type="button"
                        class="btn btn-link p-0 bdcm-pm-remove d-flex align-items-center gap-1 ms-auto"
                        style="font-size:12px;color:#d63939;text-decoration:none;"
                        data-op-id="{{ $p->id }}">
                    <i class="ti ti-trash" style="font-size:14px;"></i> সরান
                </button>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Totals bar --}}
    <div class="d-flex justify-content-end gap-4 px-4 py-2 border-bottom border-top"
         style="background:#f8f9fa;">
        <div class="text-center">
            <div class="text-muted" style="font-size:11px;">সাব-টোটাল</div>
            <div class="fw-semibold" style="font-size:13px;" id="bdcm-pm-subtotal">
                {{ number_format($order->sub_total, 2) }} TK
            </div>
        </div>
        <div class="text-center">
            <div class="text-muted" style="font-size:11px;">শিপিং</div>
            <div class="fw-semibold" style="font-size:13px;">
                {{ number_format($order->shipping_amount, 2) }} TK
            </div>
        </div>
        <div class="text-center">
            <div class="text-muted" style="font-size:11px;">ডিসকাউন্ট</div>
            <div class="fw-semibold text-danger" style="font-size:13px;">
                − {{ number_format($order->discount_amount, 2) }} TK
            </div>
        </div>
        <div class="text-center">
            <div class="text-muted" style="font-size:11px;">মোট</div>
            <div class="fw-semibold text-primary" style="font-size:15px;" id="bdcm-pm-total">
                {{ number_format($order->amount, 2) }} TK
            </div>
        </div>
    </div>

    {{-- Add product --}}
    <div class="px-4 pt-3 pb-3">
        <div class="fw-semibold mb-2" style="font-size:13px;">পণ্য যোগ করুন</div>

        <div class="position-relative mb-2">
            <i class="ti ti-search position-absolute text-muted"
               style="left:10px;top:50%;transform:translateY(-50%);font-size:14px;pointer-events:none;"></i>
            <input type="text" id="bdcm-pm-search"
                   class="form-control form-control-sm"
                   style="padding-left:32px;"
                   placeholder="পণ্যের নাম বা SKU লিখুন...">
        </div>

        {{-- Search results --}}
        <div id="bdcm-pm-results"
             style="display:none;border:1px solid #e6e8ec;border-radius:8px;
                    overflow:hidden;max-height:220px;overflow-y:auto;"></div>

        {{-- Selected product --}}
        <div id="bdcm-pm-selected" class="d-none mt-2">
            <div class="d-flex align-items-center gap-2 p-2 rounded"
                 style="background:#f0fdf4;border:1px solid #86efac;">
                <i class="ti ti-package text-success" style="font-size:16px;flex-shrink:0;"></i>
                <span id="bdcm-pm-selected-name"
                      class="flex-grow-1 text-truncate text-success fw-semibold"
                      style="font-size:13px;"></span>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="text-muted" style="font-size:12px;">পরিমাণ</span>
                    <input type="number" id="bdcm-pm-qty"
                           class="form-control form-control-sm"
                           value="1" min="1" style="width:56px;text-align:center;">
                    <button type="button" id="bdcm-pm-add-btn"
                            class="btn btn-success btn-sm px-3"
                            style="white-space:nowrap;font-size:12px;">
                        <i class="ti ti-plus me-1"></i>যোগ করুন
                    </button>
                    <button type="button" id="bdcm-pm-cancel-btn"
                            class="btn btn-outline-secondary btn-sm px-2">
                        <i class="ti ti-x" style="font-size:12px;"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var panel = document.getElementById('bdcm-product-manager');
    if (!panel) return;
    var manageUrl = panel.dataset.manageUrl;
    var searchUrl = panel.dataset.searchUrl;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var searchInput = document.getElementById('bdcm-pm-search');
    var results = document.getElementById('bdcm-pm-results');
    var selected = document.getElementById('bdcm-pm-selected');
    var selectedName = document.getElementById('bdcm-pm-selected-name');
    var qtyInput = document.getElementById('bdcm-pm-qty');
    var selectedProductId = null;
    var searchTimer = null;

    function ajax(data, onSuccess) {
        $.ajax({
            method: 'POST', url: manageUrl,
            data: Object.assign({ _token: csrf }, data),
            success: function(res) {
                if (res.success) { Botble.showSuccess(res.message); onSuccess(res.data); }
                else { Botble.showError(res.message || 'সমস্যা হয়েছে।'); }
            },
            error: function(xhr) {
                Botble.showError((xhr.responseJSON && xhr.responseJSON.message) || 'সমস্যা হয়েছে।');
            }
        });
    }

    function updateTotals(data) {
        document.getElementById('bdcm-pm-subtotal').textContent = parseFloat(data.sub_total).toFixed(2) + ' TK';
        document.getElementById('bdcm-pm-total').textContent = parseFloat(data.amount).toFixed(2) + ' TK';
        document.getElementById('bdcm-pm-count').textContent = data.products.length + ' টি পণ্য';

        document.getElementById('bdcm-pm-products').innerHTML = data.products.map(function(p) {
            return '<div class="d-flex align-items-center px-4 py-3 border-bottom bdcm-pm-row" data-op-id="'+p.id+'">' +
                '<div style="width:38px;height:38px;background:#f4f6fa;border:1px solid #e6e8ec;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-right:12px;">' +
                '<i class="ti ti-box text-muted" style="font-size:16px;"></i></div>' +
                '<div class="flex-grow-1" style="min-width:0;">' +
                '<div class="fw-semibold text-truncate" style="font-size:13px;">'+p.name+'</div>' +
                '<div class="text-muted mt-1" style="font-size:12px;">' +
                '<span style="background:#f4f6fa;border:1px solid #e6e8ec;border-radius:4px;padding:1px 6px;font-size:11px;margin-right:4px;">× '+p.qty+'</span>' +
                parseFloat(p.price).toFixed(2)+' TK / পিস</div></div>' +
                '<div class="text-end ms-3 flex-shrink-0">' +
                '<div class="fw-semibold" style="font-size:14px;">'+parseFloat(p.total).toFixed(2)+' TK</div>' +
                '<button type="button" class="btn btn-link p-0 bdcm-pm-remove d-flex align-items-center gap-1 ms-auto" style="font-size:12px;color:#d63939;text-decoration:none;" data-op-id="'+p.id+'">' +
                '<i class="ti ti-trash" style="font-size:14px;"></i> সরান</button></div></div>';
        }).join('');
    }

    $(document).on('click', '.bdcm-pm-remove', function() {
        if (!confirm('এই পণ্যটি অর্ডার থেকে সরাবেন?')) return;
        ajax({ action: 'remove', order_product_id: $(this).data('op-id') }, updateTotals);
    });

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        var q = this.value.trim();
        if (q.length < 2) { results.style.display = 'none'; return; }
        searchTimer = setTimeout(function() {
            fetch(searchUrl + '?q=' + encodeURIComponent(q))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.data || !data.data.length) { results.style.display = 'none'; return; }
                    results.innerHTML = data.data.map(function(p) {
                        var price = parseFloat(p.sale_price || p.price).toFixed(2);
                        return '<div class="bdcm-pm-pick" data-id="'+p.id+'" data-name="'+p.name+'" data-price="'+price+'"' +
                            ' style="padding:10px 12px;display:flex;justify-content:space-between;align-items:center;cursor:pointer;border-bottom:1px solid #e6e8ec;"' +
                            ' onmouseover="this.style.background=\'#f4f6fa\'" onmouseout="this.style.background=\'\'">'+
                            '<div><div style="font-size:13px;font-weight:500;">'+p.name+'</div>' +
                            '<div style="font-size:11px;color:#888;">SKU: '+p.sku+'</div></div>' +
                            '<span style="background:#e8f0fe;color:#1a56db;font-size:12px;font-weight:500;padding:2px 8px;border-radius:4px;white-space:nowrap;">'+price+' TK</span>' +
                            '</div>';
                    }).join('');
                    results.style.display = 'block';
                });
        }, 400);
    });

    $(document).on('click', '.bdcm-pm-pick', function() {
        selectedProductId = $(this).data('id');
        selectedName.textContent = $(this).data('name') + ' — ' + $(this).data('price') + ' TK';
        results.style.display = 'none';
        searchInput.value = '';
        selected.classList.remove('d-none');
    });

    document.getElementById('bdcm-pm-add-btn').addEventListener('click', function() {
        if (!selectedProductId) return;
        ajax({ action: 'add', product_id: selectedProductId, qty: parseInt(qtyInput.value) || 1 }, function(data) {
            updateTotals(data);
            selectedProductId = null;
            selected.classList.add('d-none');
            qtyInput.value = 1;
        });
    });

    document.getElementById('bdcm-pm-cancel-btn').addEventListener('click', function() {
        selectedProductId = null;
        selected.classList.add('d-none');
        qtyInput.value = 1;
    });

    document.addEventListener('click', function(e) {
        if (!results.contains(e.target) && e.target !== searchInput) {
            results.style.display = 'none';
        }
    });
})();
</script>
