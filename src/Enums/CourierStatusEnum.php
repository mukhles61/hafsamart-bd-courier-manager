<?php

namespace Khairulkabir\Steadfast\Enums;

enum CourierStatusEnum: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case SentToCourier = 'sent_to_courier';
    case PickupAssigned = 'pickup_assigned';
    case Picked = 'picked';
    case HubReceived = 'hub_received';
    case InTransit = 'in_transit';
    case LastMileHub = 'last_mile_hub';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case PartialDelivered = 'partial_delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';
    case Hold = 'hold';
    case OnHold = 'on_hold';
    case Failed = 'failed';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::SentToCourier => 'Sent to Courier',
            self::PickupAssigned => 'Pickup Assigned',
            self::Picked => 'Picked',
            self::HubReceived => 'Hub Received',
            self::InTransit => 'In Transit',
            self::LastMileHub => 'Last Mile Hub',
            self::OutForDelivery => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::PartialDelivered => 'Partial Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
            self::Hold => 'Hold',
            self::OnHold => 'On Hold',
            self::Failed => 'Failed',
            self::Unknown => 'Unknown',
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
