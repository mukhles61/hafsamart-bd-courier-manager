<?php

namespace Khairulkabir\Steadfast\Services\Couriers;

use Khairulkabir\Steadfast\Enums\CourierStatusEnum;

class CarryBeeStatusMapper
{
    public function map(mixed $status): string
    {
        $key = strtolower(trim((string) $status));
        $key = str_replace(['-', '_', '.', '/'], ' ', $key);
        $key = preg_replace('/\s+/', ' ', $key) ?: '';

        return match ($key) {
            'order created',
            'order updated',
            'order pickup requested',
            'pickup requested',
            'order assigned for pickup',
            'assigned for pickup' => CourierStatusEnum::SentToCourier->value,
            'order picked',
            'picked' => CourierStatusEnum::Picked->value,
            'order pickup failed',
            'pickup failed' => CourierStatusEnum::Failed->value,
            'order pickup cancelled',
            'pickup cancelled', 'pickup canceled' => CourierStatusEnum::Cancelled->value,
            'order at the sorting hub',
            'at the sorting hub',
            'order at central warehouse',
            'at central warehouse',
            'order received at last mile hub',
            'received at last mile hub' => CourierStatusEnum::HubReceived->value,
            'order on the way to central warehouse',
            'on the way to central warehouse',
            'order in transit',
            'in transit' => CourierStatusEnum::InTransit->value,
            'order assigned for delivery',
            'assigned for delivery' => CourierStatusEnum::OutForDelivery->value,
            'order delivery on hold',
            'delivery on hold' => CourierStatusEnum::OnHold->value,
            'order delivered',
            'delivered' => CourierStatusEnum::Delivered->value,
            'order partial delivery',
            'partial delivery' => CourierStatusEnum::PartialDelivered->value,
            'order delivery failed',
            'delivery failed' => CourierStatusEnum::Failed->value,
            'order returned',
            'returned',
            'order paid return',
            'paid return',
            'order returned at sorting',
            'returned at sorting',
            'order returned in transit',
            'returned in transit',
            'order returned to merchant',
            'returned to merchant' => CourierStatusEnum::Returned->value,
            'order exchange',
            'exchange' => CourierStatusEnum::OnHold->value,
            'order paid',
            'paid' => CourierStatusEnum::Unknown->value,
            'pending' => CourierStatusEnum::Pending->value,
            'confirmed' => CourierStatusEnum::Confirmed->value,
            'processing' => CourierStatusEnum::Confirmed->value,
            default => CourierStatusEnum::Unknown->value,
        };
    }
}
