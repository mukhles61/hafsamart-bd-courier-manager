<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Ecommerce\Events\OrderConfirmedEvent;
use Botble\Ecommerce\Http\Controllers\OrderController;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Services\CreatePaymentForOrderService;
use Khairulkabir\Steadfast\Http\Requests\GuestOrderRequest;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponAssignmentService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponPhoneNormalizer;

/**
 * Extends (never edits) ecommerce's own OrderController to add a guest
 * order path with no customer account created. OrderController::store()
 * itself already handles a falsy/absent customer_id gracefully -- it
 * creates the order with user_id=0 and builds the OrderAddress straight
 * from customer_address.* -- the only real blocker was
 * CreateOrderRequest::rules() hard-requiring customer_id to exist in
 * ec_customers. GuestOrderRequest (a CreateOrderRequest subtype, so it
 * satisfies store()'s type-hint) replaces those rules instead, so this
 * class reuses store()'s full body unchanged rather than duplicating it.
 */
class GuestOrderController extends OrderController
{
    public function storeGuest(
        GuestOrderRequest $request,
        CreatePaymentForOrderService $createPaymentForOrderService
    ): BaseHttpResponse {
        // merge(), not ->request->set() -- this request's content-type is
        // JSON, so Illuminate\Http\Request::input() reads from ->json(),
        // not ->request; merge() targets whichever bag is actually the
        // input source, ->request->set() would silently write to the wrong
        // one and leave payment_method/payment_status null downstream.
        $request->merge([
            'payment_method' => 'cod',
            'payment_status' => 'pending',
        ]);

        // Phone-based buyer coupon auto-apply. GuestOrderController goes
        // through OrderController::store() directly -- it never touches
        // either real checkout path that already does this (Botble's native
        // HandleCheckoutOrderData bind, or single-page-checkout's own
        // resolveBuyerCoupon()), so guest/reorder admin-created orders
        // silently never got a phone's active coupon. store() already knows
        // how to apply a coupon_code (staff can type one manually in the
        // Vue form) -- we just resolve which code a phone is eligible for
        // and feed it into the same existing input, so the actual
        // condition-check/discount-math stays in Botble's own unmodified
        // HandleApplyCouponService, not reimplemented here. A missing/
        // ineligible coupon leaves coupon_code unset and the order
        // un-discounted, same as if staff had typed nothing.
        if (! $request->input('coupon_code')) {
            $phone = app(BuyerCouponPhoneNormalizer::class)->normalize($request->input('customer_address.phone'));

            if ($phone) {
                $assignment = app(BuyerCouponAssignmentService::class)->bestAutoApplyAssignmentForPhone($phone);

                if ($assignment) {
                    $request->merge(['coupon_code' => $assignment->coupon_code]);
                }
            }
        }

        // Must read shipping_amount BEFORE calling store() -- store() itself
        // calls $request->merge(['shipping_amount' => ..., ...]) internally,
        // overwriting it in place on this same $request object with its own
        // auto-calculated value. Reading it after store() returns would read
        // that overwritten value instead of what was actually submitted here.
        //
        // store()'s own shipping_amount comes from HandleShippingFeeService's
        // automatic zone lookup, which needs state/city -- fields this guest
        // form deliberately doesn't collect, so it comes out $0 for basically
        // every guest order. Let staff set a real figure directly instead of
        // silently leaving it wrong; applied as a post-create adjustment
        // (there is no clean way to feed it into getDataBeforeCreateOrder(),
        // a protected method with no shipping_amount override parameter).
        $shippingAmount = $request->input('shipping_amount');

        $response = $this->store($request, $createPaymentForOrderService);

        if (! $response->isError()) {
            $order = $response->toArray()['data'] ?? null;

            if ($order instanceof Order) {
                if ($shippingAmount !== null && is_numeric($shippingAmount)) {
                    $diff = (float) $shippingAmount - (float) $order->shipping_amount;
                    $order->shipping_amount = (float) $shippingAmount;
                    $order->amount = (float) $order->amount + $diff;
                    $order->save();
                }

                // The two admin-facing notes (see helpers/helpers.php). Stored on
                // ec_order_metadata. The courier note is picked up later by
                // SteadfastHenddler::filterData(); the admin note never leaves
                // the admin.
                $adminNote = trim((string) $request->input('admin_note', ''));
                $courierNote = trim((string) $request->input('courier_note', ''));

                if ($adminNote !== '') {
                    $order->setOrderMetadata(STEADFAST_ORDER_ADMIN_NOTE_KEY, $adminNote);
                }

                if ($courierNote !== '') {
                    $order->setOrderMetadata(STEADFAST_ORDER_COURIER_NOTE_KEY, $courierNote);
                }

                // Marks the assignment used (increments assignment_used_count,
                // sets used_at/used_order_id) -- mirrors what the
                // OrderPlacedEvent listener already does for storefront
                // orders in SteadfastServiceProvider. store() never fires
                // that event for admin-created orders, so this has to be
                // called directly here. Self-guards on an empty coupon_code,
                // so this is a safe no-op when no coupon was applied above.
                app(BuyerCouponAssignmentService::class)->recordUsage($order);

                // Order-confirmed SMS. store() sets is_confirmed=1 directly
                // (see OrderController::store()) without ever firing
                // OrderConfirmedEvent, so sms-gateways' OrderConfirmedEventSmsAdapter
                // never triggers for admin-created orders -- confirmed on real
                // orders #114/#115 (guest + guest-source reorder), zero rows in
                // smsg_delivery_logs. Scope is deliberately narrow: only this
                // controller (guest order creation + guest-source reorder,
                // both submit here) auto-fires it. Every other order-creation
                // path -- registered-customer admin orders, registered-customer
                // reorders via Botble's own Vue form, SPC storefront checkout --
                // is untouched and still relies solely on the manual "Confirm
                // Order" click (OrderController::postConfirm() ->
                // OrderHelper::confirmOrder()).
                //
                // Double-send is structurally not possible for these orders:
                // is_confirmed is already 1 from store(), so (a) the "Confirm"
                // button never renders on the order edit page
                // (@if (!$order->is_confirmed) in orders/edit.blade.php) and
                // (b) even a direct POST to orders.confirm hits
                // OrderHelper::confirmOrder()'s own `if ($order->is_confirmed)
                // return;` guard before it would fire the event again. Passing
                // null for confirmedBy (not Auth::user()) matches the
                // semantics OrderHelper::confirmOrder() itself uses when the
                // sitewide auto-confirm setting fires it -- this is the same
                // "system auto-confirmed", not a staff member clicking
                // confirm; the SMS adapter doesn't read this field anyway.
                event(new OrderConfirmedEvent($order, null));
            }
        }

        return $response;
    }

