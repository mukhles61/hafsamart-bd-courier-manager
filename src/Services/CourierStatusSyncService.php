<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Models\Order;
use Illuminate\Support\Facades\DB;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;

class CourierStatusSyncService
{
    public function __construct(
        protected CourierManager $courierManager,
        protected CourierStatusSmsService $statusSmsService,
        protected CourierTimelineService $timelineService,
        protected SteadFastStatusMapper $statusMapper,
        protected PaymentAutomationService $paymentAutomationService,
        protected ShipmentDeliveryService $shipmentDeliveryService
    ) {
    }

    public function syncParcel(Steadfast $parcel, bool $sendSms = true, string $triggerSource = PaymentAutomationService::SOURCE_MANUAL_SYNC): array
    {
        if (! $parcel->steadfast_consignment_id) {
            return [
                'ok' => false,
                'changed' => false,
                'message' => 'No consignment ID found.',
            ];
        }

        if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return [
                'ok' => false,
                'changed' => false,
                'message' => 'License inactive -- courier status sync is paused.',
            ];
        }

        $driver = $parcel->courier_driver ?: 'steadfast';

        try {
            $response = $this->courierManager->checkDeliveryStatusByConsignmentId($parcel->steadfast_consignment_id, $driver);
        } catch (\InvalidArgumentException $exception) {
            return [
                'ok' => false,
                'changed' => false,
                'message' => $exception->getMessage(),
            ];
        }

        if ((int) ($response['status'] ?? 0) !== 200 || ! isset($response['delivery_status'])) {
            return [
                'ok' => false,
                'changed' => false,
                'message' => $response['message'] ?? 'Courier status response is invalid.',
                'response' => $response,
            ];
        }

        $oldRawStatus = $parcel->raw_courier_status ?: $parcel->stdf_delivery_status;
        $newRawStatus = (string) ($response['raw_delivery_status'] ?? $response['delivery_status']);

        if ($this->shouldSkipUnknownDowngrade($oldRawStatus, $newRawStatus)) {
            // The API call itself succeeded (we just chose not to apply its value), so this parcel has
            // genuinely been checked -- advance the sync cursor or it would keep re-winning the batch.
            $this->markSynced($parcel);

            return [
                'ok' => true,
                'changed' => false,
                'old_status' => $oldRawStatus,
                'new_status' => $newRawStatus,
                'message' => 'Skipped unknown courier status to preserve current status.',
                'response' => $response,
            ];
        }

        // Always resolve the normalized status through the mapper. $response['delivery_status'] is Steadfast's
        // own raw API vocabulary (e.g. 'delivered_approval_pending'), not a pre-normalized value -- trusting it
        // verbatim bypassed the mapper's existing alias for that exact case, so such parcels were written with
        // an unrecognized courier_status and payment automation's strict 'delivered' check never matched.
        $oldNormalizedStatus = $parcel->courier_status ?: $this->statusMapper->map($oldRawStatus);
        $newNormalizedStatus = $this->statusMapper->map($newRawStatus);
        $changed = $oldNormalizedStatus !== $newNormalizedStatus;

        $parcel->raw_courier_status = $newRawStatus;
        $parcel->courier_status = $newNormalizedStatus;
        $parcel->stdf_delivery_status = $newNormalizedStatus;
        $parcel->save();

        // A successful check always advances the sync cursor, even when the status did not change -- this is
        // what the scheduler's batch selection orders by, so an unchanged (e.g. long-delivered) parcel stops
        // permanently winning every batch. Done as a plain column update (not $parcel->save()) so it never
        // touches updated_at, which keeps meaning "last real status change" as it always has.
        $this->markSynced($parcel);

        $smsLogId = null;

        if ($changed && $sendSms) {
            $order = Order::query()->find($parcel->order_id);

            if ($order) {
                $this->timelineService->recordApiSyncEvent($parcel, $response, [
                    'normalized_status' => $newNormalizedStatus,
                    'raw_status' => $newRawStatus,
                    'description' => 'Courier status changed during scheduled/API sync.',
                ]);

                $smsLog = $this->statusSmsService->sendForStatus($order, $parcel, $newNormalizedStatus, $newRawStatus);
                $smsLogId = $smsLog?->getKey();
            }
        } elseif ($changed) {
            $this->timelineService->recordApiSyncEvent($parcel, $response, [
                'normalized_status' => $newNormalizedStatus,
                'raw_status' => $newRawStatus,
                'description' => 'Courier status changed during scheduled/API sync.',
            ]);
        }

        if ($changed) {
            $order = isset($order) && $order ? $order : Order::query()->with('payment')->find($parcel->order_id);

            if ($order) {
                $this->paymentAutomationService->autoConfirmIfEligible($order, $newNormalizedStatus, [
                    'parcel' => $parcel,
                    'trigger_source' => $triggerSource,
                    'courier' => $driver,
                    'status_changed' => true,
                    'old_normalized_status' => $oldNormalizedStatus,
                    'raw_status' => $newRawStatus,
                    'normalized_status' => $newNormalizedStatus,
                ]);

                // Mirrors the webhook path (CourierWebhookProcessor): a courier-confirmed delivery must also
                // mark the Botble shipment delivered and fire ShippingStatusChanged, or the native customer
                // "your order has been delivered" email and the admin "order completed" notification never
                // fire for parcels that only ever reach 'delivered' via the scheduled/polling sync. Same
                // shared implementation as the webhook path -- idempotent (no-ops if already DELIVERED) and
                // gated by the same auto_shipment_on_delivered setting.
                if ($newNormalizedStatus === CourierStatusEnum::Delivered->value) {
                    $this->shipmentDeliveryService->markDelivered($order);
                }
            }
        }

        return [
            'ok' => true,
            'changed' => $changed,
            'old_status' => $oldRawStatus,
            'new_status' => $newRawStatus,
            'old_normalized_status' => $oldNormalizedStatus,
            'new_normalized_status' => $newNormalizedStatus,
            'sms_log_id' => $smsLogId,
            'response' => $response,
        ];
    }

    /**
     * Advance the scheduler's sync cursor for this parcel. Deliberately a raw column update (not through the
     * Eloquent model instance) so it never marks the model dirty for updated_at -- only real status changes
     * (via $parcel->save() above) should move that column.
     */
    protected function markSynced(Steadfast $parcel): void
    {
        // A plain query-builder update (not Steadfast::query(), which is an Eloquent builder and would still
        // auto-touch updated_at on every mass update in Laravel 8+) -- this is the only way to move
        // last_synced_at without moving updated_at along with it.
        DB::table('steadfasts')->where('id', $parcel->getKey())->update(['last_synced_at' => now()]);
    }

    protected function shouldSkipUnknownDowngrade(?string $oldRawStatus, string $newRawStatus): bool
    {
        $oldStatus = strtolower(trim((string) $oldRawStatus));
        $newStatus = strtolower(trim($newRawStatus));

        return $newStatus === 'unknown' && ! in_array($oldStatus, ['', 'unknown', 'pending'], true);
    }
}
