{{--
  Admin-only phone search for the order-create page. Staff type a phone
  number, we look it up against past order addresses (guest or registered
  customer, doesn't matter) and show the most recent non-cancelled order's
  name/phone/address/note so staff can copy them instead of retyping.

  Deliberately NOT wired into the Vue <create-order> component's reactive
  state -- that component only ships as compiled JS (Laravel Mix / Vue SFC)
  and this project has no node_modules/build ever run locally. This stays a
  small, self-contained read-only panel: staff copy the fields across
  themselves, then proceed through "Create new customer" (or the existing
  customer search, if the phone already belongs to an account) exactly as
  they do today.
--}}
<div class="card mb-3" id="steadfast-order-phone-lookup">
    <div class="card-header">
        <h4 class="card-title">পূর্বের তথ্য দিয়ে পূরণ করুন (Fill from a previous order)</h4>
    </div>
    <div class="card-body">
        <div class="row align-items-end g-2">
            <div class="col-md-4">
                <label class="form-label">মোবাইল নম্বর দিয়ে খুঁজুন</label>
                <input type="text" class="form-control" id="steadfast-phone-lookup-input" placeholder="01XXXXXXXXX">
            </div>
            <div class="col-md-auto">
                <button type="button" class="btn btn-primary" id="steadfast-phone-lookup-btn">খুঁজুন</button>
            </div>
        </div>

        <div id="steadfast-phone-lookup-result" class="mt-3" style="display:none;"></div>
    </div>
</div>

<script>
(function () {
    'use strict';

    function steadfastInitPhoneLookup() {
        var input = document.getElementById('steadfast-phone-lookup-input');
        var button = document.getElementById('steadfast-phone-lookup-btn');
        var resultBox = document.getElementById('steadfast-phone-lookup-result');

        if (!input || !button || !resultBox) {
            return;
        }

        var csrfToken = document.querySelector('meta[name="csrf-token"]');
        csrfToken = csrfToken ? csrfToken.getAttribute('content') : '';

        function escapeHtml(value) {
            var div = document.createElement('div');
            div.textContent = value || '';
            return div.innerHTML;
        }

        function copyField(label, value) {
            if (!value) {
                return '';
            }
            return '' +
                '<div class="mb-2">' +
                    '<strong>' + escapeHtml(label) + ':</strong> ' +
                    '<span>' + escapeHtml(value) + '</span> ' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary steadfast-copy-btn" data-copy-value="' + escapeHtml(value) + '">কপি করুন</button>' +
                '</div>';
        }

        function renderResult(json) {
            resultBox.style.display = 'block';

            if (!json.data || !json.data.found || !json.data.result) {
                resultBox.innerHTML = '<div class="alert alert-secondary mb-0">এই নম্বরে আগের কোনো অর্ডার পাওয়া যায়নি। নতুন কাস্টমার হিসেবে সরাসরি তথ্য দিন।</div>';
                return;
            }

            var result = json.data.result;

            if (result.is_registered_customer) {
                resultBox.innerHTML =
                    '<div class="alert alert-info mb-0">' +
                        'এই নম্বরটি একজন নিবন্ধিত কাস্টমারের (<strong>' + escapeHtml(result.customer_name || '') + '</strong>)। ' +
                        'উপরের "Search or create new customer" বক্সে তার নাম লিখে সিলেক্ট করুন -- নতুন কাস্টমার তৈরি করবেন না, এতে ডুপ্লিকেট অ্যাকাউন্ট তৈরি হবে।' +
                    '</div>';
                return;
            }

            var html = '<div class="alert alert-success">' +
                'সর্বশেষ অর্ডার (' + escapeHtml(result.order_code || '') + ') থেকে তথ্য পাওয়া গেছে। নিচের তথ্য কপি করে "Create new customer" ফর্মে বসান:' +
                '</div>';

            html += copyField('নাম', result.name);
            html += copyField('মোবাইল', result.phone);
            html += copyField('ঠিকানা', result.address);
            html += copyField('নোট', result.note);

            resultBox.innerHTML = html;

            resultBox.querySelectorAll('.steadfast-copy-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var value = btn.getAttribute('data-copy-value') || '';
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(value).then(function () {
                            var original = btn.textContent;
                            btn.textContent = 'কপি হয়েছে!';
                            setTimeout(function () { btn.textContent = original; }, 1500);
                        });
                    }
                });
            });
        }

        function search() {
            var phone = (input.value || '').trim();
            if (!phone) {
                return;
            }

            button.disabled = true;

            fetch('{{ route('steadfast.orders.phone-lookup') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ phone: phone }),
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    renderResult(json);
                })
                .catch(function () {
                    resultBox.style.display = 'block';
                    resultBox.innerHTML = '<div class="alert alert-danger mb-0">খোঁজার সময় সমস্যা হয়েছে, আবার চেষ্টা করুন।</div>';
                })
                .finally(function () {
                    button.disabled = false;
                });
        }

        button.addEventListener('click', search);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                search();
            }
        });
    }

    // This view is injected via core_layout_before_content, which renders
    // ABOVE @yield('content') in the admin master layout -- so this script
    // always executes before its own markup exists in the DOM, even on a
    // "document already parsed" reading of document.readyState. Always wait
    // for DOMContentLoaded; never call init() immediately.
    document.addEventListener('DOMContentLoaded', steadfastInitPhoneLookup);
})();
</script>
