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
            'ready-for-delivery' => CourierStatusEnum::SentToCourier->value,
            'delivery-in-progress' => CourierStatusEnum::OutForDelivery->value,
            'delivered' => CourierStatusEnum::Delivered->value,
            'agent-hold', 'agent-area-change' => CourierStatusEnum::OnHold->value,
            'agent-returning', 'returned' => CourierStatusEnum::Returned->value,
            default => CourierStatusEnum::Unknown->value,
        };
    }
}
