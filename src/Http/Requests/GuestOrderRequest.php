<?php

namespace Khairulkabir\Steadfast\Http\Requests;

use Botble\Ecommerce\Http\Requests\CreateOrderRequest;

/**
 * Deliberately does NOT call parent::rules() -- CreateOrderRequest::rules()
 * hard-requires customer_id (exists:ec_customers,id) and, via
 * EcommerceHelper::getCustomerAddressValidationRules(), state/city too. This
 * plugin's guest-order path is scoped to exactly name/phone/address, no
 * customer account created at all, so customer_id is explicitly prohibited
 * rather than left optional (belt-and-braces: our own panel never submits
 * one, but this guarantees a tampered request can't silently attach the
 * order to an existing customer).
 */
class GuestOrderRequest extends CreateOrderRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['prohibited'],
            'products' => ['required', 'array'],
            // A variation child is itself a row in ec_products (is_variation = 1),
            // so a specific variation id validates here unchanged.
            'products.*.id' => ['required', 'exists:ec_products,id'],
            'products.*.quantity' => ['nullable', 'integer', 'min:1'],
            'customer_address.name' => ['required', 'string', 'max:120'],
            'customer_address.phone' => ['required', 'string', 'max:60'],
            'customer_address.address' => ['required', 'string', 'max:255'],
            'shipping_amount' => ['nullable', 'numeric', 'min:0'],
            'admin_note' => ['nullable', 'string', 'max:5000'],
            'courier_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_address.name' => trans('plugins/ecommerce::order.name'),
            'customer_address.phone' => trans('plugins/ecommerce::order.phone'),
            'customer_address.address' => trans('plugins/ecommerce::order.address'),
        ];
    }
}
