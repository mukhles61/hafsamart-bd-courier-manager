{{--
  Guest order creation: name/phone/address + a lightweight product picker
  (reuses steadfast's own product-search endpoint, already built for the
  order-edit product-manager panel). Submits to steadfast.orders.guest-store,
  which creates the order with no Customer account at all (user_id=0) -- see
  GuestOrderController/GuestOrderRequest for why the normal orders.store
  endpoint can't be used for this. No note field here -- Order Information
  already has one; this deliberately doesn't duplicate it.

  Deliberately NOT wired into the Vue <create-order> component -- its own
  submit button is hard-disabled until a customer is selected or created
  (verified in the compiled component), so a guest path has to be a fully
  separate form, not an interception of the Vue app's own flow.

  Also doubles as the pre-fill target when reordering a GUEST order (see
  ReorderAction): Botble's own orders.reorder page only pre-fills the
  address panel when the source order has a real customer_id (Vue-side
  v-if="child_customer_id && child_customer" gate) -- for a guest source
  order that's always false, so the panel never shows. When this page loads
  with ?steadfast_guest_reorder=<order_id> in the URL, this panel fetches
  that order's address + line items from steadfast.orders.guest-reorder-prefill
  and fills itself in, instead of relying on the broken Vue path.
--}}
@php
    // Rendered once and passed into JS as a json-encoded value below -- an
    // x-core icon tag used directly inside a JS string literal gets
    // Blade-compiled into multi-line SVG markup, which breaks the string
    // with raw unescaped newlines (a real bug this file shipped with:
    // silently killed the ENTIRE inline script, not just the trash icon).
    // Json-encoding escapes newlines properly, same pattern already used in
    // orders/product-manager.blade.php for the same reason.
    $trashIcon = \Botble\Base\Facades\BaseHelper::renderIcon('ti ti-trash', attributes: ['style' => 'font-size:13px;']);
@endphp
<div class="card mb-3" id="steadfast-guest-order">
    <div class="card-header d-flex align-items-center justify-content-between" style="cursor:pointer;" id="steadfast-guest-order-toggle">
        <h4 class="card-title mb-0">গেস্ট অর্ডার (কাস্টমার অ্যাকাউন্ট ছাড়া)</h4>
        <x-core::icon name="ti ti-chevron-down" class="steadfast-go-chevron text-muted" style="font-size:16px; transition:transform 0.2s;" />
    </div>
    <div class="card-body" id="steadfast-guest-order-body" style="display:none;">
        <p class="text-muted" style="font-size:12px;">
            শুধু নাম, মোবাইল ও ঠিকানা দিয়ে দ্রুত একটি অর্ডার তৈরি করুন — কোনো কাস্টমার অ্যাকাউন্ট তৈরি হবে না।
        </p>

        <div class="row g-2 mb-3">
            <div class="col-md-4">
                <label class="form-label required">নাম</label>
                <input type="text" class="form-control" id="steadfast-go-name">
            </div>
            <div class="col-md-4">
                <label class="form-label required">মোবাইল নম্বর</label>
                <input type="text" class="form-control" id="steadfast-go-phone" placeholder="01XXXXXXXXX">
            </div>
            <div class="col-md-4">
                <label class="form-label">শিপিং চার্জ</label>
                <input type="number" min="0" step="0.01" class="form-control" id="steadfast-go-shipping" value="0">
            </div>
            <div class="col-md-12">
                <label class="form-label required">ঠিকানা</label>
                <input type="text" class="form-control" id="steadfast-go-address">
            </div>
            <div class="col-md-6">
                <label class="form-label" style="font-size:12px;">অ্যাডমিন নোট <span class="text-muted">— শুধু ভেতরের জন্য</span></label>
                <textarea class="form-control form-control-sm" id="steadfast-go-admin-note" rows="2"
                          placeholder="ইনভয়েস বা কুরিয়ারে যাবে না"></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" style="font-size:12px;">কুরিয়ার নোট <span class="text-muted">— কুরিয়ারে যাবে</span></label>
                <textarea class="form-control form-control-sm" id="steadfast-go-courier-note" rows="2"
                          placeholder="ডেলিভারি ম্যানের জন্য নির্দেশনা (ইনভয়েস/লেবেলে ছাপা হবে না)"></textarea>
            </div>
        </div>

        <div class="fw-semibold mb-2" style="font-size:13px;">পণ্য যোগ করুন</div>
        <div class="position-relative mb-2">
            <input type="text" class="form-control form-control-sm" id="steadfast-go-search" placeholder="পণ্যের নাম বা SKU লিখুন...">
            <div id="steadfast-go-results" style="display:none; position:absolute; z-index:20; left:0; right:0; background:#fff; border:1px solid #e6e8ec; border-radius:8px; max-height:220px; overflow-y:auto; box-shadow:0 4px 12px rgba(0,0,0,.08);"></div>
        </div>

        {{-- Attribute picker (shown when a variable product is picked) --}}
        <div id="steadfast-go-varpick" style="display:none; margin-bottom:8px;"></div>

        @include('plugins/steadfast::orders.partials.variation-picker')

        <div id="steadfast-go-cart-empty" class="text-muted" style="font-size:12px;">এখনো কোনো পণ্য যোগ করা হয়নি।</div>
        <div id="steadfast-go-cart" style="display:none; border:1px solid #e6e8ec; border-radius:8px; overflow:hidden; margin-bottom:10px;"></div>

        <div class="d-flex justify-content-end mb-3" id="steadfast-go-subtotal-row" style="display:none !important;">
            <div class="text-end">
                <div class="text-muted" style="font-size:11px;">সাব-টোটাল</div>
                <div class="fw-semibold" id="steadfast-go-subtotal" style="font-size:14px;">0.00 TK</div>
            </div>
        </div>

        <div id="steadfast-go-error" class="alert alert-danger" style="display:none;"></div>

        <button type="button" class="btn btn-primary" id="steadfast-go-submit">
            <x-core::icon name="ti ti-shopping-cart" class="me-1" />গেস্ট অর্ডার তৈরি করুন
        </button>
    </div>