    /**
     * Pre-fill data for reordering a GUEST order specifically -- name/phone/
     * address (from the order's own OrderAddress, which always exists
     * regardless of user_id) plus line items. Botble's own orders.reorder
     * page pre-fills items fine for guest orders too, but its address panel
     * is gated behind v-if="child_customer_id && child_customer" in the
     * compiled Vue component, which is always false for a guest source order
     * (customer_id=0) -- so the address never actually shows. This endpoint
     * feeds the guest-order-panel's own pre-fill instead (see ReorderAction,
     * which routes guest-source reorders here rather than to orders.reorder).
     */
    public function reorderPrefill(Order $order): BaseHttpResponse
    {
        if ($order->user_id) {
            return $this->httpResponse()->setError()->setMessage('This is not a guest order.');
        }

        $order->loadMissing(['address', 'products']);

        return $this->httpResponse()->setData([
            'name' => (string) ($order->address->name ?? ''),
            'phone' => (string) ($order->address->phone ?? ''),
            'address' => (string) ($order->address->address ?? ''),
            'products' => $order->products->map(fn ($product) => [
                'id' => $product->product_id,
                'name' => $product->product_name,
                'price' => (float) $product->price,
                'qty' => (int) $product->qty,
            ])->values()->all(),
        ]);
    }
}
