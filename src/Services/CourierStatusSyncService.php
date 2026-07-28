<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Models\Order;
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
        protected PaymentAutomationService $paymentAutomationService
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
            return [
                'ok' => true,
                'changed' => false,
                'old_status' => $oldRawStatus,
                'new_status' => $newRawStatus,
                'message' => 'Skipped unknown courier status to preserve current status.',
                'response' => $response,
            ];
        }

        $oldNormalizedStatus = $parcel->courier_status ?: $this->statusMapper->map($oldRawStatus);
        $newNormalizedStatus = (string) ($response['delivery_status'] ?? '') ?: $this->statusMapper->map($newRawStatus);
        $changed = $oldNormalizedStatus !== $newNormalizedStatus;

        $parcel->raw_courier_status = $newRawStatus;
        $parcel->courier_status = $newNormalizedStatus;
        $parcel->stdf_delivery_status = $newNormalizedStatus;
        $parcel->save();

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

    protected function shouldSkipUnknownDowngrade(?string $oldRawStatus, string $newRawStatus): bool
    {
        $oldStatus = strtolower(trim((string) $oldRawStatus));
        $newStatus = strtolower(trim($newRawStatus));

        return $newStatus === 'unknown' && ! in_array($oldStatus, ['', 'unknown', 'pending'], true);
    }
}