</div>

<script>
(function () {
    'use strict';

    function steadfastInitGuestOrder() {
        var panel = document.getElementById('steadfast-guest-order');
        if (!panel) {
            return;
        }

        var toggle = document.getElementById('steadfast-guest-order-toggle');
        var body = document.getElementById('steadfast-guest-order-body');
        var chevron = panel.querySelector('.steadfast-go-chevron');

        function openPanel() {
            body.style.display = 'block';
            chevron.style.transform = 'rotate(180deg)';
        }

        toggle.addEventListener('click', function () {
            var open = body.style.display !== 'none';
            body.style.display = open ? 'none' : 'block';
            chevron.style.transform = open ? '' : 'rotate(180deg)';
        });

        var csrfToken = document.querySelector('meta[name="csrf-token"]');
        csrfToken = csrfToken ? csrfToken.getAttribute('content') : '';

        var nameInput = document.getElementById('steadfast-go-name');
        var phoneInput = document.getElementById('steadfast-go-phone');
        var addressInput = document.getElementById('steadfast-go-address');
        var shippingInput = document.getElementById('steadfast-go-shipping');
        var searchInput = document.getElementById('steadfast-go-search');
        var results = document.getElementById('steadfast-go-results');
        var cartBox = document.getElementById('steadfast-go-cart');
        var cartEmpty = document.getElementById('steadfast-go-cart-empty');
        var subtotalRow = document.getElementById('steadfast-go-subtotal-row');
        var subtotalEl = document.getElementById('steadfast-go-subtotal');
        var errorBox = document.getElementById('steadfast-go-error');
        var submitBtn = document.getElementById('steadfast-go-submit');

        var searchUrl = '{{ route('steadfast.orders.product-search') }}';
        var submitUrl = '{{ route('steadfast.orders.guest-store') }}';
        var editUrlTemplate = '{{ route('orders.edit', ['order' => '999999999']) }}';
        var prefillUrlTemplate = '{{ route('steadfast.orders.guest-reorder-prefill', ['order' => '999999999']) }}';
        var adminNoteInput = document.getElementById('steadfast-go-admin-note');
        var courierNoteInput = document.getElementById('steadfast-go-courier-note');

        var cart = [];
        var searchTimer = null;

        // For a variable product, pick an attribute combination first; the
        // chosen variation's own id is what goes into the cart (and into
        // products[].id on submit), so OrderController::store() resolves it as
        // that exact variation.
        var varPicker = window.bdcmVariationPicker(document.getElementById('steadfast-go-varpick'), {
            onChoose: function (variation) {
                addToCart({
                    id: variation.product_id,
                    name: pendingPickName,
                    label: (variation.label || '').replace(/^\(|\)$/g, ''),
                    price: Number(variation.price) || 0
                });
            },
            onCancel: function () {}
        });
        var pendingPickName = '';

        function addToCart(entry) {
            var existing = cart.find(function (item) { return item.id === entry.id; });
            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({ id: entry.id, name: entry.name, label: entry.label || '', price: entry.price, qty: 1 });
            }
            renderCart();
        }

        function escapeHtml(value) {
            var div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        }

        function renderCart() {
            if (! cart.length) {
                cartBox.style.display = 'none';
                cartEmpty.style.display = 'block';
                subtotalRow.style.setProperty('display', 'none', 'important');
                cartBox.innerHTML = '';
                return;
            }

            cartEmpty.style.display = 'none';
            cartBox.style.display = 'block';
            subtotalRow.style.setProperty('display', 'flex', 'important');

            var subtotal = 0;
            var html = '';

            cart.forEach(function (item, index) {
                var lineTotal = item.price * item.qty;
                subtotal += lineTotal;

                html += '' +
                    '<div class="d-flex align-items-center px-3 py-2 border-bottom" style="gap:8px;">' +
                        '<div class="flex-grow-1" style="min-width:0;">' +
                            '<div class="fw-semibold text-truncate" style="font-size:13px;">' + escapeHtml(item.name) + '</div>' +
                            (item.label ? '<div class="text-muted text-truncate" style="font-size:10px;">' + escapeHtml(item.label) + '</div>' : '') +
                            '<div class="text-muted" style="font-size:11px;">' + item.price.toFixed(2) + ' TK / পিস</div>' +
                        '</div>' +
                        '<input type="number" min="1" value="' + item.qty + '" data-index="' + index + '" class="form-control form-control-sm steadfast-go-qty" style="width:60px; flex-shrink:0;">' +
                        '<div class="fw-semibold" style="font-size:13px; width:80px; text-align:right; flex-shrink:0;">' + lineTotal.toFixed(2) + ' TK</div>' +
                        '<button type="button" class="btn btn-sm btn-outline-danger steadfast-go-remove" data-index="' + index + '" style="flex-shrink:0;">' +
                            @json($trashIcon) +
                        '</button>' +
                    '</div>';
            });

            cartBox.innerHTML = html;
            subtotalEl.textContent = subtotal.toFixed(2) + ' TK';

            cartBox.querySelectorAll('.steadfast-go-qty').forEach(function (input) {
                input.addEventListener('change', function () {
                    var index = parseInt(input.getAttribute('data-index'), 10);
                    var qty = parseInt(input.value, 10);
                    cart[index].qty = qty > 0 ? qty : 1;
                    renderCart();
                });
            });

            cartBox.querySelectorAll('.steadfast-go-remove').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var index = parseInt(btn.getAttribute('data-index'), 10);
                    cart.splice(index, 1);
                    renderCart();
                });
            });
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            var q = searchInput.value.trim();

            if (q.length < 2) {
                results.style.display = 'none';
                return;
            }

            searchTimer = setTimeout(function () {
                fetch(searchUrl + '?q=' + encodeURIComponent(q))
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        var products = (data && data.data) || [];

                        if (! products.length) {
                            results.innerHTML = '<div class="text-muted" style="padding:9px 12px; font-size:12px;">কোনো পণ্য পাওয়া যায়নি।</div>';
                            results.style.display = 'block';
                            return;
                        }

                        results.innerHTML = products.map(function (p) {
                            var price = parseFloat(p.sale_price || p.price) || 0;
                            var variableBadge = p.is_variable
                                ? '<span style="background:#fff4e5; color:#b26a00; font-size:10px; font-weight:500; padding:1px 6px; border-radius:4px; white-space:nowrap; margin-left:6px;">অপশন আছে</span>'
                                : '';
                            return '' +
                                '<div class="steadfast-go-pick" data-id="' + p.id + '" data-name="' + escapeHtml(p.name) + '" data-price="' + price + '" data-variable="' + (p.is_variable ? 1 : 0) + '" ' +
                                'style="padding:9px 12px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; border-bottom:1px solid #e6e8ec;">' +
                                    '<div>' +
                                        '<div style="font-size:12px; font-weight:500;">' + escapeHtml(p.name) + variableBadge + '</div>' +
                                        '<div style="font-size:11px; color:#888;">SKU: ' + escapeHtml(p.sku) + ' | স্টক: ' + escapeHtml(p.quantity) + '</div>' +
                                    '</div>' +
                                    '<span style="background:#e8f0fe; color:#1a56db; font-size:11px; font-weight:500; padding:2px 7px; border-radius:4px; white-space:nowrap; margin-left:8px;">' + price.toFixed(2) + ' TK</span>' +
                                '</div>';
                        }).join('');
                        results.style.display = 'block';
                    })
                    .catch(function () {
                        results.style.display = 'none';
                    });
            }, 350);
        });

        results.addEventListener('click', function (event) {
            var pick = event.target.closest('.steadfast-go-pick');
            if (! pick) {
                return;
            }

            var id = parseInt(pick.getAttribute('data-id'), 10);
            results.style.display = 'none';
            searchInput.value = '';

            if (pick.getAttribute('data-variable') === '1') {
                pendingPickName = pick.getAttribute('data-name');
                varPicker.open(id, pendingPickName);
                return;
            }

            addToCart({
                id: id,
                name: pick.getAttribute('data-name'),
                price: parseFloat(pick.getAttribute('data-price')) || 0,
            });
        });

        document.addEventListener('click', function (event) {
            if (results && ! results.contains(event.target) && event.target !== searchInput) {
                results.style.display = 'none';
            }
        });

        function showError(message) {
            errorBox.textContent = message;
            errorBox.style.display = 'block';
        }

        // A 422 from GuestOrderRequest carries per-field messages in
        // json.errors (e.g. {"customer_address.name": ["The Name field is
        // required."]}); json.message alone is just Laravel's generic "The
        // given data was invalid." -- without this, staff see a useless
        // message with no indication which field is wrong.
        function errorMessageFrom(json) {
            if (json && json.errors && typeof json.errors === 'object') {
                var messages = [];
                Object.keys(json.errors).forEach(function (field) {
                    (json.errors[field] || []).forEach(function (msg) {
                        messages.push(msg);
                    });
                });
                if (messages.length) {
                    return messages.join(' ');
                }
            }
            return (json && json.message) || 'অর্ডার তৈরি করা যায়নি।';
        }

        submitBtn.addEventListener('click', function () {
            errorBox.style.display = 'none';

            var name = nameInput.value.trim();
            var phone = phoneInput.value.trim();
            var address = addressInput.value.trim();
            var shippingAmount = parseFloat(shippingInput.value) || 0;

            if (! name || ! phone || ! address) {
                showError('নাম, মোবাইল ও ঠিকানা আবশ্যক।');
                return;
            }

            if (! cart.length) {
                showError('অন্তত একটি পণ্য যোগ করুন।');
                return;
            }

            submitBtn.disabled = true;

            fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    customer_address: { name: name, phone: phone, address: address },
                    shipping_amount: shippingAmount,
                    admin_note: adminNoteInput ? adminNoteInput.value : '',
                    courier_note: courierNoteInput ? courierNoteInput.value : '',
                    products: cart.map(function (item) {
                        return { id: item.id, quantity: item.qty };
                    }),
                }),
            })
                .then(function (response) { return response.json().then(function (json) { return { ok: response.ok, json: json }; }); })
                .then(function (result) {
                    if (! result.ok || result.json.error) {
                        showError(errorMessageFrom(result.json));
                        submitBtn.disabled = false;
                        return;
                    }

                    var order = result.json.data;
                    if (order && order.id) {
                        window.location.href = editUrlTemplate.replace('999999999', order.id);
                    }
                })
                .catch(function () {
                    showError('অর্ডার তৈরি করার সময় সমস্যা হয়েছে, আবার চেষ্টা করুন।');
                    submitBtn.disabled = false;
                });
        });

        // Reorder-from-a-guest-order pre-fill: see ReorderAction, which
        // routes here (instead of Botble's own broken-for-guests
        // orders.reorder page) with ?steadfast_guest_reorder=<order_id>.
        var reorderFromId = new URLSearchParams(window.location.search).get('steadfast_guest_reorder');
        if (reorderFromId) {
            openPanel();

            fetch(prefillUrlTemplate.replace('999999999', reorderFromId), {
                headers: { 'Accept': 'application/json' },
            })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (! json || json.error || ! json.data) {
                        showError((json && json.message) || 'পূর্বের অর্ডার থেকে তথ্য আনা যায়নি।');
                        return;
                    }

                    var data = json.data;
                    nameInput.value = data.name || '';
                    phoneInput.value = data.phone || '';
                    addressInput.value = data.address || '';

                    cart = (data.products || []).map(function (p) {
                        return { id: p.id, name: p.name, price: parseFloat(p.price) || 0, qty: parseInt(p.qty, 10) || 1 };
                    });
                    renderCart();
                })
                .catch(function () {
                    showError('পূর্বের অর্ডার থেকে তথ্য আনার সময় সমস্যা হয়েছে।');
                });
        }
    }

    // This view is injected via core_layout_before_content (renders above
    // the page's own main content block), so this script always executes
    // before its own markup exists in the DOM -- always wait for
    // DOMContentLoaded, never
    // call init() immediately.
    document.addEventListener('DOMContentLoaded', steadfastInitGuestOrder);
})();
</script>
