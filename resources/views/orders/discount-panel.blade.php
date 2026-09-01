@php
    /**
     * Order discount panel rendered into the ecommerce order detail sidebar
     * via the `ecommerce_order_detail_sidebar_bottom` filter.
     *
     * Uses a raw DB lookup on `steadfasts` (no model dependency) so the panel
     * keeps rendering even if the courier parcel record is absent.
     *
     * @var \Botble\Ecommerce\Models\Order $order
     */
    $steadfast = \Illuminate\Support\Facades\DB::table('steadfasts')->where('order_id', $order->id)->first();
    $isSent = $steadfast ? (bool) $steadfast->steadfast_is_sent : false;

    $subTotalAmount = (float) $order->sub_total;
    $discountAmount = (float) $order->discount_amount;
    $shippingAmount = (float) $order->shipping_amount;
    $totalAmount = (float) $order->amount;

    // Who last touched the discount, if ever -- OrderHistory already records
    // this on every adjust() call (user_id), nothing new to store here.
    $lastDiscountHistory = \Botble\Ecommerce\Models\OrderHistory::query()
        ->where('order_id', $order->id)
        ->where('action', 'discount_adjusted')
        ->with('user')
        ->latest('id')
        ->first();
    $discountAdjustedBy = $lastDiscountHistory ? (optional($lastDiscountHistory->user)->name ?: 'System') : null;
    $discountAdjustedAt = $lastDiscountHistory?->created_at?->format('d M Y, h:i A');
@endphp

