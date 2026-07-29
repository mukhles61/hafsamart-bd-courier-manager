<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Ecommerce\Http\Controllers\OrderController;
use Botble\Ecommerce\Services\CreatePaymentForOrderService;
use Khairulkabir\Steadfast\Http\Requests\GuestOrderRequest;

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

        return $this->store($request, $createPaymentForOrderService);
    }
}
