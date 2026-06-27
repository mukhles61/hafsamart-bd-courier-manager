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
@endphp

<div class="card"
     data-order-id="{{ $order->id }}"
     data-adjust-url="{{ route('steadfast.orders.adjust-discount', $order->id) }}"
     data-is-sent="{{ $isSent ? 1 : 0 }}"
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
            <div class="alert alert-warning mb-3" role="alert">
                <i class="fa fa-exclamation-triangle me-1"></i>
                এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে। ডিসকাউন্ট পরিবর্তন করা যাবে না।
            </div>
        @endif

        <div class="p-2 mb-3 rounded" style="background: rgba(0,0,0,0.04)">
            <div class="d-flex justify-content-between small mb-1">
                <span>সাব-টোটাল</span>
                <span>৳ {{ number_format($subTotalAmount, 2) }}</span>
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
                   class="form-control form-control-sm mb-3"
                   min="0"
                   step="0.01"
                   placeholder="0"
                   value="{{ old('discount', $discountAmount > 0 ? number_format($discountAmount, 2, '.', '') : '') }}"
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
    var subTotal = parseFloat(panel.dataset.subTotal) || 0;
    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content
        || ($('meta[name="csrf-token"]').attr('content') || '');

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

        var maxDiscount = round2(subTotal + shipping);
        if (discount > maxDiscount) {
            discount = maxDiscount;
        }
        if (discount < 0) {
            discount = 0;
        }

        return { shipping: shipping, discount: discount };
    }

    // Live summary preview as the operator types in either field.
    function updatePreview() {
        var values = resolveValues();
        var total = round2(subTotal + values.shipping - values.discount);
        if (total < 0) {
            total = 0;
        }

        $panel.find('#bdcm-current-shipping').text('৳ ' + values.shipping.toFixed(2));
        $panel.find('#bdcm-current-discount').text('− ৳ ' + values.discount.toFixed(2));
        $panel.find('#bdcm-current-total').text('৳ ' + total.toFixed(2));
    }

    $panel.on('input', '#bdcm-discount-input, #bdcm-shipping-input', updatePreview);

    $panel.on('submit', '#bdcm-discount-form', function (e) {
        e.preventDefault();

        if (isSent) {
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
                shipping_amount: values.shipping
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
