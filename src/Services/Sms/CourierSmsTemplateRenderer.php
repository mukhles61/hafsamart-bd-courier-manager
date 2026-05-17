<?php

namespace Khairulkabir\Steadfast\Services\Sms;

use Botble\Ecommerce\Models\Order;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Support\OrderContact;

class CourierSmsTemplateRenderer
{
    public const VARIABLES = [
        'order_id',
        'customer_name',
        'phone',
        'courier_name',
        'tracking_id',
        'shipping_status',
        'shop_name',
    ];

    public function render(CourierSmsTemplate|string $template, array $variables): string
    {
        $message = $template instanceof CourierSmsTemplate ? $template->message : $template;

        $replacements = [];

        foreach (self::VARIABLES as $key) {
            $replacements['{' . $key . '}'] = (string) ($variables[$key] ?? '');
        }

        return trim(strtr($message, $replacements));
    }

    public function variablesForOrder(
        Order $order,
        ?Steadfast $parcel = null,
        ?string $status = null,
        ?string $courierName = 'SteadFast'
    ): array {
        return [
            'order_id' => (string) $order->code,
            'customer_name' => OrderContact::name($order),
            'phone' => (string) (OrderContact::phone($order) ?: ''),
            'courier_name' => (string) ($courierName ?: 'SteadFast'),
            'tracking_id' => (string) ($parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: ''),
            'shipping_status' => (string) ($status ?: $parcel?->courier_status ?: $parcel?->stdf_delivery_status ?: $order->status),
            'shop_name' => (string) (get_ecommerce_setting('store_name') ?: setting('admin_title') ?: config('app.name')),
        ];
    }

    public function renderForOrder(
        CourierSmsTemplate $template,
        Order $order,
        ?Steadfast $parcel = null,
        ?string $status = null,
        ?string $courierName = 'SteadFast'
    ): string {
        return $this->render($template, $this->variablesForOrder($order, $parcel, $status, $courierName));
    }
}
