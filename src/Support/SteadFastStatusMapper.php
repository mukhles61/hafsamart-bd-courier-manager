<?php

namespace Khairulkabir\Steadfast\Support;

use Khairulkabir\Steadfast\Enums\CourierStatusEnum;

class SteadFastStatusMapper
{
    public function normalize(?string $status): CourierStatusEnum
    {
        $status = strtolower(trim((string) $status));
        $status = str_replace([' ', '-'], '_', $status);

        return match ($status) {
            '', 'unknown' => CourierStatusEnum::Pending,
            'pending' => CourierStatusEnum::Pending,
            'processing' => CourierStatusEnum::Processing,
            'sent', 'sent_to_courier', 'consignment_created' => CourierStatusEnum::SentToCourier,
            'picked', 'picked_up', 'pickup_complete' => CourierStatusEnum::Picked,
            'in_transit', 'shipped' => CourierStatusEnum::InTransit,
            'out_for_delivery' => CourierStatusEnum::OutForDelivery,
            'delivered', 'partial_delivered' => CourierStatusEnum::Delivered,
            'cancelled', 'canceled' => CourierStatusEnum::Cancelled,
            'returned', 'return', 'returned_to_merchant' => CourierStatusEnum::Returned,
            'hold', 'on_hold' => CourierStatusEnum::Hold,
            'failed', 'error', 'delivery_failed' => CourierStatusEnum::Failed,
            default => CourierStatusEnum::Pending,
        };
    }

    public function map(?string $status): string
    {
        return $this->normalize($status)->value;
    }
}
