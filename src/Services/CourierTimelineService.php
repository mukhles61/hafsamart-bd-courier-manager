<?php

namespace Khairulkabir\Steadfast\Services;

use Carbon\Carbon;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierTimelineLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Support\CourierDisplay;

class CourierTimelineService
{
    public function recordStatusChange(Steadfast $courierOrder, ?string $oldStatus, CourierStatusEnum|string|null $newStatus, array $context = []): ?CourierTimelineLog
    {
        $normalizedStatus = $this->statusValue($newStatus ?: CourierStatusEnum::Unknown->value);
        $eventKey = (string) ($context['event_key'] ?? $normalizedStatus);

        return $this->record([
            'order_id' => $courierOrder->order_id,
            'courier_order_id' => $courierOrder->getKey(),
            'courier' => $this->courierName($courierOrder->courier_driver),
            'tracking_id' => $courierOrder->tracking_code ?: $courierOrder->steadfast_consignment_id,
            'invoice_number' => $this->invoiceNumber($courierOrder, $context),
            'event_key' => $eventKey,
            'title' => (string) ($context['title'] ?? $this->titleFor($eventKey)),
            'description' => (string) ($context['description'] ?? $this->descriptionForStatus($oldStatus, $normalizedStatus)),
            'raw_status' => $context['raw_status'] ?? null,
            'normalized_status' => $normalizedStatus,
            'source' => $context['source'] ?? 'system',
            'payload_json' => $this->encodePayload($context['payload'] ?? null),
            'occurred_at' => $this->occurredAt($context['occurred_at'] ?? null),
        ]);
    }

    public function recordWebhookEvent(string $courier, array $payload, array $context = []): ?CourierTimelineLog
    {
        $courierOrder = $context['courier_order'] ?? null;
        $normalizedStatus = $this->statusValue($context['normalized_status'] ?? CourierStatusEnum::Unknown->value);
        $eventKey = (string) ($context['event_key'] ?? $normalizedStatus);

        return $this->record([
            'order_id' => $context['order_id'] ?? $courierOrder?->order_id,
            'courier_order_id' => $context['courier_order_id'] ?? $courierOrder?->getKey(),
            'courier' => $this->courierName($courier),
            'tracking_id' => $context['tracking_id'] ?? $courierOrder?->tracking_code ?? $courierOrder?->steadfast_consignment_id,
            'invoice_number' => $context['invoice_number'] ?? $this->invoiceNumber($courierOrder, $context),
            'event_key' => $eventKey,
            'title' => (string) ($context['title'] ?? $this->titleFor($eventKey)),
            'description' => $context['description'] ?? $context['tracking_message'] ?? 'Webhook received from courier.',
            'raw_status' => $context['raw_status'] ?? null,
            'normalized_status' => $normalizedStatus,
            'source' => 'webhook',
            'payload_json' => $this->encodePayload($payload),
            'occurred_at' => $this->occurredAt($context['occurred_at'] ?? null),
        ]);
    }

    public function recordApiSyncEvent(Steadfast $courierOrder, array $payload, array $context = []): ?CourierTimelineLog
    {
        $normalizedStatus = $this->statusValue($context['normalized_status'] ?? $payload['delivery_status'] ?? CourierStatusEnum::Unknown->value);
        $eventKey = (string) ($context['event_key'] ?? $normalizedStatus);

        return $this->record([
            'order_id' => $courierOrder->order_id,
            'courier_order_id' => $courierOrder->getKey(),
            'courier' => $this->courierName($courierOrder->courier_driver),
            'tracking_id' => $courierOrder->tracking_code ?: $courierOrder->steadfast_consignment_id,
            'invoice_number' => $this->invoiceNumber($courierOrder, $context),
            'event_key' => $eventKey,
            'title' => (string) ($context['title'] ?? $this->titleFor($eventKey)),
            'description' => $context['description'] ?? 'Courier status synchronized from API.',
            'raw_status' => $context['raw_status'] ?? $payload['raw_delivery_status'] ?? null,
            'normalized_status' => $normalizedStatus,
            'source' => $context['source'] ?? 'api_sync',
            'payload_json' => $this->encodePayload($payload),
            'occurred_at' => $this->occurredAt($context['occurred_at'] ?? null),
        ]);
    }

