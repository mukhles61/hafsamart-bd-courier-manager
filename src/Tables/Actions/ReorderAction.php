<?php

namespace Khairulkabir\Steadfast\Tables\Actions;

use Botble\Table\Actions\Action;

/**
 * Registered-customer source order: links to Botble's own, already-built
 * orders.reorder page (GET OrderController@getReorder) -- that page
 * correctly pre-fills items AND the customer's name/phone/address, since
 * child_customer_id is real/truthy there.
 *
 * Guest source order (user_id=0): orders.reorder's address panel is gated
 * behind v-if="child_customer_id && child_customer" in the compiled Vue
 * component, which is always false when customer_id=0 -- the address never
 * actually renders even though the prop is passed. Routes to orders.create
 * instead, with ?steadfast_guest_reorder=<order_id>, which the guest-order
 * panel (see GuestOrderController::reorderPrefill) picks up and pre-fills
 * itself from -- items included, via its own cart, not Vue's.
 *
 * Deliberately uses ->url() instead of ->route(): HasUrl::route() appends
 * the row's key as an unkeyed array element merged into the parameters,
 * which is meant for edit/show-style routes with a required {id} path
 * segment. Neither target route here has a path parameter -- both read
 * their id from the query string -- so ->route() would produce a stray
 * "&0=<id>" query param. ->route() also calls ->permission() automatically;
 * done manually here instead.
 */
class ReorderAction extends Action
{
    public static function make(string $name = 'reorder'): static
    {
        return parent::make($name)
            ->label(trans('plugins/ecommerce::order.reorder'))
            ->color('info')
            ->icon('ti ti-shopping-cart-plus')
            ->permission('orders.create')
            ->url(function (Action $action) {
                $order = $action->getItem();

                if ($order->user_id) {
                    return route('orders.reorder', ['order_id' => $order->getKey()]);
                }

                return route('orders.create', ['steadfast_guest_reorder' => $order->getKey()]);
            });
    }
}
