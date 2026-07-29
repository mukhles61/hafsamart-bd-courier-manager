<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Discount;
use Illuminate\Support\Arr;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;

class BuyerCouponCheckoutValidator
{
    public function __construct(
        protected BuyerCouponSettings $settings,
        protected BuyerCouponPhoneNormalizer $phoneNormalizer,
        protected CouponLogService $logs
    ) {
    }

    public function validate(Discount $coupon, array $sessionData = []): array
    {
        if (! $this->settings->isCouponRestricted($coupon->id)) {
            return ['error' => false];
        }

        $phone = $this->phoneNormalizer->normalize($this->checkoutPhone($sessionData));

        if (! $phone) {
            $this->logs->log('failed_validation', [
                'coupon_code' => $coupon->code,
                'message' => 'Coupon validation failed because checkout phone is missing or invalid.',
                'context' => 'checkout',
            ]);

            return ['error' => true, 'message' => 'কুপন ব্যবহার করতে সঠিক মোবাইল নম্বর দিন।'];
        }

        $activeAssignment = BuyerCouponAssignment::query()
            ->where('normalized_customer_phone', $phone)
            ->where('coupon_code', $coupon->code)
            ->where('status', 'active')
            ->whereColumn('assignment_used_count', '<', 'assignment_usage_limit')
            ->where(function ($query): void {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', now());
            })
            ->where(function ($query): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', now());
            })
            ->oldest('valid_until')
            ->first();

        if ($activeAssignment) {
            return ['error' => false];
        }

        $assignment = BuyerCouponAssignment::query()
            ->where('normalized_customer_phone', $phone)
            ->where('coupon_code', $coupon->code)
            ->whereIn('status', ['active', 'used', 'expired'])
            ->latest('id')
            ->first();

        if (! $assignment) {
            return $this->fail($coupon, $phone, 'এই কুপনটি আপনার মোবাইল নম্বরের জন্য প্রযোজ্য নয়।');
        }

        if ($assignment->status === 'expired' || ($assignment->valid_until && $assignment->valid_until->isPast())) {
            if ($assignment->status !== 'expired') {
                $assignment->forceFill(['status' => 'expired'])->save();
            }

            return $this->fail($coupon, $phone, 'এই কুপনটির মেয়াদ শেষ হয়ে গেছে।');
        }

        if ($assignment->status === 'used' || $assignment->assignment_used_count >= $assignment->assignment_usage_limit) {
            return $this->fail($coupon, $phone, 'এই কুপনটি ইতিমধ্যে ব্যবহার করা হয়েছে।');
        }

        return $this->fail($coupon, $phone, 'এই কুপনটি আপনার মোবাইল নম্বরের জন্য প্রযোজ্য নয়।');
    }

    protected function checkoutPhone(array $sessionData): ?string
    {
        $request = request();

        // customer_address.phone is what admin order creation actually
        // submits (both the native Vue "Create Order" form and steadfast's
        // guest-order panel) -- phone/address.phone are the storefront
        // checkout's field names. Without this, this validator always fails
        // phone-restricted coupons applied from admin, even with a valid,
        // eligible phone, because it never looks at the field admin
        // actually sends.
        return Arr::get($sessionData, 'phone')
            ?: Arr::get($sessionData, 'address.phone')
            ?: $request->input('phone')
            ?: $request->input('address.phone')
            ?: $request->input('customer_address.phone')
            ?: Arr::get(OrderHelper::getOrderSessionData(OrderHelper::getOrderSessionToken()), 'phone')
            ?: Arr::get(OrderHelper::getOrderSessionData(OrderHelper::getOrderSessionToken()), 'address.phone');
    }

    protected function fail(Discount $coupon, string $phone, string $message): array
    {
        $this->logs->log('failed_validation', [
            'coupon_code' => $coupon->code,
            'normalized_customer_phone' => $phone,
            'message' => $message,
            'context' => 'checkout',
        ]);

        return ['error' => true, 'message' => $message];
    }
}
