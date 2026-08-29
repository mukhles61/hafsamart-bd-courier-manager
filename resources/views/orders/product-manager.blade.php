<div class="card mt-3 mb-3" id="bdcm-product-manager"
     data-order-id="{{ $order->id }}"
     data-manage-url="{{ route('steadfast.orders.manage-products', $order->id) }}"
     data-search-url="{{ route('steadfast.orders.product-search') }}"
     data-locked="{{ $isLocked ? '1' : '0' }}"
     data-can-override="{{ $canOverride ? '1' : '0' }}">

    @php
        // Rendered once so the server @foreach and the JS makeRow() use identical
        // SVG markup — keeps box/trash icons from flipping after add/remove.
        $boxIcon = \Botble\Base\Facades\BaseHelper::renderIcon('ti ti-box', attributes: ['class' => 'text-muted', 'style' => 'font-size:15px;']);
        $trashIcon = \Botble\Base\Facades\BaseHelper::renderIcon('ti ti-trash', attributes: ['style' => 'font-size:14px;']);
    @endphp

    {{-- Collapsible Header --}}
    <div class="bdcm-pm-toggle"
         style="padding:12px 16px; display:flex; align-items:center;
                justify-content:space-between; cursor:pointer; user-select:none;">
        <div class="d-flex align-items-center gap-3">
            <div style="width:32px; height:32px; background:var(--tblr-primary-lt);
                        border-radius:8px; display:flex; align-items:center;
                        justify-content:center; flex-shrink:0;">
                <x-core::icon name="ti ti-packages" class="text-primary" style="font-size:16px;" />
            </div>
            <div>
                <div class="fw-semibold" style="font-size:13px;">পণ্য ম্যানেজ করুন</div>
                <div class="text-muted" style="font-size:11px;">অর্ডারে পণ্য যোগ বা বাদ দিন</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-lt text-primary rounded-pill"
                  id="bdcm-pm-count" style="font-size:11px;">
                {{ $order->products->count() }} টি পণ্য
            </span>
            <x-core::icon name="ti ti-chevron-down" class="bdcm-pm-chevron text-muted"
               style="font-size:16px; transition:transform 0.2s;" />
        </div>
    </div>

    {{-- Collapsible Body (default hidden) --}}
    <div class="bdcm-pm-body" style="display:none; border-top:1px solid #e6e8ec;">

        @if($isLocked)
            <div id="bdcm-pm-lock-banner"
                 class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2"
                 style="background:{{ $canOverride ? '#fff8e6' : '#fff5f5' }}; border-bottom:1px solid {{ $canOverride ? '#f5d98b' : '#f5c2c7' }};">
                <div style="font-size:12px; color:{{ $canOverride ? '#8a6100' : '#b02a37' }};">
                    <strong>এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে -- পণ্য পরিবর্তন করা যাবে না।</strong>
                    @if($canOverride)
                        <div class="text-muted mt-1" style="font-size:11px;">নিচের বাটনে ক্লিক করলে সম্পাদনা চালু হবে -- প্রতিটি পরিবর্তন অডিট লগে রেকর্ড হবে।</div>
                    @endif
                </div>
                @if($canOverride)
                    <button type="button" id="bdcm-pm-unlock-btn" class="btn btn-warning btn-sm"
                            style="font-size:11px; white-space:nowrap; flex-shrink:0;">
                        <x-core::icon name="ti ti-lock-open" class="me-1" style="font-size:12px;" />Unlock editing
                    </button>
                @endif
            </div>
        @endif

        {{-- Product rows --}}
        <div id="bdcm-pm-products">
            @foreach($order->products as $p)
            <div class="d-flex align-items-center px-3 py-2 border-bottom bdcm-pm-row"
                 data-op-id="{{ $p->id }}">
                <div style="width:36px; height:36px; background:#f4f6fa;
                            border:1px solid #e6e8ec; border-radius:8px;
                            display:flex; align-items:center; justify-content:center;
                            flex-shrink:0; margin-right:10px;">
                    {!! $boxIcon !!}
                </div>
                <div class="flex-grow-1" style="min-width:0;">
                    <div class="fw-semibold text-truncate" style="font-size:13px;">
                        {{ $p->product_name }}
                    </div>
                    <div class="text-muted" style="font-size:11px; margin-top:2px;">
                        <span style="background:#f4f6fa; border:1px solid #e6e8ec;
                                     border-radius:4px; padding:1px 5px;
                                     font-size:10px; margin-right:3px;">× {{ $p->qty }}</span>
                        {{ number_format($p->price, 2) }} TK / পিস
                    </div>
                </div>
                <div class="fw-semibold ms-2 me-3" style="font-size:13px; flex-shrink:0;">
                    {{ number_format($p->price * $p->qty, 2) }} TK
                </div>
                <button type="button"
                        class="bdcm-pm-remove"
                        data-op-id="{{ $p->id }}"
                        aria-label="সরান" title="সরান"
                        style="width:28px; height:28px; flex-shrink:0;
                               border:1px solid #f5c2c7; border-radius:6px;
                               background:#fff5f5; color:#d63939;
                               display:flex; align-items:center; justify-content:center;
                               cursor:pointer; padding:0;">
                    {!! $trashIcon !!}
                </button>
            </div>
            @endforeach
        </div>

        {{-- Totals --}}
        <div class="d-flex justify-content-end gap-4 px-3 py-2 border-bottom border-top"
             style="background:#f8f9fa;">
            <div class="text-center">
                <div class="text-muted" style="font-size:10px;">সাব-টোটাল</div>
                <div class="fw-semibold" style="font-size:12px;" id="bdcm-pm-subtotal">
                    {{ number_format($order->sub_total, 2) }} TK
                </div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:10px;">শিপিং</div>
                <div class="fw-semibold" style="font-size:12px;">
                    {{ number_format($order->shipping_amount, 2) }} TK
                </div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:10px;">ডিসকাউন্ট</div>
                <div class="fw-semibold text-danger" style="font-size:12px;">
                    − {{ number_format($order->discount_amount, 2) }} TK
                </div>
            </div>
            <div class="text-center">
                <div class="text-muted" style="font-size:10px;">মোট</div>
                <div class="fw-semibold text-primary" style="font-size:14px;" id="bdcm-pm-total">
                    {{ number_format($order->amount, 2) }} TK
                </div>
            </div>
        </div>

        {{-- Add product --}}
        <div class="px-3 pt-3 pb-3 bdcm-pm-add-section">
            <div class="fw-semibold mb-2" style="font-size:12px;">পণ্য যোগ করুন</div>
            <div class="position-relative mb-2">
                <x-core::icon name="ti ti-search" class="position-absolute text-muted"
                   style="left:9px; top:50%; transform:translateY(-50%);
                          font-size:13px; pointer-events:none;" />
                <input type="text" id="bdcm-pm-search"
                       class="form-control form-control-sm"
                       style="padding-left:30px;"
                       placeholder="পণ্যের নাম বা SKU লিখুন...">
            </div>

            {{-- Search results --}}
            <div id="bdcm-pm-results"
                 style="display:none; border:1px solid #e6e8ec; border-radius:8px;
                        overflow:hidden; max-height:200px; overflow-y:auto;
                        margin-bottom:8px;"></div>

            {{-- Attribute picker (shown when a variable product is picked) --}}
            <div id="bdcm-pm-varpick" style="display:none;"></div>

            {{-- Selected product --}}
            <div id="bdcm-pm-selected" class="d-none">
                <div class="d-flex align-items-center gap-2 p-2 rounded"
                     style="background:#f0fdf4; border:1px solid #86efac;">
                    <x-core::icon name="ti ti-package" class="text-success" style="font-size:15px; flex-shrink:0;" />
                    <span id="bdcm-pm-selected-name"
                          class="flex-grow-1 text-truncate fw-semibold"
                          style="font-size:12px; color:#166534;"></span>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span class="text-muted" style="font-size:11px;">পরিমাণ</span>
                        <input type="number" id="bdcm-pm-qty"
                               class="form-control form-control-sm"
                               value="1" min="1"
                               style="width:52px; text-align:center; font-size:12px;">
                        <button type="button" id="bdcm-pm-add-btn"
                                class="btn btn-success btn-sm"
                                style="font-size:12px; white-space:nowrap; padding:3px 10px;">
                            <x-core::icon name="ti ti-plus" class="me-1" />যোগ করুন
                        </button>
                        <button type="button" id="bdcm-pm-cancel-btn"
                                class="btn btn-outline-secondary btn-sm"
                                style="padding:3px 7px;">
                            <x-core::icon name="ti ti-x" style="font-size:12px;" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('plugins/steadfast::orders.partials.variation-picker')

