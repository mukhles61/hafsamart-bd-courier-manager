@php
    /**
     * Order product manager panel rendered full-width into the ecommerce order
     * detail page via the `ecommerce_order_detail_bottom` filter.
     *
     * @var \Botble\Ecommerce\Models\Order $order
     */
@endphp

<div class="card mt-3" id="bdcm-product-manager"
     data-order-id="{{ $order->id }}"
     data-manage-url="{{ route('steadfast.orders.manage-products', $order->id) }}"
     data-search-url="{{ route('steadfast.orders.product-search') }}">
    <div class="card-header">
        <h6 class="card-title mb-0">
            <i class="ti ti-package me-1"></i> পণ্য ম্যানেজ করুন
        </h6>
    </div>
    <div class="card-body">

        {{-- Current products list --}}
        <div id="bdcm-pm-products">
        @foreach($order->products as $p)
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom bdcm-pm-row"
                 data-op-id="{{ $p->id }}">
                <div>
                    <span class="fw-semibold">{{ $p->product_name }}</span>
                    <small class="text-muted ms-2">× {{ $p->qty }} @ {{ number_format($p->price, 2) }} TK</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold">{{ number_format($p->price * $p->qty, 2) }} TK</span>
                    <button type="button" class="btn btn-sm btn-outline-danger bdcm-pm-remove"
                            data-op-id="{{ $p->id }}"
                            title="সরান">
                        <i class="ti ti-trash"></i>
                    </button>
                </div>
            </div>
        @endforeach
        </div>

        {{-- Totals --}}
        <div class="mt-2 text-end">
            <small class="text-muted">সাব-টোটাল: </small>
            <strong id="bdcm-pm-subtotal">{{ number_format($order->sub_total, 2) }} TK</strong>
            &nbsp;|&nbsp;
            <small class="text-muted">মোট: </small>
            <strong id="bdcm-pm-total">{{ number_format($order->amount, 2) }} TK</strong>
        </div>

        {{-- Add product --}}
        <div class="mt-3 border-top pt-3">
            <label class="form-label fw-semibold">পণ্য যোগ করুন</label>
            <div class="input-group mb-2">
                <input type="text" id="bdcm-pm-search" class="form-control form-control-sm"
                       placeholder="পণ্যের নাম বা SKU লিখুন...">
            </div>
            <div id="bdcm-pm-results" class="list-group mb-2" style="display:none; max-height:200px; overflow-y:auto;"></div>
            <div id="bdcm-pm-selected" class="d-none">
                <div class="d-flex align-items-center gap-2">
                    <span id="bdcm-pm-selected-name" class="flex-1 small"></span>
                    <input type="number" id="bdcm-pm-qty" class="form-control form-control-sm"
                           value="1" min="1" style="width:70px;">
                    <button type="button" id="bdcm-pm-add-btn" class="btn btn-sm btn-success">
                        <i class="ti ti-plus"></i> যোগ করুন
                    </button>
                    <button type="button" id="bdcm-pm-cancel-btn" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-x"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var panel      = document.getElementById('bdcm-product-manager');
    if (!panel) return;
    var manageUrl  = panel.dataset.manageUrl;
    var searchUrl  = panel.dataset.searchUrl;
    var csrf       = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var searchInput = document.getElementById('bdcm-pm-search');
    var results    = document.getElementById('bdcm-pm-results');
    var selected   = document.getElementById('bdcm-pm-selected');
    var selectedName = document.getElementById('bdcm-pm-selected-name');
    var qtyInput   = document.getElementById('bdcm-pm-qty');
    var selectedProductId = null;
    var searchTimer = null;

    function ajax(data, onSuccess) {
        $.ajax({
            method: 'POST',
            url: manageUrl,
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

        // Rebuild product rows
        var container = document.getElementById('bdcm-pm-products');
        container.innerHTML = data.products.map(function(p) {
            return '<div class="d-flex align-items-center justify-content-between py-2 border-bottom bdcm-pm-row" data-op-id="'+p.id+'">' +
                '<div><span class="fw-semibold">'+p.name+'</span>' +
                '<small class="text-muted ms-2">× '+p.qty+' @ '+parseFloat(p.price).toFixed(2)+' TK</small></div>' +
                '<div class="d-flex align-items-center gap-2">' +
                '<span class="fw-bold">'+parseFloat(p.total).toFixed(2)+' TK</span>' +
                '<button type="button" class="btn btn-sm btn-outline-danger bdcm-pm-remove" data-op-id="'+p.id+'" title="সরান"><i class="ti ti-trash"></i></button>' +
                '</div></div>';
        }).join('');
    }

    // Remove product
    $(document).on('click', '.bdcm-pm-remove', function() {
        var opId = $(this).data('op-id');
        if (!confirm('এই পণ্যটি অর্ডার থেকে সরাবেন?')) return;
        ajax({ action: 'remove', order_product_id: opId }, updateTotals);
    });

    // Search products
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        var q = this.value.trim();
        if (q.length < 2) { results.style.display = 'none'; return; }
        searchTimer = setTimeout(function() {
            fetch(searchUrl + '?q=' + encodeURIComponent(q))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.data.length) { results.style.display = 'none'; return; }
                    results.innerHTML = data.data.map(function(p) {
                        return '<button type="button" class="list-group-item list-group-item-action small bdcm-pm-pick" ' +
                               'data-id="'+p.id+'" data-name="'+p.name+'" data-price="'+(p.sale_price||p.price)+'">' +
                               p.name + ' <span class="text-muted">('+p.sku+')</span> — ' +
                               parseFloat(p.sale_price||p.price).toFixed(2) + ' TK' +
                               '</button>';
                    }).join('');
                    results.style.display = 'block';
                });
        }, 400);
    });

    // Pick product from search
    $(document).on('click', '.bdcm-pm-pick', function() {
        selectedProductId = $(this).data('id');
        selectedName.textContent = $(this).data('name') + ' — ' +
            parseFloat($(this).data('price')).toFixed(2) + ' TK';
        results.style.display = 'none';
        searchInput.value = '';
        selected.classList.remove('d-none');
    });

    // Add product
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
})();
</script>
