<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Enums\OrderHistoryActionEnum;
use Botble\Ecommerce\Enums\ShippingStatusEnum;
use Botble\Ecommerce\Events\ShippingStatusChanged;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderHistory;
use Botble\Ecommerce\Models\ShipmentHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;

/**
 * The single place that marks a Botble shipment DELIVERED and fires ShippingStatusChanged -- the one event the
 * native customer "your order has been delivered" email and the admin "order completed" notification depend on.
 * Extracted from CourierWebhookProcessor (the real-time webhook path, which already had this exactly right) so
 * the scheduled/polling sync path (CourierStatusSyncService) can trigger the same behavior instead of only ever
 * updating the steadfasts table. Both callers share this one implementation -- there is no second copy.
 */
class ShipmentDeliveryService
{
    public function __construct(
        protected PaymentAutomationService $paymentAutomationService
    ) {
    }

    public function markDelivered(Order $order): void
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
}
