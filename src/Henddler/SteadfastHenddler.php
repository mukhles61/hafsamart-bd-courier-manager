<?php

namespace Khairulkabir\Steadfast\Henddler;

use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Models\Steadfast;
use Botble\Ecommerce\Models\Order;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Services\CourierManager;
use Khairulkabir\Steadfast\Services\CourierTimelineService;
use Khairulkabir\Steadfast\Services\Sms\CourierStatusSmsService;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class SteadfastHenddler
{
    protected $courierManager;
    protected $statusSmsService;
    protected $timelineService;

    public function __construct(
        CourierManager $courierManager,
        CourierStatusSmsService $statusSmsService,
        CourierTimelineService $timelineService
    )
    {
        $this->courierManager = $courierManager;
        $this->statusSmsService = $statusSmsService;
        $this->timelineService = $timelineService;
    }

    public function placeOrder($ids, $amounts, ?string $courier = null)
    {
        if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return [
                'status' => false,
                'message' => 'License required. Activate BD Courier Manager at Admin -> BD Courier Manager -> License & Updates before sending orders to a courier.',
            ];
        }

        $response = null;
        $allSuccessful = true;
        $errorMessages = [];
        $courier = $courier ?: 'steadfast';

        try {
            if (is_array($ids)) {
                foreach ($ids as $key => $id) {
                    if (!is_array($amounts) || !array_key_exists($key, $amounts)) {
                        $allSuccessful = false;
                        $errorMessages[] = "Missing amount for order ID: {$id}.";
                        continue;
                    }

                    $order = Order::find($id);

                    if ($order) {
                        $data = $this->filterData($order, $amounts[$key]);
                        $response = $this->courierManager->placeOrder($data, $courier);
                        $isSuccessful = $this->handleSingleResponse($order, $response, $errorMessages, $courier);
                        $allSuccessful = $allSuccessful && $isSuccessful;
                    } else {
                        $allSuccessful = false;
                        $errorMessages[] = "Order with ID: {$id} not found.";
                    }
                }
            } else {
                $order = Order::find($ids);

                if ($order) {
                    $data = $this->filterData($order, $amounts);
                    $response = $this->courierManager->placeOrder($data, $courier);
                    $allSuccessful = $this->handleSingleResponse($order, $response, $errorMessages, $courier);
                } else {
                    throw new \Exception("Order with ID: $ids not found.");
                }
            }

            $courierName = $this->courierManager->driver($courier)->name();

            if ($allSuccessful) {
                return ['status' => true, 'message' => "All orders were successfully sent to {$courierName}"];
            }

            return ['status' => false, 'message' => 'please see the error. Some orders failed to send : ' . implode(', ', $errorMessages)];
        } catch (\Exception $e) {
            return ['status' => false, 'message' => 'An error occurred: ' . $e->getMessage()];
        }
    }

    /**
     * Filters the data for the order to the desired format, including the custom amount.
     *
     * @param Order $order
     * @param float $amount
     * @return array
     */
    public function filterData($order, $amount): array
    {
        $orderCode = str_replace('#', '', $order->code);
        $codAmount = is_numeric($amount) ? (float)$amount : floatval(preg_replace('/[^0-9.]/', '', $amount));
        // Note sent to the courier: the dedicated admin "courier note" wins;
        // otherwise fall back to the legacy Order Information note ($order->
        // description) so existing orders are unaffected; otherwise a neutral
        // placeholder. The admin note (steadfast_order_admin_note) is never
        // consulted here -- it must not leave the admin. Whole thing is still
        // gated on the driver actually accepting a note field.
        $courierNote = steadfast_order_courier_note($order);
        $note = $this->courierManager->notesEnabled()
            ? ($courierNote ?: ($order->description ?: 'No special instructions'))
            : 'No special instructions';
        return [
            'invoice' => $orderCode,
            'recipient_name' => $order->shippingAddress->name,
            'recipient_phone' => PhoneNumber::normalize($order->shippingAddress->phone),
            // SPC stores the delivery-fee ZONE label (e.g. "Inside Dhaka" /
            // "ঢাকার ভেতরে") in the city/state fields. That is not a real city or
            // area and never matches a courier's location (Pathao/RedX expect real
            // city/zone/area IDs or names), so leave city/zone empty rather than
            // send a wrong value. The real destination is the free-text address —
            // which is all Steadfast needs and the safest source for the others.
            'recipient_city_name' => '',
            'recipient_zone_name' => '',
            'recipient_area_name' => (string) ($order->shippingAddress->address ?: ''),
            'recipient_address' => (string) ($order->shippingAddress->address ?: ''),
            'cod_amount' => $codAmount, // Use the provided amount instead of $order->amount
            'note' =>  $note,
        ];
    }

    /**
     * Handles the response for a single order.
     *
     * @param array $response
     * @param array &$errorMessages
     * @return bool
     */
    public function handleSingleResponse($order, $response, &$errorMessages, ?string $courier = null): bool
    {
        $courier = $courier ?: 'steadfast';
        $courierName = $this->courierManager->driver($courier)->name();

        try {
            if (!is_array($response)) {
                $message = "{$courierName} returned an invalid response.";
                $this->storeOrderError($order, $message, $response);
                $errorMessages[] = $message;

                return false;
            }

            $status = (int) ($response['status'] ?? 0);
            $consignment = $response['consignment'] ?? null;

            if ($status === 200 && is_array($consignment)) {
                $invoice = $consignment['invoice'] ?? null;
                $trackingCode = $consignment['tracking_code'] ?? null;
                $consignmentId = $consignment['consignment_id'] ?? null;
                $codAmount = $consignment['cod_amount'] ?? null;

                if (!$invoice || !$trackingCode || !$consignmentId) {
                    $message = 'Steadfast create-order response is missing consignment details.';
                    $this->storeOrderError($order, $message, $response);
                    $errorMessages[] = $message;

                    return false;
                }

                $deliveryStatus = $response['delivery_status'] ?? null;

                if (! $deliveryStatus && $this->courierManager->driver($courier)->supports('tracking')) {
                    $deliveryStatusResponse = $this->courierManager->checkDeliveryStatusByInvoiceId($invoice, $courier);
                    $deliveryStatus = is_array($deliveryStatusResponse)
                        ? ($deliveryStatusResponse['delivery_status'] ?? null)
                        : null;
                }

                if (!$deliveryStatus) {
                    $deliveryStatus = 'unknown';
                }

                $existingParcel = Steadfast::query()->where('order_id', $order->id)->first();

                $parcel = Steadfast::updateOrCreate(
                    ['order_id' => $order->id],
                    [
                        'stdf_delivery_status' => CourierStatusEnum::SentToCourier->value,
                        'raw_courier_status' => $deliveryStatus,
                        'courier_status' => CourierStatusEnum::SentToCourier->value,
                        'tracking_code' => $trackingCode,
                        'steadfast_consignment_id' => $consignmentId,
                        'steadfast_is_sent' => 1,
                        'courier_driver' => $courier,
                        'steadfast_amount' => $codAmount,
                        'error' => '',
                    ]
                );

                if (! $existingParcel?->steadfast_is_sent) {
                    $this->timelineService->recordStatusChange($parcel, $existingParcel?->courier_status, CourierStatusEnum::SentToCourier, [
                        'source' => 'system',
                        'raw_status' => $deliveryStatus,
                        'description' => 'Parcel created successfully with courier.',
                        'payload' => $response,
                    ]);

                    $this->statusSmsService->sendForStatus($order, $parcel, CourierStatusEnum::SentToCourier, 'sent_to_courier');
                }

                $shipment = $order->shipment;

                if ($shipment) {
                    $shipment->tracking_id = $trackingCode;
                    $shipment->shipping_company_name = $courierName;
                    $shipment->tracking_link = $courier === 'steadfast' ? 'https://steadfast.com.bd/tracking' : null;
                    $shipment->save();
                }

                return true;
            }

            $message = $response['message'] ?? "{$courierName} rejected the order.";
            $this->storeOrderError($order, $message, $response);
            $errorMessages[] = $message;

            return false;
        } catch (\Exception $e) {
            $this->storeOrderError($order, $e->getMessage(), $response);
            $errorMessages[] = $e->getMessage();

            return false;
        }
    }

    protected function storeOrderError(Order $order, string $message, $payload = null): void
    {
        $errorPayload = [
            'message' => $message,
            'response' => $payload,
        ];

        Steadfast::updateOrCreate(
            ['order_id' => $order->id],
            [
                'stdf_delivery_status' => 'error',
                'raw_courier_status' => 'error',
                'courier_status' => CourierStatusEnum::Failed->value,
                'steadfast_is_sent' => 0,
                'error' => json_encode($errorPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]
        );
    }

    /**
     * Handles the response for bulk orders.
     *
     * @param array $response
     * @param array &$errorMessages
     * @return bool
     */
}
