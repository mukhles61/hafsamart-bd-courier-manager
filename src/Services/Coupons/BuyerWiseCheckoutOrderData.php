<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Facades\Cart;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Services\HandleCheckoutOrderData;
use Botble\Ecommerce\ValueObjects\CheckoutOrderData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class BuyerWiseCheckoutOrderData extends HandleCheckoutOrderData
{
    public function execute(Request $request, Collection $products, string $token, array &$sessionCheckoutData): CheckoutOrderData
    {
        $checkoutOrderData = parent::execute($request, $products, $token, $sessionCheckoutData);

        if (session()->has('applied_coupon_code')) {
            return $checkoutOrderData;
        }

        $applied = app(BuyerCouponAutoApplyService::class)->apply($request, $sessionCheckoutData, [
            'rawTotal' => Cart::instance('cart')->rawTotal(),
            'cartItems' => Cart::instance('cart')->content(),
            'productItems' => $products,
            'countCart' => Cart::instance('cart')->content()->count(),
        ]);

        if (! $applied) {
            return $checkoutOrderData;
        }

        $sessionCheckoutData = OrderHelper::getOrderSessionData($token);
        $request->merge(['applied_coupon' => 1]);

        return parent::execute($request, $products, $token, $sessionCheckoutData);
    }
}
