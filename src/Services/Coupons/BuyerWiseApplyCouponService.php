<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Services\HandleApplyCouponService;
use Botble\Ecommerce\Models\Discount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class BuyerWiseApplyCouponService extends HandleApplyCouponService
{
    public function getCouponData(string $couponCode, array $sessionData = []): Discount|Model|null
    {
        $discount = parent::getCouponData($couponCode, $sessionData);

        if (! $discount) {
            return null;
        }

        $buyerCheck = app(BuyerCouponCheckoutValidator::class)->validate($discount, $sessionData);

        return Arr::get($buyerCheck, 'error') ? null : $discount;
    }

    public function execute(string $coupon, array $sessionData = [], array $cartData = [], ?string $prefix = ''): array
    {
        session()->forget(['bdcm_buyer_coupon_auto_applied', 'bdcm_buyer_coupon_message']);

        $discount = parent::getCouponData(trim($coupon), $sessionData);

        if ($discount) {
            $buyerCheck = app(BuyerCouponCheckoutValidator::class)->validate($discount, $sessionData);

            if (Arr::get($buyerCheck, 'error')) {
                return [
                    'error' => true,
                    'error_code' => 'BUYER_COUPON_NOT_ALLOWED',
                    'message' => $buyerCheck['message'],
                ];
            }
        }

        return parent::execute($coupon, $sessionData, $cartData, $prefix);
    }

    public function applyCouponWhenCreatingOrderFromAdmin(Request $request, array $cartData = []): array
    {
        $couponCode = trim($request->input('coupon_code'));
        $discount = parent::getCouponData($couponCode, [
            'phone' => $request->input('phone') ?: $request->input('address.phone'),
            'shipping_amount' => $request->input('shipping_amount'),
            'raw_total' => Arr::get($cartData, 'rawTotal', $request->input('sub_amount')),
        ]);

        if ($discount) {
            $buyerCheck = app(BuyerCouponCheckoutValidator::class)->validate($discount, [
                'phone' => $request->input('phone') ?: $request->input('address.phone'),
            ]);

            if (Arr::get($buyerCheck, 'error')) {
                return [
                    'error' => true,
                    'error_code' => 'BUYER_COUPON_NOT_ALLOWED',
                    'message' => $buyerCheck['message'],
                ];
            }
        }

        return parent::applyCouponWhenCreatingOrderFromAdmin($request, $cartData);
    }
}
