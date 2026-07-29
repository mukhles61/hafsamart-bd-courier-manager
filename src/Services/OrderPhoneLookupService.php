<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Enums\OrderStatusEnum;
use Botble\Ecommerce\Models\Customer;
use Botble\Ecommerce\Models\Order;

/**
 * Admin-only phone lookup for the order-create page. Internal tool, staff
 * are already authenticated with full data access -- no OTP/verification
 * here, unlike the storefront-facing reorder concept this was based on.
 */
class OrderPhoneLookupService
{
    /**
     * Normalize to the local '01XXXXXXXXX' format most order addresses in
     * this store are actually stored in (SPC, this store's live checkout,
     * writes phone in exactly this shape).
     */
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';

        if (str_starts_with($digits, '+880')) {
            return '0' . substr($digits, 4);
        }

        if (str_starts_with($digits, '880')) {
            return '0' . substr($digits, 3);
        }

        return $digits;
    }

    /**
     * Resolve the most recent non-cancelled order for a phone number,
     * regardless of whether it was placed as a guest or by a registered
     * customer. If the phone belongs to a registered Customer account,
     * that's flagged separately (is_registered_customer/customer_id) so the
     * caller can steer staff toward the existing customer search instead of
     * "create new customer" -- postCreateCustomerWhenCreatingOrder() has no
     * phone-uniqueness check, so blindly creating a new customer here would
     * produce a duplicate account for someone who already has one.
     */
    public function forPhone(string $rawPhone): ?array
    {
        $phone = $this->normalize($rawPhone);

        if ($phone === '') {
            return null;
        }

        $order = Order::query()
            ->where('status', '!=', OrderStatusEnum::CANCELED)
            ->whereHas('address', fn ($query) => $query->where('phone', $phone))
            ->with('address')
            ->latest()
            ->first();

        if (! $order) {
            return null;
        }

        $order->loadMissing('address');
        $address = $order->address;

        if (! $address || ! $address->id) {
            return null;
        }

        $registeredCustomer = $order->user_id
            ? Customer::query()->find($order->user_id)
            : null;

        // A guest order's phone may still belong to a registered customer
        // account from a different order -- check independently of which
        // order matched, so staff always get steered correctly.
        if (! $registeredCustomer) {
            $registeredCustomer = Customer::query()->where('phone', $phone)->first();
        }

        return [
            'name' => (string) $address->name,
            'phone' => (string) $address->phone,
            'address' => (string) $address->address,
            'note' => (string) ($order->description ?? ''),
            'order_code' => (string) $order->code,
            'is_registered_customer' => (bool) $registeredCustomer,
            'customer_id' => $registeredCustomer?->id,
            'customer_name' => $registeredCustomer?->name,
        ];
    }
}
