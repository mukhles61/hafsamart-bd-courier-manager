<?php

namespace Khairulkabir\Steadfast\Services\Webhooks;

use Botble\Ecommerce\Enums\OrderHistoryActionEnum;
use Botble\Ecommerce\Enums\ShippingStatusEnum;
use Botble\Ecommerce\Events\ShippingStatusChanged;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderHistory;
use Botble\Ecommerce\Models\ShipmentHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Models\CourierWebhookLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeStatusMapper;
use Khairulkabir\Steadfast\Services\CourierTimelineService;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Support\RedxStatusMapper;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;

class CourierWebhookProcessor
{
    public function __construct(
        protected CourierStatusSmsService $statusSmsService,
        protected CourierTimelineService $timelineService,
        protected RedxStatusMapper $redxStatusMapper,
        protected CarryBeeStatusMapper $carryBeeStatusMapper,
        protected SteadFastStatusMapper $steadFastStatusMapper,
        protected \Khairulkabir\Steadfast\Services\PaymentAutomationService $paymentAutomationService
    )
    {
    }

    public function processSteadFast(array $payload): CourierWebhookLog
    {
        // Some SteadFast tracking_update notifications carry the delivery stage in
        // tracking_message instead of a status field, so fall back to it.
        $rawStatus = $this->stringValue($payload['status'] ?? null)
            ?: $this->stringValue($payload['tracking_message'] ?? null);
        $normalized = $this->normalizeSteadFastStatus($rawStatus);

        return $this->process('steadfast', [
            'event' => (string) ($payload['notification_type'] ?? 'delivery_status'),
            'consignment_id' => $this->stringValue($payload['consignment_id'] ?? null),
            'merchant_order_id' => $this->stringValue($payload['invoice'] ?? $payload['merchant_order_id'] ?? null),
            'status' => $normalized,
            // Only treat a tracking_message-derived value as a status when it resolves
            // to a known status; free-text messages stay Unknown and never overwrite.
            'has_status' => array_key_exists('status', $payload)
                || $normalized !== CourierStatusEnum::Unknown->value,
            'raw_status' => $rawStatus,
            'tracking_message' => $this->stringValue($payload['tracking_message'] ?? null),
            'updated_at' => $this->dateValue($payload['updated_at'] ?? null),
            'payload' => $this->maskSensitivePayload($payload),
        ]);
    }

    public function processPathao(array $payload): CourierWebhookLog
    {
        $event = $this->stringValue($payload['event'] ?? $payload['type'] ?? 'order.updated') ?: 'order.updated';
        $data = Arr::get($payload, 'data', []);
        $body = is_array($data) ? array_merge($payload, $data) : $payload;

        return $this->process('pathao', [
            'event' => $event,
            'consignment_id' => $this->stringValue($body['consignment_id'] ?? $body['tracking_number'] ?? $body['tracking_id'] ?? $body['consignmentId'] ?? null),
            'merchant_order_id' => $this->stringValue($body['merchant_order_id'] ?? $body['merchant_order_code'] ?? $body['merchantOrderId'] ?? null),
            'status' => $this->normalizePathaoStatus($event, $body['status'] ?? null),
            'has_status' => true,
            'raw_status' => $this->stringValue($body['status'] ?? $event),
            'tracking_message' => $this->stringValue($body['tracking_message'] ?? $body['message'] ?? $event),
            'updated_at' => $this->dateValue($body['updated_at'] ?? $body['updatedAt'] ?? $payload['updated_at'] ?? null),
            'payload' => $this->maskSensitivePayload($payload),
        ]);
    }

    public function processRedx(array $payload): CourierWebhookLog
    {
        $rawStatus = $this->stringValue($payload['status'] ?? null);
        $message = trim((string) ($payload['message_en'] ?? ''));
        $messageBn = trim((string) ($payload['message_bn'] ?? ''));

        return $this->process('redx', [
            'event' => $rawStatus ?: 'redx.webhook',
            'consignment_id' => $this->stringValue($payload['tracking_number'] ?? $payload['tracking_id'] ?? null),
            'merchant_order_id' => $this->stringValue($payload['invoice_number'] ?? $payload['merchant_invoice_id'] ?? null),
            'status' => $this->redxStatusMapper->map($rawStatus),
            'has_status' => filled($rawStatus),
            'raw_status' => $rawStatus,
            'tracking_message' => trim($message . ($message && $messageBn ? ' | ' : '') . $messageBn) ?: $rawStatus,
            'updated_at' => $this->dateValue($payload['timestamp'] ?? $payload['updated_at'] ?? null),
            'payload' => $this->maskSensitivePayload($payload),
        ]);
    }

