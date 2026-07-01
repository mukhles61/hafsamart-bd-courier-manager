<?php

namespace Khairulkabir\Steadfast\Support;

use Khairulkabir\Steadfast\Enums\CourierStatusEnum;

class RedxStatusMapper
{
    public function map(?string $status): string
    {
        $status = strtolower(trim((string) $status));
        $status = str_replace([' ', '_'], '-', $status);

        return match ($status) {
            'pending' => CourierStatusEnum::Pending->value,
            'ready-for-delivery' => CourierStatusEnum::SentToCourier->value,
            'pickup-requested' => CourierStatusEnum::SentToCourier->value,
            'picked', 'pickup-complete' => CourierStatusEnum::Picked->value,
            'hub-received', 'sorting' => CourierStatusEnum::HubReceived->value,
            'in-transit', 'on-the-way' => CourierStatusEnum::InTransit->value,
            'delivery-in-progress' => CourierStatusEnum::OutForDelivery->value,
            'delivered' => CourierStatusEnum::Delivered->value,
            'partial-delivery' => CourierStatusEnum::PartialDelivered->value,
            'delivery-failed', 'failed' => CourierStatusEnum::Failed->value,
            'agent-hold', 'agent-area-change', 'on-hold' => CourierStatusEnum::OnHold->value,
            'cancelled', 'canceled' => CourierStatusEnum::Cancelled->value,
            'agent-returning', 'returned' => CourierStatusEnum::Returned->value,
            default => CourierStatusEnum::Unknown->value,
        };
    }
}