    public function getTimelineForOrder(int $orderId)
    {
        return CourierTimelineLog::query()
            ->where('order_id', $orderId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();
    }

    public function getTimelineForTracking(string $trackingId)
    {
        return CourierTimelineLog::query()
            ->where('tracking_id', $trackingId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();
    }

    public function titleFor(string $eventKey): string
    {
        return match ($eventKey) {
            CourierStatusEnum::Pending->value => 'Order Pending',
            CourierStatusEnum::Confirmed->value => 'Order Confirmed',
            CourierStatusEnum::SentToCourier->value => 'Sent to Courier',
            CourierStatusEnum::PickupAssigned->value => 'Pickup Assigned',
            CourierStatusEnum::Picked->value => 'Picked Up',
            CourierStatusEnum::HubReceived->value => 'Hub Received',
            CourierStatusEnum::InTransit->value => 'In Transit',
            CourierStatusEnum::LastMileHub->value => 'Last Mile Hub',
            CourierStatusEnum::OutForDelivery->value => 'Out for Delivery',
            CourierStatusEnum::Delivered->value => 'Delivered',
            CourierStatusEnum::PartialDelivered->value => 'Partial Delivered',
            CourierStatusEnum::Returned->value => 'Returned',
            CourierStatusEnum::Failed->value => 'Delivery Failed',
            CourierStatusEnum::Hold->value, CourierStatusEnum::OnHold->value => 'On Hold',
            CourierStatusEnum::Cancelled->value => 'Cancelled',
            'sms_queued' => 'SMS Queued',
            'sms_sent' => 'SMS Sent',
            default => ucwords(str_replace('_', ' ', $eventKey)),
        };
    }

    protected function record(array $data): ?CourierTimelineLog
    {
        $data['occurred_at'] ??= now();

        $query = CourierTimelineLog::query()
            ->where('courier', $data['courier'])
            ->where('event_key', $data['event_key'])
            ->where('source', $data['source'])
            ->where('normalized_status', $data['normalized_status']);

        if (! empty($data['tracking_id'])) {
            $query->where('tracking_id', $data['tracking_id']);
        } elseif (! empty($data['order_id'])) {
            $query->where('order_id', $data['order_id']);
        }

        if (! empty($data['occurred_at'])) {
            $query->where('occurred_at', $data['occurred_at']);
        } else {
            $query->where('created_at', '>=', now()->subMinute());
        }

        if ($query->exists()) {
            return null;
        }

        return CourierTimelineLog::query()->create($data);
    }

    protected function descriptionForStatus(?string $oldStatus, string $newStatus): string
    {
        if ($oldStatus && $oldStatus !== $newStatus) {
            return sprintf('Courier status changed from %s to %s.', str_replace('_', ' ', $oldStatus), str_replace('_', ' ', $newStatus));
        }

        return 'Courier status updated.';
    }

    protected function statusValue(CourierStatusEnum|string|null $status): string
    {
        return $status instanceof CourierStatusEnum ? $status->value : (string) ($status ?: CourierStatusEnum::Unknown->value);
    }

    protected function courierName(?string $courier): string
    {
        return CourierDisplay::name($courier ?: 'steadfast');
    }

    protected function invoiceNumber(?Steadfast $courierOrder, array $context): ?string
    {
        return $context['invoice_number']
            ?? $context['merchant_order_id']
            ?? $courierOrder?->order?->code
            ?? ($courierOrder?->order_id ? '#' . $courierOrder->order_id : null);
    }

    protected function encodePayload(mixed $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }

        return is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function occurredAt(mixed $value): ?Carbon
    {
        if (! $value) {
            return now();
        }

        if ($value instanceof Carbon) {
            return $value;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return now();
        }
    }
}
