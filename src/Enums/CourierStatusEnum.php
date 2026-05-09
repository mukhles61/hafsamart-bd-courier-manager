<?php

namespace Khairulkabir\Steadfast\Enums;

enum CourierStatusEnum: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case SentToCourier = 'sent_to_courier';
    case Picked = 'picked';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';
    case Hold = 'hold';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Processing => 'Processing',
            self::SentToCourier => 'Sent to Courier',
            self::Picked => 'Picked',
            self::InTransit => 'In Transit',
            self::OutForDelivery => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
            self::Hold => 'Hold',
            self::Failed => 'Failed',
        };
    }

    public static function labels(): array
    {
        $labels = [];

        foreach (self::cases() as $case) {
            $labels[$case->value] = $case->label();
        }

        return $labels;
    }
}
