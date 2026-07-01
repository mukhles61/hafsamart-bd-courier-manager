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
            '', 'unknown' => CourierStatusEnum::Unknown,
            'pending' => CourierStatusEnum::Pending,
            'confirmed' => CourierStatusEnum::Confirmed,
            'processing' => CourierStatusEnum::Confirmed,
            'sent', 'sent_to_courier', 'consignment_created' => CourierStatusEnum::SentToCourier,
            'pickup_assigned', 'assigned_for_pickup' => CourierStatusEnum::SentToCourier,
            'picked', 'picked_up', 'pickup_complete' => CourierStatusEnum::Picked,
            'hub_received', 'at_the_sorting_hub' => CourierStatusEnum::HubReceived,
            'in_transit', 'shipped' => CourierStatusEnum::InTransit,
            'last_mile_hub', 'received_at_last_mile_hub' => CourierStatusEnum::HubReceived,
            'out_for_delivery', 'assigned_for_delivery' => CourierStatusEnum::OutForDelivery,
            'delivered' => CourierStatusEnum::Delivered,
            'partial_delivered', 'partial_delivery' => CourierStatusEnum::PartialDelivered,
            'cancelled', 'canceled' => CourierStatusEnum::Cancelled,
            'returned', 'return', 'returned_to_merchant' => CourierStatusEnum::Returned,
            'hold' => CourierStatusEnum::OnHold,
            'on_hold' => CourierStatusEnum::OnHold,
            'failed', 'error', 'delivery_failed' => CourierStatusEnum::Failed,
            // SteadFast real API vocabulary (webhook tracking_update stages).
            'in_review', 'pickup_requested' => CourierStatusEnum::SentToCourier,
            'assigned_to_rider', 'rider_assigned' => CourierStatusEnum::OutForDelivery,
            // Approval-pending statuses roll up to their base status.
            'delivered_approval_pending' => CourierStatusEnum::Delivered,
            'partial_delivered_approval_pending' => CourierStatusEnum::PartialDelivered,
            'cancelled_approval_pending' => CourierStatusEnum::Cancelled,
            'unknown_approval_pending' => CourierStatusEnum::Unknown,
            default => CourierStatusEnum::Unknown,
        };
    }

    public function map(?string $status): string
    {
        return $this->normalize($status)->value;
    }
}
