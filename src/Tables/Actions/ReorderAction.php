<?php

namespace Khairulkabir\Steadfast\Tables\Actions;

use Botble\Table\Actions\Action;

/**
 * Links to Botble's own, already-built orders.reorder page (GET
 * OrderController@getReorder) -- that page already pre-fills items via
 * getReorder()'s cart rebuild and the customer's name/phone/address via
 * $order->address (works for guest orders too, since OrderAddress always
 * exists regardless of user_id). This action just surfaces a link to it
 * from the orders list row; it does not duplicate any of that logic.
 *
 * Deliberately uses ->url() instead of ->route(): HasUrl::route() appends
 * the row's key as an unkeyed array element merged into the parameters,
 * which is meant for edit/show-style routes with a required {id} path
 * segment. orders.reorder has no path parameter -- it reads order_id from
 * the query string -- so ->route() would produce a stray "&0=<id>" query
 * param. ->route() also calls ->permission() automatically; done manually
 * here instead.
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
            ->url(fn (Action $action) => route('orders.reorder', ['order_id' => $action->getItem()->getKey()]));
    }
}