<script>
(function() {
    var panel = document.getElementById('bdcm-product-manager');
    if (!panel) return;

    // Toggle collapse
    panel.querySelector('.bdcm-pm-toggle').addEventListener('click', function() {
        var body = panel.querySelector('.bdcm-pm-body');
        var chevron = panel.querySelector('.bdcm-pm-chevron');
        var open = body.style.display !== 'none';
        body.style.display = open ? 'none' : 'block';
        chevron.style.transform = open ? '' : 'rotate(180deg)';
    });

    var manageUrl = panel.dataset.manageUrl;
    var searchUrl = panel.dataset.searchUrl;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var searchInput = document.getElementById('bdcm-pm-search');
    var results = document.getElementById('bdcm-pm-results');
    var selected = document.getElementById('bdcm-pm-selected');
    var selectedName = document.getElementById('bdcm-pm-selected-name');
    var qtyInput = document.getElementById('bdcm-pm-qty');
    var selectedProductId = null;
    // Set only when the picked product is variable -- carries the chosen
    // variation's own (child) product id, which is what the add endpoint
    // actually puts on the order line.
    var selectedVariationId = null;
    var selectedPickName = '';
    var searchTimer = null;

    var varPicker = window.bdcmVariationPicker(document.getElementById('bdcm-pm-varpick'), {
        onChoose: function (variation) {
            selectedVariationId = variation.product_id;
            var attr = (variation.label || '').replace(/^\(|\)$/g, '');
            selectedName.textContent = selectedPickName + (attr ? ' — ' + attr : '') + ' — ' + Number(variation.price).toFixed(2) + ' TK';
            selected.classList.remove('d-none');
        },
        onCancel: function () {
            selectedProductId = null;
            selectedVariationId = null;
        }
    });

    // Courier-lock override state -- isLocked never changes client-side
    // (it reflects the real steadfast_is_sent flag as of page load);
    // overrideConfirmed only exists so an override-permitted user's own
    // confirm() dialog gates the UI for the REST of this page view. The
    // real, only-thing-that-matters gate is server-side in
    // OrderProductManagerController::update() -- this is UX, not security.
    var isLocked = panel.dataset.locked === '1';
    var overrideConfirmed = false;

    function applyLockState() {
        var locked = isLocked && !overrideConfirmed;
        [document.getElementById('bdcm-pm-products'), panel.querySelector('.bdcm-pm-add-section')].forEach(function(el) {
            if (!el) return;
            el.style.opacity = locked ? '0.5' : '';
            el.style.pointerEvents = locked ? 'none' : '';
        });
    }
    applyLockState();

    var unlockBtn = document.getElementById('bdcm-pm-unlock-btn');
    if (unlockBtn) unlockBtn.addEventListener('click', function() {
        if (!confirm('This order was already sent to courier. Editing products now may cause a mismatch with what the courier has. Continue?')) return;
        overrideConfirmed = true;
        applyLockState();
        unlockBtn.disabled = true;
        unlockBtn.textContent = 'Editing unlocked';
    });

    function ajax(data, onSuccess) {
        $.ajax({
            method: 'POST', url: manageUrl,
            data: Object.assign({ _token: csrf, override_lock: overrideConfirmed ? 1 : 0 }, data),
            success: function(res) {
                if (res.success) { Botble.showSuccess(res.message); onSuccess(res.data); }
                else { Botble.showError(res.message || 'সমস্যা হয়েছে।'); }
            },
            error: function(xhr) {
                Botble.showError((xhr.responseJSON && xhr.responseJSON.message) || 'সমস্যা হয়েছে।');
            }
        });
    }

    // Thousands-grouped to 2 decimals, matching the server's number_format() so
    // the panel's own figures read identically before and after a page reload.
    function fmtTk(value) {
        return (parseFloat(value) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function makeRow(p) {
        return '<div class="d-flex align-items-center px-3 py-2 border-bottom bdcm-pm-row" data-op-id="'+p.id+'">' +
            '<div style="width:36px;height:36px;background:#f4f6fa;border:1px solid #e6e8ec;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-right:10px;">' +
            @json($boxIcon) + '</div>' +
            '<div class="flex-grow-1" style="min-width:0;">' +
            '<div class="fw-semibold text-truncate" style="font-size:13px;">'+p.name+'</div>' +
            '<div class="text-muted" style="font-size:11px;margin-top:2px;">' +
            '<span style="background:#f4f6fa;border:1px solid #e6e8ec;border-radius:4px;padding:1px 5px;font-size:10px;margin-right:3px;">× '+p.qty+'</span>' +
            fmtTk(p.price)+' TK / পিস</div></div>' +
            '<div class="fw-semibold ms-2 me-3" style="font-size:13px;flex-shrink:0;">'+fmtTk(p.total)+' TK</div>' +
            '<button type="button" class="bdcm-pm-remove" data-op-id="'+p.id+'" aria-label="সরান" title="সরান" ' +
            'style="width:28px;height:28px;flex-shrink:0;border:1px solid #f5c2c7;border-radius:6px;background:#fff5f5;color:#d63939;display:flex;align-items:center;justify-content:center;cursor:pointer;padding:0;">' +
            @json($trashIcon) + '</button></div>';
    }

    function updateTotals(data) {
        document.getElementById('bdcm-pm-subtotal').textContent = fmtTk(data.sub_total) + ' TK';
        document.getElementById('bdcm-pm-total').textContent = fmtTk(data.amount) + ' TK';
        document.getElementById('bdcm-pm-count').textContent = data.products.length + ' টি পণ্য';
        document.getElementById('bdcm-pm-products').innerHTML = data.products.map(makeRow).join('');

        // Mirror the change onto the rest of the native order-edit screen so the admin
        // sees exactly what a full page reload would show, without reloading:
        //   1. the native line-items table (plugins/ecommerce::orders.edit.order-products,
        //      rendered as <table class="order-products-table">);
        //   2. the native order summary table (Quantity / Sub-amount / Discount / Shipping /
        //      Tax / Total / Paid), rendered by plugins/ecommerce::orders.edit.order-info as
        //      the single <table> inside .col-md-6.offset-md-6 -- verified unique on this page.
        // Both are re-pulled from one fresh GET of the current page and swapped in place.
        var botbleTable = document.querySelector('.order-products-table');
        var summaryTable = document.querySelector('.col-md-6.offset-md-6 table');
        if (botbleTable || summaryTable) {
            $.ajax({
                url: window.location.href,
                method: 'GET',
                success: function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var newTable = doc.querySelector('.order-products-table');
                    if (botbleTable && newTable) {
                        botbleTable.innerHTML = newTable.innerHTML;
                    }
                    var newSummary = doc.querySelector('.col-md-6.offset-md-6 table');
                    if (summaryTable && newSummary) {
                        summaryTable.innerHTML = newSummary.innerHTML;
                    }
                }
            });
        }

        // The steadfast discount sidebar panel caches the order sub-total at page load
        // (it drives its live preview + reverse-calc). Tell it the figure moved so it can
        // refresh its cached value and its own summary display. No-op if that panel is
        // absent. Passing the server-confirmed numbers straight through -- never anything
        // derived from unsaved input in that panel's own fields.
        document.dispatchEvent(new CustomEvent('bdcm:order-totals-changed', {
            detail: {
                sub_total: parseFloat(data.sub_total) || 0,
                amount: parseFloat(data.amount) || 0
            }
        }));
    }

    $(document).on('click', '.bdcm-pm-remove', function() {
        if (!confirm('এই পণ্যটি অর্ডার থেকে সরাবেন?')) return;
        ajax({ action: 'remove', order_product_id: $(this).data('op-id') }, updateTotals);
    });

    if (searchInput) searchInput.addEventListener('input', function() {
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
                        var variableBadge = p.is_variable
                            ? '<span style="background:#fff4e5;color:#b26a00;font-size:10px;font-weight:500;padding:1px 6px;border-radius:4px;white-space:nowrap;margin-left:6px;">অপশন আছে</span>'
                            : '';
                        return '<div class="bdcm-pm-pick" data-id="'+p.id+'" data-name="'+p.name+'" data-price="'+price+'" data-variable="'+(p.is_variable ? 1 : 0)+'" ' +
                            'style="padding:9px 12px;display:flex;justify-content:space-between;align-items:center;cursor:pointer;border-bottom:1px solid #e6e8ec;" ' +
                            'onmouseover="this.style.background=\'#f4f6fa\'" onmouseout="this.style.background=\'\'">' +
                            '<div><div style="font-size:12px;font-weight:500;">'+p.name+variableBadge+'</div>' +
                            '<div style="font-size:11px;color:#888;">SKU: '+p.sku+'</div></div>' +
                            '<span style="background:#e8f0fe;color:#1a56db;font-size:11px;font-weight:500;padding:2px 7px;border-radius:4px;white-space:nowrap;flex-shrink:0;margin-left:8px;">'+price+' TK</span>' +
                            '</div>';
                    }).join('');
                    results.style.display = 'block';
                });
        }, 400);
    });

    $(document).on('click', '.bdcm-pm-pick', function() {
        var $pick = $(this);
        selectedProductId = $pick.data('id');
        selectedVariationId = null;
        selectedPickName = $pick.data('name');
        results.style.display = 'none';
        if (searchInput) searchInput.value = '';

        // Variable product -> pick an attribute combination first; the add
        // endpoint gets the chosen variation's id, not this parent's.
        if (String($pick.data('variable')) === '1') {
            selected.classList.add('d-none');
            varPicker.open(selectedProductId, selectedPickName);
            return;
        }

        selectedName.textContent = selectedPickName + ' — ' + $pick.data('price') + ' TK';
        selected.classList.remove('d-none');
    });

    var addBtn = document.getElementById('bdcm-pm-add-btn');
    if (addBtn) addBtn.addEventListener('click', function() {
        if (!selectedProductId) return;
        ajax({ action: 'add', product_id: selectedProductId, variation_id: selectedVariationId || '', qty: parseInt(qtyInput.value) || 1 }, function(data) {
            updateTotals(data);
            selectedProductId = null;
            selectedVariationId = null;
            selected.classList.add('d-none');
            qtyInput.value = 1;
        });
    });

    var cancelBtn = document.getElementById('bdcm-pm-cancel-btn');
    if (cancelBtn) cancelBtn.addEventListener('click', function() {
        selectedProductId = null;
        selectedVariationId = null;
        selected.classList.add('d-none');
        qtyInput.value = 1;
    });

    document.addEventListener('click', function(e) {
        if (results && !results.contains(e.target) && e.target !== searchInput) {
            results.style.display = 'none';
        }
    });
})();
</script>
