<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Models\Discount;
use Botble\Ecommerce\Services\HandleApplyCouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
        if (! $this->settings->bool('auto_apply_buyer_discount_by_phone', true) || session()->has('applied_coupon_code')) {
            return null;
        }

        $phone = $this->phoneNormalizer->normalize(
            $request->input('phone')
                ?: $request->input('address.phone')
                ?: Arr::get($sessionData, 'phone')
                ?: Arr::get($sessionData, 'address.phone')
        );

        if (! $phone) {
            return null;
        }

        $allowedCouponIds = $this->settings->allowedCouponIds();

        if (! $allowedCouponIds) {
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
            return null;
        }

        $sessionData['phone'] = $phone;
        Arr::set($sessionData, 'address.phone', $phone);

        foreach ($assignments as $assignment) {
            $result = app(HandleApplyCouponService::class)->execute(
                $assignment->coupon_code,
                $sessionData,
                $cartData
            );

            if (! Arr::get($result, 'error')) {
                session()->put('auto_apply_coupon_code', $assignment->coupon_code);
                session()->put('bdcm_buyer_coupon_auto_applied', true);
                session()->put('bdcm_buyer_coupon_message', 'আপনার মোবাইল নাম্বারে একটি বিশেষ ছাড় পাওয়া গেছে এবং অর্ডারে যোগ হয়েছে।');

                return $result;
            }
        }

        session()->put('bdcm_buyer_coupon_message', 'এই অফারটি ব্যবহার করতে শর্ত পূরণ হয়নি।');

        return null;
    }
}