    public function processCarryBee(array $payload): CourierWebhookLog
    {
        $data = Arr::get($payload, 'data', []);
        $body = is_array($data) ? array_merge($payload, $data) : $payload;
        $rawStatus = $this->stringValue(
            $body['status']
                ?? $body['event_name']
                ?? $body['event']
                ?? $body['delivery_status']
                ?? $body['current_status']
                ?? null
        );
        $event = $this->stringValue($body['event'] ?? $body['event_name'] ?? $rawStatus ?? 'carrybee.webhook') ?: 'carrybee.webhook';

        return $this->process('carrybee', [
            'event' => $event,
            'consignment_id' => $this->stringValue($body['tracking_id'] ?? $body['tracking_code'] ?? $body['tracking_number'] ?? $body['consignment_id'] ?? $body['parcel_id'] ?? $body['order_id'] ?? null),
            'merchant_order_id' => $this->stringValue($body['merchant_order_id'] ?? $body['reference'] ?? $body['invoice'] ?? $body['invoice_number'] ?? null),
            'status' => $this->carryBeeStatusMapper->map($rawStatus ?: $event),
            'has_status' => filled($rawStatus) || filled($event),
            'raw_status' => $rawStatus ?: $event,
            'tracking_message' => $this->stringValue($body['tracking_message'] ?? $body['message'] ?? $event),
            'updated_at' => $this->dateValue($body['updated_at'] ?? $body['timestamp'] ?? $body['event_at'] ?? $payload['updated_at'] ?? null),
            'payload' => $payload,
        ]);
    }

    public function retry(CourierWebhookLog $log): CourierWebhookLog
    {
        $payload = json_decode((string) $log->payload_json, true) ?: [];

        return match ($log->courier) {
            'pathao' => $this->processPathao($payload),
            'redx' => $this->processRedx($payload),
            'carrybee' => $this->processCarryBee($payload),
            default => $this->processSteadFast($payload),
        };
    }

