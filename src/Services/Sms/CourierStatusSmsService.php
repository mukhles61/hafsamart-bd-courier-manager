<?php

namespace Khairulkabir\Steadfast\Services\Sms;

use Botble\Ecommerce\Models\Order;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Support\OrderContact;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;

class CourierStatusSmsService
{
    public function __construct(
        protected CourierSmsTemplateRenderer $renderer,
        protected SmsGatewayBridge $bridge,
        protected SteadFastStatusMapper $statusMapper
    ) {
    }

    public function sendForRawStatus(Order $order, Steadfast $parcel, ?string $rawStatus): ?CourierSmsLog
    {
        return $this->sendForStatus($order, $parcel, $this->statusMapper->normalize($rawStatus), $rawStatus);
    }

    public function sendForStatus(
        Order $order,
        Steadfast $parcel,
        CourierStatusEnum|string $status,
        ?string $rawStatus = null,
        bool $force = false
    ): ?CourierSmsLog {
        $statusKey = $status instanceof CourierStatusEnum ? $status->value : $status;

        $template = CourierSmsTemplate::query()
            ->where('status_key', $statusKey)
            ->first();

        if (! $template || ! $template->is_enabled) {
            return null;
        }

        if (! $force && $template->send_once && $this->alreadySent($order, $template, $statusKey)) {
            return null;
        }

        $phone = OrderContact::phone($order);

        if (! $phone) {
            return CourierSmsLog::query()->create([
                'order_id' => $order->getKey(),
                'steadfast_id' => $parcel->getKey(),
                'template_id' => $template->getKey(),
                'status_key' => $statusKey,
                'phone' => '',
                'message' => '',
                'status' => 'failed',
                'response' => 'Customer phone number is missing.',
            ]);
        }

        $courierName = match ($parcel->courier_driver) {
            'pathao' => 'Pathao',
            'redx' => 'RedX',
            'ecourier' => 'eCourier',
            default => 'SteadFast',
        };

        $message = $this->renderer->renderForOrder(
            template: $template,
            order: $order,
            parcel: $parcel,
            status: $rawStatus ?: $statusKey,
            courierName: $courierName
        );

        return $this->bridge->sendRaw(
            phone: $phone,
            message: $message,
            template: $template,
            parcel: $parcel,
            statusKey: $statusKey
        );
    }

    protected function alreadySent(Order $order, CourierSmsTemplate $template, string $statusKey): bool
    {
        return CourierSmsLog::query()
            ->where('order_id', $order->getKey())
            ->where('template_id', $template->getKey())
            ->where('status_key', $statusKey)
            ->whereIn('status', ['pending', 'queued', 'sent', 'delivered', 'skipped'])
            ->exists();
    }
}
