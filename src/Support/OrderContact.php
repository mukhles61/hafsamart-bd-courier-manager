<?php

namespace Khairulkabir\Steadfast\Support;

use Botble\Ecommerce\Models\Order;

class OrderContact
{
    public static function phone(Order $order): ?string
    {
        return PhoneNumber::normalize(
            $order->shippingAddress?->phone
                ?: $order->billingAddress?->phone
                ?: $order->user?->phone
        );
    }

    public static function name(Order $order): string
    {
        return (string) (
            $order->shippingAddress?->name
                ?: $order->billingAddress?->name
                ?: $order->user?->name
                ?: ''
        );
    }
}
