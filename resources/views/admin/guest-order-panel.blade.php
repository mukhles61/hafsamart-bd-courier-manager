{{--
  Simple guest order creation: name/phone/address/note + a lightweight
  product picker (reuses steadfast's own product-search endpoint, already
  built for the order-edit product-manager panel). Submits to
  steadfast.orders.guest-store, which creates the order with no Customer
  account at all (user_id=0) -- see GuestOrderController/GuestOrderRequest
  for why the normal orders.store endpoint can't be used for this.

  Deliberately NOT wired into the Vue <create-order> component -- its own
  submit button is hard-disabled until a customer is selected or created
  (verified in the compiled component), so a guest path has to be a fully
  separate form, not an interception of the Vue app's own flow.
--}}
<div class="card mb-3" id="steadfast-guest-order">
    <div class="card-header d-flex align-items-center justify-content-between" style="cursor:pointer;" id="steadfast-guest-order-toggle">
        <h4 class="card-title mb-0">গেস্ট অর্ডার তৈরি করুন (কাস্টমার অ্যাকাউন্ট ছাড়া)</h4>
        <x-core::icon name="ti ti-chevron-down" class="steadfast-go-chevron text-muted" style="font-size:16px; transition:transform 0.2s;" />
    </div>
    <div class="card-body" id="steadfast-guest-order-body" style="display:none;">
        <p class="text-muted" style="font-size:12px;">
            শুধু নাম, মোবাইল, ঠিকানা ও নোট দিয়ে দ্রুত একটি অর্ডার তৈরি করুন — কোনো কাস্টমার অ্যাকাউন্ট তৈরি হবে না।
        </p>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label required">নাম</label>
                <input type="text" class="form-control" id="steadfast-go-name">
            </div>
            <div class="col-md-6">
                <label class="form-label required">মোবাইল নম্বর</label>
                <input type="text" class="form-control" id="steadfast-go-phone" placeholder="01XXXXXXXXX">
            </div>
            <div class="col-md-12">
                <label class="form-label required">ঠিকানা</label>
                <input type="text" class="form-control" id="steadfast-go-address">
            </div>
            <div class="col-md-12">
                <label class="form-label">নোট (ঐচ্ছিক)</label>
                <textarea class="form-control" id="steadfast-go-note" rows="2"></textarea>
            </div>
        </div>

        <div class="fw-semibold mb-2" style="font-size:13px;">পণ্য যোগ করুন</div>
        <div class="position-relative mb-2">
            <input type="text" class="form-control form-control-sm" id="steadfast-go-search" placeholder="পণ্যের নাম বা SKU লিখুন...">
            <div id="steadfast-go-results" style="display:none; position:absolute; z-index:20; left:0; right:0; background:#fff; border:1px solid #e6e8ec; border-radius:8px; max-height:220px; overflow-y:auto; box-shadow:0 4px 12px rgba(0,0,0,.08);"></div>
        </div>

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

        toggle.addEventListener('click', function () {
            var open = body.style.display !== 'none';
            body.style.display = open ? 'none' : 'block';
            chevron.style.transform = open ? '' : 'rotate(180deg)';
        });

        var csrfToken = document.querySelector('meta[name="csrf-token"]');
        csrfToken = csrfToken ? csrfToken.getAttribute('content') : '';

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

        var cart = [];
        var searchTimer = null;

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
                            '<div class="text-muted" style="font-size:11px;">' + item.price.toFixed(2) + ' TK / পিস</div>' +
                        '</div>' +
                        '<input type="number" min="1" value="' + item.qty + '" data-index="' + index + '" class="form-control form-control-sm steadfast-go-qty" style="width:60px; flex-shrink:0;">' +
                        '<div class="fw-semibold" style="font-size:13px; width:80px; text-align:right; flex-shrink:0;">' + lineTotal.toFixed(2) + ' TK</div>' +
                        '<button type="button" class="btn btn-sm btn-outline-danger steadfast-go-remove" data-index="' + index + '" style="flex-shrink:0;">' +
                            '<x-core::icon name="ti ti-trash" style="font-size:13px;" />' +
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
                            return '' +
                                '<div class="steadfast-go-pick" data-id="' + p.id + '" data-name="' + escapeHtml(p.name) + '" data-price="' + price + '" ' +
                                'style="padding:9px 12px; display:flex; justify-content:space-between; align-items:center; cursor:pointer; border-bottom:1px solid #e6e8ec;">' +
                                    '<div>' +
                                        '<div style="font-size:12px; font-weight:500;">' + escapeHtml(p.name) + '</div>' +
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
            var existing = cart.find(function (item) { return item.id === id; });

            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({
                    id: id,
                    name: pick.getAttribute('data-name'),
                    price: parseFloat(pick.getAttribute('data-price')) || 0,
                    qty: 1,
                });
            }

            renderCart();
            results.style.display = 'none';
            searchInput.value = '';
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

            var name = document.getElementById('steadfast-go-name').value.trim();
            var phone = document.getElementById('steadfast-go-phone').value.trim();
            var address = document.getElementById('steadfast-go-address').value.trim();
            var note = document.getElementById('steadfast-go-note').value.trim();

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
                    note: note,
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
    }

    // This view is injected via core_layout_before_content (renders ABOVE
    // @yield('content')), so this script always executes before its own
    // markup exists in the DOM -- always wait for DOMContentLoaded, never
    // call init() immediately (see order-phone-lookup.blade.php for the
    // same fix, with the fuller explanation of why).
    document.addEventListener('DOMContentLoaded', steadfastInitGuestOrder);
})();
</script>
