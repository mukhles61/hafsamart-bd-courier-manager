<?php

use Botble\Ecommerce\Models\Order;

/*
 * Two admin-facing order notes, stored on ec_order_metadata (Order::
 * getOrderMetadata/setOrderMetadata -- no schema change). Kept as helpers so
 * the panels, the notes controller and SteadfastHenddler all read the exact
 * same keys.
 *
 *  - admin note  : internal only. Never sent to a courier, never printed.
 *  - courier note : sent to the courier in the parcel payload (SteadfastHenddler
 *                   ::filterData), but never printed on our invoice or label.
 */

if (! defined('STEADFAST_ORDER_ADMIN_NOTE_KEY')) {
    define('STEADFAST_ORDER_ADMIN_NOTE_KEY', 'steadfast_admin_note');
}

if (! defined('STEADFAST_ORDER_COURIER_NOTE_KEY')) {
    define('STEADFAST_ORDER_COURIER_NOTE_KEY', 'steadfast_courier_note');
}

if (! function_exists('steadfast_order_admin_note')) {
    function steadfast_order_admin_note(Order $order): string
    {
        return trim((string) $order->getOrderMetadata(STEADFAST_ORDER_ADMIN_NOTE_KEY, ''));
    }
}

if (! function_exists('steadfast_order_courier_note')) {
    function steadfast_order_courier_note(Order $order): string
    {
        return trim((string) $order->getOrderMetadata(STEADFAST_ORDER_COURIER_NOTE_KEY, ''));
    }
}
