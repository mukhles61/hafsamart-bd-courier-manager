<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Models\Discount;
use Botble\Ecommerce\Services\HandleApplyCouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;

class BuyerCouponAutoApplyService
{
    public function __construct(
        protected BuyerCouponSettings $settings,
        protected BuyerCouponPhoneNormalizer $phoneNormalizer,
        protected BotbleCouponService $coupons
    ) {
    }

    public function apply(Request $request, array $sessionData, array $cartData = []): ?array
    {
        $this->log('service called');

        if (! $this->settings->bool('auto_apply_buyer_discount_by_phone', true)) {
            $this->log('skip', ['reason' => 'setting_disabled']);

            return null;
        }

        if (session()->has('applied_coupon_code')) {
            $this->log('skip', ['reason' => 'coupon_already_applied']);

            return null;
        }

        $rawPhone = $request->input('phone')
            ?: $request->input('address.phone')
            ?: $request->input('address.phone_display')
            ?: $request->input('billing_address.phone')
            ?: $request->input('billing_address.phone_display')
            ?: Arr::get($sessionData, 'phone')
            ?: Arr::get($sessionData, 'address.phone')
            ?: Arr::get($sessionData, 'address.phone_display')
            ?: Arr::get($sessionData, 'billing_address.phone')
            ?: Arr::get($sessionData, 'billing_address.phone_display');

        $phone = $this->phoneNormalizer->normalize($rawPhone);

        $this->log('phone resolved', [
            'raw_phone' => $rawPhone,
            'normalized_phone' => $phone,
        ]);

        if (! $phone) {
            $this->log('skip', ['reason' => 'missing_phone']);

            return null;
        }

        $allowedCouponIds = $this->settings->allowedCouponIds();

        if (! $allowedCouponIds) {
            $this->log('skip', ['reason' => 'no_allowed_coupons']);

            return null;
        }

        $assignments = BuyerCouponAssignment::query()
            ->where('normalized_customer_phone', $phone)
            ->where('status', 'active')
            ->whereIn('botble_coupon_id', $allowedCouponIds)
            ->whereColumn('assignment_used_count', '<', 'assignment_usage_limit')
            ->where(function ($query): void {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->get()
            ->sort(function (BuyerCouponAssignment $first, BuyerCouponAssignment $second): int {
                $firstCoupon = $this->coupons->find($first->botble_coupon_id);
                $secondCoupon = $this->coupons->find($second->botble_coupon_id);
                $valueCompare = ((float) ($secondCoupon instanceof Discount ? $secondCoupon->value : 0)) <=> ((float) ($firstCoupon instanceof Discount ? $firstCoupon->value : 0));

                return $valueCompare ?: ((optional($second->valid_until)->timestamp ?: 0) <=> (optional($first->valid_until)->timestamp ?: 0));
            });

        if ($assignments->isEmpty()) {
            $this->log('skip', [
                'reason' => 'assignment_not_found',
                'normalized_phone' => $phone,
            ]);

            // No active coupon for this phone — stay silent.
            session()->forget('bdcm_buyer_coupon_message');

            return null;
        }

        $this->log('assignment found', [
            'normalized_phone' => $phone,
            'assignment_count' => $assignments->count(),
        ]);

        $sessionData['phone'] = $phone;
        Arr::set($sessionData, 'address.phone', $phone);

        foreach ($assignments as $assignment) {
            $result = app(HandleApplyCouponService::class)->execute(
                $assignment->coupon_code,
                $sessionData,
                $cartData
            );

            if (! Arr::get($result, 'error')) {
                $this->log('apply result', [
                    'assignment_id' => $assignment->id,
                    'applied' => true,
                ]);

                session()->put('auto_apply_coupon_code', $assignment->coupon_code);
                session()->put('bdcm_buyer_coupon_auto_applied', true);
                session()->flash('bdcm_buyer_coupon_message', 'আপনার মোবাইল নাম্বারে একটি বিশেষ ছাড় পাওয়া গেছে এবং অর্ডারে যোগ হয়েছে।');

                return $result;
            }

            $this->log('apply result', [
                'assignment_id' => $assignment->id,
                'applied' => false,
                'message' => Arr::get($result, 'message'),
            ]);
        }

        // Every active coupon failed its conditions (min order, etc.) — the buyer
        // doesn't need to know, so show nothing.
        session()->forget('bdcm_buyer_coupon_message');

        return null;
    }

    protected function log(string $message, array $context = []): void
    {
        Log::info('[buyer_coupon_auto] ' . $message, $context);
    }
}
