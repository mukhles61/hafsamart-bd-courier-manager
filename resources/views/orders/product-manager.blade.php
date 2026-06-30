<div class="card mt-3 mb-3" id="bdcm-product-manager"
     data-order-id="{{ $order->id }}"
     data-manage-url="{{ route('steadfast.orders.manage-products', $order->id) }}"
     data-search-url="{{ route('steadfast.orders.product-search') }}">

    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <h6 class="mb-0 fw-semibold">
                <i class="ti ti-packages me-2 text-primary"></i>পণ্য ম্যানেজ করুন
            </h6>
            <small class="text-muted">অর্ডারে পণ্য যোগ বা বাদ দিন</small>
        </div>
        <span class="badge bg-primary rounded-pill" id="bdcm-pm-count">
            {{ $order->products->count() }} টি পণ্য
        </span>
    </div>

    <div class="card-body p-0">

        {{-- Product list --}}
        <div id="bdcm-pm-products">
            @foreach($order->products as $p)
            <div class="d-flex align-items-center px-3 py-2 border-bottom bdcm-pm-row"
                 data-op-id="{{ $p->id }}">
                <div class="flex-shrink-0 me-3">
                    <div style="width:40px;height:40px;background:#f1f3f5;border-radius:8px;
                                display:flex;align-items:center;justify-content:center;">
                        <i class="ti ti-box text-muted"></i>
                    </div>
                </div>
                <div class="flex-grow-1 min-width-0">
                    <div class="fw-semibold text-truncate" style="font-size:14px;">
                        {{ $p->product_name }}
                    </div>
                    <div class="text-muted" style="font-size:12px;">
                        <span class="badge bg-light text-dark border me-1">× {{ $p->qty }}</span>
                        {{ number_format($p->price, 2) }} TK / পিস
                    </div>
                </div>
                <div class="flex-shrink-0 text-end ms-3">
                    <div class="fw-bold" style="font-size:14px;">
                        {{ number_format($p->price * $p->qty, 2) }} TK
                    </div>
                    <button type="button"
                            class="btn btn-sm btn-link text-danger p-0 bdcm-pm-remove"
                            data-op-id="{{ $p->id }}"
                            title="সরান">
                        <i class="ti ti-trash" style="font-size:16px;"></i>
                    </button>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Totals bar --}}
        <div class="px-3 py-2 bg-light border-bottom border-top d-flex justify-content-end gap-4">
            <div class="text-center">
                <div class="text-muted" style="font-size:11px;">সাব-টোটাল</div>
                <div class="fw-semibold" id="bdcm-pm-subtotal">
                    {{ number_format($order->sub_total, 2) }} TK
                </div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:11px;">শিপিং</div>
                <div class="fw-semibold">{{ number_format($order->shipping_amount, 2) }} TK</div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:11px;">ডিসকাউন্ট</div>
                <div class="fw-semibold text-danger">
                    − {{ number_format($order->discount_amount, 2) }} TK
                </div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:11px;">মোট</div>
                <div class="fw-bold text-primary" style="font-size:16px;" id="bdcm-pm-total">
                    {{ number_format($order->amount, 2) }} TK
                </div>
            </div>
        </div>

        {{-- Add product section --}}
        <div class="px-3 py-3">
            <label class="form-label fw-semibold mb-2" style="font-size:13px;">
                <i class="ti ti-search me-1"></i>পণ্য যোগ করুন
            </label>
            <div class="position-relative">
                <input type="text" id="bdcm-pm-search"
                       class="form-control form-control-sm ps-4"
                       placeholder="পণ্যের নাম বা SKU লিখুন...">
                <i class="ti ti-search position-absolute text-muted"
                   style="left:10px;top:50%;transform:translateY(-50%);font-size:14px;pointer-events:none;"></i>
            </div>

            {{-- Search results dropdown --}}
            <div id="bdcm-pm-results" class="list-group shadow-sm mt-1"
                 style="display:none;max-height:220px;overflow-y:auto;
                        position:absolute;z-index:1000;width:calc(100% - 3rem);"></div>

            {{-- Selected product add form --}}
            <div id="bdcm-pm-selected" class="d-none mt-2">
                <div class="bg-light rounded p-2 d-flex align-items-center gap-2">
                    <i class="ti ti-package text-success"></i>
                    <span id="bdcm-pm-selected-name"
                          class="flex-grow-1 text-truncate" style="font-size:13px;"></span>
                    <div class="d-flex align-items-center gap-1">
                        <label class="text-muted mb-0" style="font-size:12px;">পরিমাণ:</label>
                        <input type="number" id="bdcm-pm-qty"
                               class="form-control form-control-sm"
                               value="1" min="1" style="width:60px;">
                    </div>
                    <button type="button" id="bdcm-pm-add-btn"
                            class="btn btn-sm btn-success px-3">
                        <i class="ti ti-plus me-1"></i>যোগ করুন
                    </button>
                    <button type="button" id="bdcm-pm-cancel-btn"
                            class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-x"></i>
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
    var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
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
                if (res.success) {
                    Botble.showSuccess(res.message);
                    onSuccess(res.data);
                } else {
                    Botble.showError(res.message || 'সমস্যা হয়েছে।');
                }
            },
            error: function(xhr) {
                Botble.showError(xhr.responseJSON?.message || 'সমস্যা হয়েছে।');
            }
        });
    }

    function updateTotals(data) {
        document.getElementById('bdcm-pm-subtotal').textContent =
            parseFloat(data.sub_total).toFixed(2) + ' TK';
        document.getElementById('bdcm-pm-total').textContent =
            parseFloat(data.amount).toFixed(2) + ' TK';
        document.getElementById('bdcm-pm-count').textContent =
            data.products.length + ' টি পণ্য';

        var container = document.getElementById('bdcm-pm-products');
        container.innerHTML = data.products.map(function(p) {
            return '<div class="d-flex align-items-center px-3 py-2 border-bottom bdcm-pm-row" data-op-id="'+p.id+'">' +
                '<div class="flex-shrink-0 me-3">' +
                '<div style="width:40px;height:40px;background:#f1f3f5;border-radius:8px;display:flex;align-items:center;justify-content:center;">' +
                '<i class="ti ti-box text-muted"></i></div></div>' +
                '<div class="flex-grow-1 min-width-0">' +
                '<div class="fw-semibold text-truncate" style="font-size:14px;">'+p.name+'</div>' +
                '<div class="text-muted" style="font-size:12px;">' +
                '<span class="badge bg-light text-dark border me-1">× '+p.qty+'</span>' +
                parseFloat(p.price).toFixed(2)+' TK / পিস</div></div>' +
                '<div class="flex-shrink-0 text-end ms-3">' +
                '<div class="fw-bold" style="font-size:14px;">'+parseFloat(p.total).toFixed(2)+' TK</div>' +
                '<button type="button" class="btn btn-sm btn-link text-danger p-0 bdcm-pm-remove" ' +
                'data-op-id="'+p.id+'" title="সরান"><i class="ti ti-trash" style="font-size:16px;"></i></button>' +
                '</div></div>';
        }).join('');
    }

    $(document).on('click', '.bdcm-pm-remove', function() {
        var opId = $(this).data('op-id');
        if (!confirm('এই পণ্যটি অর্ডার থেকে সরাবেন?')) return;
        ajax({ action: 'remove', order_product_id: opId }, updateTotals);
    });

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        var q = this.value.trim();
        if (q.length < 2) { results.style.display = 'none'; return; }
        searchTimer = setTimeout(function() {
            fetch(searchUrl + '?q=' + encodeURIComponent(q))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.data || !data.data.length) {
                        results.style.display = 'none'; return;
                    }
                    results.innerHTML = data.data.map(function(p) {
                        return '<button type="button" class="list-group-item list-group-item-action py-2 bdcm-pm-pick" ' +
                            'data-id="'+p.id+'" data-name="'+p.name+'" data-price="'+(p.sale_price||p.price)+'">' +
                            '<div class="d-flex justify-content-between align-items-center">' +
                            '<div><span class="fw-semibold" style="font-size:13px;">'+p.name+'</span>' +
                            '<br><small class="text-muted">SKU: '+p.sku+'</small></div>' +
                            '<span class="badge bg-primary ms-2">'+parseFloat(p.sale_price||p.price).toFixed(2)+' TK</span>' +
                            '</div></button>';
                    }).join('');
                    results.style.display = 'block';
                });
        }, 400);
    });

    $(document).on('click', '.bdcm-pm-pick', function() {
        selectedProductId = $(this).data('id');
        selectedName.textContent = $(this).data('name') +
            ' — ' + parseFloat($(this).data('price')).toFixed(2) + ' TK';
        results.style.display = 'none';
        searchInput.value = '';
        selected.classList.remove('d-none');
    });

    document.getElementById('bdcm-pm-add-btn').addEventListener('click', function() {
        if (!selectedProductId) return;
        var qty = parseInt(qtyInput.value) || 1;
        ajax({ action: 'add', product_id: selectedProductId, qty: qty }, function(data) {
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