<div class="card"
     data-order-id="{{ $order->id }}"
     data-adjust-url="{{ route('steadfast.orders.adjust-discount', $order->id) }}"
     data-is-sent="{{ $isSent ? 1 : 0 }}"
     data-can-override="{{ $canOverride ? 1 : 0 }}"
     data-sub-total="{{ $subTotalAmount }}"
     data-shipping="{{ $shippingAmount }}"
     data-discount="{{ $discountAmount }}">
    <div class="card-header">
        <h4 class="card-title mb-0">
            <i class="fa fa-tags me-1"></i> ডিসকাউন্ট ম্যানেজ করুন
        </h4>
    </div>
    <div class="card-body">
        @if ($isSent)
            {{-- Stacked layout, kept structurally identical to the BDCM Orders
                 Manage modal (dataTable/index.blade.php #bdcmDiscountLockNotice):
                 warning message on its own full-width line, then the "Unlock
                 editing" button on its own full-width row directly below, in
                 matching warning-role styling so it reads as part of the alert.
                 The single `.w-100` wrapper forces one full-width flex child, so
                 the admin theme's `.alert{display:flex}` can't squeeze the
                 message and button into cramped side-by-side columns; inside it
                 everything is normal block flow. --}}
            <div class="alert alert-warning py-2 px-3 mb-3" role="alert">
                <div class="w-100">
                    <div>
                        <i class="fa fa-exclamation-triangle me-1"></i>
                        এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে। ডিসকাউন্ট পরিবর্তন করা যাবে না।
                    </div>
                    @if ($canOverride)
                        <div class="small text-muted mt-1">নিচের বাটনে ক্লিক করলে সম্পাদনা চালু হবে -- প্রতিটি পরিবর্তন অডিট লগে রেকর্ড হবে।</div>
                        <button type="button" id="bdcm-discount-unlock-btn" class="btn btn-warning btn-sm w-100 mt-2">
                            <i class="fa fa-unlock me-1"></i>Unlock editing
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="small text-muted mb-2" id="bdcm-last-adjusted" @if (! $discountAdjustedBy) style="display:none;" @endif>
            সর্বশেষ আপডেট করেছেন: {{ $discountAdjustedBy }}{{ $discountAdjustedAt ? ' — ' . $discountAdjustedAt : '' }}
        </div>

        <div class="p-2 mb-3 rounded" style="background: rgba(0,0,0,0.04)">
            <div class="d-flex justify-content-between small mb-1">
                <span>সাব-টোটাল</span>
                <span id="bdcm-current-subtotal">৳ {{ number_format($subTotalAmount, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>শিপিং</span>
                <span id="bdcm-current-shipping">৳ {{ number_format($shippingAmount, 2) }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span>ডিসকাউন্ট</span>
                <span id="bdcm-current-discount" style="color: #dc3545">− ৳ {{ number_format($discountAmount, 2) }}</span>
            </div>
            <div class="border-top my-1"></div>
            <div class="d-flex justify-content-between small fw-semibold">
                <span>মোট</span>
                <span id="bdcm-current-total">৳ {{ number_format($totalAmount, 2) }}</span>
            </div>
        </div>

        <form id="bdcm-discount-form" autocomplete="off">
            <label class="form-label small mb-1" for="bdcm-discount-input">ডিসকাউন্ট (TK)</label>
            <input type="number"
                   id="bdcm-discount-input"
                   class="form-control form-control-sm mb-2"
                   min="0"
                   step="0.01"
                   placeholder="0"
                   value="{{ old('discount', $discountAmount > 0 ? number_format($discountAmount, 2, '.', '') : '') }}"
                   @disabled($isSent)>

            {{-- Reverse-calc: admin enters the total they actually want to
                 charge instead of the discount directly (e.g. subtotal 1800,
                 wants to charge 1450 -- discount becomes 350). Recomputes and
                 writes into #bdcm-discount-input on input, which is still the
                 single value actually submitted -- nothing new on the
                 backend, same as typing the discount amount directly. --}}
            <label class="form-label small mb-1" for="bdcm-desired-total-input">অথবা, মোট কত টাকা নিতে চান (TK)</label>
            <input type="number"
                   id="bdcm-desired-total-input"
                   class="form-control form-control-sm mb-3"
                   min="0"
                   step="0.01"
                   placeholder="0"
                   value="{{ old('desired_total', number_format($totalAmount, 2, '.', '')) }}"
                   @disabled($isSent)>

            <label class="form-label small mb-1" for="bdcm-shipping-input">শিপিং চার্জ (TK)</label>
            <input type="number"
                   id="bdcm-shipping-input"
                   class="form-control form-control-sm mb-3"
                   min="0"
                   step="0.01"
                   placeholder="0"
                   value="{{ old('shipping', number_format($shippingAmount, 2, '.', '')) }}"
                   @disabled($isSent)>

            <button type="submit" class="btn btn-primary w-100 btn-sm" @disabled($isSent)>
                আপডেট করুন
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    var panel = document.querySelector('.card[data-adjust-url]');
    if (! panel) {
        return;
    }

    var $panel = $(panel);
    var url = panel.dataset.adjustUrl;
    var isSent = panel.dataset.isSent === '1';
    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content
        || ($('meta[name="csrf-token"]').attr('content') || '');

    // Read the order sub-total fresh from the data attribute on every use instead
    // of caching it: the product-manager panel at the top of the same page
    // rewrites data-sub-total (and fires 'bdcm:order-totals-changed') whenever a
    // line item is added or removed, so a cached copy would go stale mid-session
    // and corrupt both the live preview and the reverse-calc.
    function currentSubTotal() {
        return parseFloat(panel.dataset.subTotal) || 0;
    }

    // Thousands-grouped money, matching the server's number_format() so the
    // figures this panel writes are identical to a fresh page load.
    function fmtMoney(value) {
        return (Number(value) || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Courier-lock override state -- same UX-only gate as
    // product-manager.blade.php's overrideConfirmed: the real gate is
    // server-side (permission + override_lock=1) in
    // OrderDiscountController::adjust().
    var overrideConfirmed = false;

    var unlockBtn = document.getElementById('bdcm-discount-unlock-btn');
    if (unlockBtn) unlockBtn.addEventListener('click', function () {
        if (!confirm('This order was already sent to courier. Editing products now may cause a mismatch with what the courier has. Continue?')) return;
        overrideConfirmed = true;
        unlockBtn.disabled = true;
        unlockBtn.textContent = 'Editing unlocked';
        $panel.find('#bdcm-discount-input, #bdcm-desired-total-input, #bdcm-shipping-input, #bdcm-discount-form button[type="submit"]').prop('disabled', false);
    });

    function num(value) {
        var n = parseFloat(value);
        return isNaN(n) ? 0 : n;
    }

    function round2(value) {
        return Math.round((num(value) + Number.EPSILON) * 100) / 100;
    }

    // Always returns both discount + shipping so a single field can change in isolation.
    function resolveValues() {
        var shipping = round2($panel.find('#bdcm-shipping-input').val());
        var discount = round2($panel.find('#bdcm-discount-input').val());

        var maxDiscount = round2(currentSubTotal() + shipping);
        if (discount > maxDiscount) {
            discount = maxDiscount;
        }
        if (discount < 0) {
            discount = 0;
        }

        return { shipping: shipping, discount: discount };
    }

    // Live summary preview as the operator types in either field. Also keeps
    // the "desired total" field in sync so it always reflects what discount
    // + shipping currently produce -- it's a derived display, not a second
    // source of truth stored anywhere.
    function updatePreview() {
        var values = resolveValues();
        var total = round2(currentSubTotal() + values.shipping - values.discount);
        if (total < 0) {
            total = 0;
        }

        $panel.find('#bdcm-current-shipping').text('৳ ' + values.shipping.toFixed(2));
        $panel.find('#bdcm-current-discount').text('− ৳ ' + values.discount.toFixed(2));
        $panel.find('#bdcm-current-total').text('৳ ' + total.toFixed(2));
        // Don't stomp the desired-total field while the admin is actively typing
        // into it -- this function also runs from that field's own input handler,
        // and rewriting its value mid-keystroke corrupts whatever's being typed.
        if (document.activeElement !== document.getElementById('bdcm-desired-total-input')) {
            $panel.find('#bdcm-desired-total-input').val(total.toFixed(2));
        }
    }

    $panel.on('input', '#bdcm-discount-input, #bdcm-shipping-input', updatePreview);

    // The product-manager panel at the top of the same page broadcasts this
    // after every successful add/remove of a line item. Refresh the backing
    // sub-total attribute (which currentSubTotal() and the reverse-calc read)
    // and this panel's own sub-total / total display, straight from the
    // server-confirmed figures -- deliberately NOT via updatePreview(), which
    // would fold in whatever unsaved discount/shipping the operator has
    // half-typed and print a total that would not match a fresh page load.
    document.addEventListener('bdcm:order-totals-changed', function (e) {
        var detail = e.detail || {};
        var newSubTotal = parseFloat(detail.sub_total);
        var newAmount = parseFloat(detail.amount);

        if (isNaN(newSubTotal)) {
            return;
        }

        panel.dataset.subTotal = newSubTotal.toFixed(2);
        $panel.find('#bdcm-current-subtotal').text('৳ ' + fmtMoney(newSubTotal));

        if (! isNaN(newAmount)) {
            $panel.find('#bdcm-current-total').text('৳ ' + fmtMoney(newAmount));

            // Keep the derived "desired total" helper in step with the new order
            // total, exactly as a fresh page load would render it -- unless the
            // operator is mid-keystroke in that field.
            if (document.activeElement !== document.getElementById('bdcm-desired-total-input')) {
                $panel.find('#bdcm-desired-total-input').val(newAmount.toFixed(2));
            }
        }
    });

    // Reverse direction: typing a desired total back-calculates the discount
    // (discount = subTotal + shipping - desiredTotal), writes it into the
    // real discount input, then runs the normal preview/clamp logic -- so
    // both fields always end up consistent and only discount is submitted.
    $panel.on('input', '#bdcm-desired-total-input', function () {
        var shipping = round2($panel.find('#bdcm-shipping-input').val());
        var desiredTotal = round2($panel.find('#bdcm-desired-total-input').val());
        var discount = round2(currentSubTotal() + shipping - desiredTotal);

        if (discount < 0) {
            discount = 0;
        }

        $panel.find('#bdcm-discount-input').val(discount > 0 ? discount.toFixed(2) : '');
        updatePreview();
    });

    $panel.on('submit', '#bdcm-discount-form', function (e) {
        e.preventDefault();

        if (isSent && !overrideConfirmed) {
            Botble.showError('এই অর্ডার ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে।');
            return;
        }

        var values = resolveValues();

        $.ajax({
            method: 'POST',
            url: url,
            data: {
                _token: csrfToken,
                action_type: 'combined',
                discount_amount: values.discount,
                shipping_amount: values.shipping,
                override_lock: overrideConfirmed ? 1 : 0
            },
            success: function (res) {
                if (res && res.success && res.data) {
                    Botble.showSuccess(res.message);

                    // Re-sync inputs + summary with the server-confirmed values.
                    $panel.find('#bdcm-discount-input').val(parseFloat(res.data.discount_amount).toFixed(2));
                    $panel.find('#bdcm-shipping-input').val(parseFloat(res.data.shipping_amount).toFixed(2));
                    $panel.find('#bdcm-current-shipping').text('৳ ' + parseFloat(res.data.shipping_amount).toFixed(2));
                    $panel.find('#bdcm-current-discount').text('− ৳ ' + parseFloat(res.data.discount_amount).toFixed(2));
                    $panel.find('#bdcm-current-total').text('৳ ' + parseFloat(res.data.amount).toFixed(2));
                    $panel.find('#bdcm-desired-total-input').val(parseFloat(res.data.amount).toFixed(2));

                    if (res.data.adjusted_by) {
                        var line = 'সর্বশেষ আপডেট করেছেন: ' + res.data.adjusted_by + (res.data.adjusted_at ? ' — ' + res.data.adjusted_at : '');
                        $panel.find('#bdcm-last-adjusted').text(line).show();
                    }
                } else {
                    Botble.showError(res && res.message ? res.message : 'কিছু একটা সমস্যা হয়েছে।');
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'কিছু একটা সমস্যা হয়েছে।';
                Botble.showError(msg);
            }
        });
    });
})();
</script>