    protected function process(string $courier, array $data): CourierWebhookLog
    {
        $payload = $data['payload'] ?? [];
        $parcel = $this->findParcel(
            courier: $courier,
            consignmentId: $data['consignment_id'] ?? null,
            merchantOrderId: $data['merchant_order_id'] ?? null
        );

        $order = $parcel?->order;
        $oldStatus = $parcel?->courier_status ?: $parcel?->stdf_delivery_status;
        $hasStatus = (bool) ($data['has_status'] ?? true);
        $newStatus = $hasStatus ? ($data['status'] ?: CourierStatusEnum::Unknown->value) : null;
        $changed = $parcel && $newStatus !== null && $oldStatus !== $newStatus;
        $smsLog = null;
        $errorMessage = null;

        try {
            DB::transaction(function () use ($courier, $payload, $parcel, $order, $oldStatus, $newStatus, $changed, $data, &$smsLog): void {
                if (! $parcel) {
                    $this->timelineService->recordWebhookEvent($courier, $payload, [
                        'event_key' => $data['event'] ?? ($newStatus ?: CourierStatusEnum::Unknown->value),
                        'normalized_status' => $newStatus ?: CourierStatusEnum::Unknown->value,
                        'raw_status' => $data['raw_status'] ?: $newStatus,
                        'tracking_id' => $data['consignment_id'] ?? null,
                        'invoice_number' => $data['merchant_order_id'] ?? null,
                        'tracking_message' => $data['tracking_message'] ?? null,
                        'occurred_at' => $data['updated_at'] ?? null,
                    ]);

                    return;
                }

                if ($changed) {
                    $parcel->forceFill([
                        'stdf_delivery_status' => $newStatus,
                        'raw_courier_status' => $data['raw_status'] ?: $newStatus,
                        'courier_status' => $newStatus,
                    ])->save();

                    $this->timelineService->recordWebhookEvent($courier, $payload, [
                        'courier_order' => $parcel,
                        'event_key' => $newStatus,
                        'normalized_status' => $newStatus,
                        'raw_status' => $data['raw_status'] ?: $newStatus,
                        'tracking_message' => $data['tracking_message'] ?? null,
                        'description' => $data['tracking_message'] ?? 'Courier status changed by webhook.',
                        'occurred_at' => $data['updated_at'] ?? null,
                    ]);

                    if ($order && $newStatus !== CourierStatusEnum::Unknown->value) {
                        $smsLog = $this->statusSmsService->sendForStatus(
                            order: $order,
                            parcel: $parcel,
                            status: $newStatus,
                            rawStatus: $data['raw_status'] ?: $newStatus
                        );
                    }
                } else {
                    $this->timelineService->recordWebhookEvent($courier, $payload, [
                        'courier_order' => $parcel,
                        'event_key' => $data['event'] ?? ($newStatus ?: CourierStatusEnum::Unknown->value),
                        'normalized_status' => $newStatus ?: $oldStatus ?: CourierStatusEnum::Unknown->value,
                        'raw_status' => $data['raw_status'] ?: ($newStatus ?: $oldStatus),
                        'tracking_message' => $data['tracking_message'] ?? null,
                        'description' => $data['tracking_message'] ?? 'Webhook received without status change.',
                        'occurred_at' => $data['updated_at'] ?? null,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            $errorMessage = $exception->getMessage();
        }

        if (! $errorMessage && $parcel && $order && $newStatus !== null && $changed) {
            $this->paymentAutomationService->autoConfirmIfEligible($order->loadMissing('payment'), $newStatus, [
                'parcel' => $parcel,
                'trigger_source' => \Khairulkabir\Steadfast\Services\PaymentAutomationService::SOURCE_WEBHOOK,
                'courier' => $courier,
                'status_changed' => true,
                'old_normalized_status' => $oldStatus,
                'raw_status' => $data['raw_status'] ?: $newStatus,
                'normalized_status' => $newStatus,
                'consignment_id' => $data['consignment_id'] ?? null,
                'dry_run' => (bool) (($payload['bdcm_dry_run'] ?? false) || ($payload['dry_run'] ?? false)),
            ]);

            // Auto-mark Botble shipment as delivered when courier confirms delivery.
            if ($newStatus === CourierStatusEnum::Delivered->value
                && ! (($payload['bdcm_dry_run'] ?? false) || ($payload['dry_run'] ?? false))
            ) {
                $this->markShipmentDelivered($order);
            }
        }

        return CourierWebhookLog::query()->create([
            'courier' => $courier,
            'event' => $data['event'] ?? null,
            'consignment_id' => $data['consignment_id'] ?? null,
            'merchant_order_id' => $data['merchant_order_id'] ?? null,
            'order_id' => $order?->getKey(),
            'steadfast_id' => $parcel?->getKey(),
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'tracking_message' => $data['tracking_message'] ?? null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sms_sent' => (bool) $smsLog,
            'sms_result' => $smsLog ? sprintf('%s #%s', $smsLog->status, $smsLog->getKey()) : null,
            'processed' => (bool) ($parcel && ! $errorMessage),
            'error_message' => $errorMessage ?: ($parcel ? null : 'Courier order not found.'),
            'courier_updated_at' => $data['updated_at'] ?? null,
        ]);
    }

    protected function markShipmentDelivered(Order $order): void
    {
        try {
            if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
                return;
            }

            if (! $this->paymentAutomationService->settings()->auto_shipment_on_delivered) {
                return;
            }

            $shipment = $order->shipment;

            if (! $shipment || ! $shipment->id || (string) $shipment->status === ShippingStatusEnum::DELIVERED) {
                return;
            }

            $previousShipment = $shipment->toArray();

            $shipment->status = ShippingStatusEnum::DELIVERED;
            $shipment->date_shipped = Carbon::now();
            $shipment->save();

            ShipmentHistory::query()->create([
                'action' => 'update_status',
                'description' => trans('plugins/ecommerce::shipping.changed_shipping_status', [
                    'status' => $shipment->status->label(),
                ]),
                'shipment_id' => $shipment->getKey(),
                'order_id' => $shipment->order_id,
                'user_id' => 0,
            ]);

            OrderHistory::query()->create([
                'action' => OrderHistoryActionEnum::UPDATE_SHIPPING_STATUS,
                'description' => trans('plugins/ecommerce::shipping.changed_shipping_status', [
                    'status' => $shipment->status->label(),
                ]),
                'order_id' => $shipment->order_id,
                'user_id' => 0,
            ]);

            OrderHelper::shippingStatusDelivered($shipment, new Request(), 0);

            event(new ShippingStatusChanged($shipment, $previousShipment));
        } catch (\Throwable $exception) {
            Log::warning('Auto shipment delivered failed: ' . $exception->getMessage(), [
                'order_id' => $order->getKey(),
            ]);
        }
    }

    protected function findParcel(string $courier, ?string $consignmentId, ?string $merchantOrderId): ?Steadfast
    {
        $query = Steadfast::query()->with('order');

        if ($consignmentId) {
            $parcel = (clone $query)
                ->where(function ($query) use ($consignmentId) {
                    $query
                        ->where('steadfast_consignment_id', $consignmentId)
                        ->orWhere('tracking_code', $consignmentId);
                })
                ->first();

            if ($parcel) {
                return $parcel;
            }
        }

        if (! $merchantOrderId) {
            return null;
        }

        $merchantOrderId = trim($merchantOrderId);
        $orderId = ltrim($merchantOrderId, '#');

        return Steadfast::query()
            ->with('order')
            ->where(function ($query) use ($orderId, $merchantOrderId) {
                if (is_numeric($orderId)) {
                    $query->where('order_id', (int) $orderId);
                }

                $query->orWhereHas('order', function ($query) use ($merchantOrderId, $orderId) {
                    $query
                        ->where('code', $merchantOrderId)
                        ->orWhere('code', '#' . $orderId)
                        ->orWhere('id', $orderId);
                });
            })
            ->where(function ($query) use ($courier) {
                $query->where('courier_driver', $courier);

                if ($courier === 'steadfast') {
                    $query->orWhereNull('courier_driver')->orWhere('courier_driver', '');
                }
            })
            ->first();
    }

    protected function normalizeSteadFastStatus(?string $status): string
    {
        if (empty($status)) {
            return CourierStatusEnum::Unknown->value;
        }

        // Delegate to the canonical mapper (same path as scheduled API sync).
        return $this->steadFastStatusMapper->map($status);
    }

    protected function normalizePathaoStatus(string $event, mixed $status = null): string
    {
        $event = str_replace('_', '-', strtolower(trim($event)));
        $status = str_replace([' ', '-'], '_', strtolower(trim((string) $status)));

        return match ($event) {
            'order.pickup-requested' => CourierStatusEnum::SentToCourier->value,
            'order.assigned-for-pickup' => CourierStatusEnum::PickupAssigned->value,
            'order.pickup' => CourierStatusEnum::Picked->value,
            'order.at-the-sorting-hub' => CourierStatusEnum::HubReceived->value,
            'order.in-transit' => CourierStatusEnum::InTransit->value,
            'order.received-at-last-mile-hub' => CourierStatusEnum::LastMileHub->value,
            'order.assigned-for-delivery' => CourierStatusEnum::OutForDelivery->value,
            'order.delivered' => CourierStatusEnum::Delivered->value,
            'order.partial-delivery' => CourierStatusEnum::PartialDelivered->value,
            'order.return', 'order.returned-to-merchant' => CourierStatusEnum::Returned->value,
            'order.delivery-failed' => CourierStatusEnum::Failed->value,
            'order.on-hold' => CourierStatusEnum::OnHold->value,
            default => match ($status) {
                'delivered' => CourierStatusEnum::Delivered->value,
                'partial_delivered' => CourierStatusEnum::PartialDelivered->value,
                'pending' => CourierStatusEnum::Pending->value,
                'cancelled', 'canceled' => CourierStatusEnum::Cancelled->value,
                'returned' => CourierStatusEnum::Returned->value,
                'in_transit' => CourierStatusEnum::InTransit->value,
                'picked', 'picked_up' => CourierStatusEnum::Picked->value,
                'out_for_delivery' => CourierStatusEnum::OutForDelivery->value,
                'on_hold', 'hold' => CourierStatusEnum::OnHold->value,
                'failed', 'delivery_failed' => CourierStatusEnum::Failed->value,
                'sent_to_courier', 'confirmed' => CourierStatusEnum::SentToCourier->value,
                default => CourierStatusEnum::Unknown->value,
            },
        };
    }

    protected function stringValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }

    protected function dateValue(mixed $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function maskSensitivePayload(array $payload): array
    {
        array_walk_recursive($payload, function (&$value, $key): void {
            if (preg_match('/secret|token|password|authorization|client_context|client_id/i', (string) $key)) {
                $value = '[redacted]';
            }
        });

        return $payload;
    }
}
