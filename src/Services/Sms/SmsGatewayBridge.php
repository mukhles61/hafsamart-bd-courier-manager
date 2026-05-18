<?php

namespace Khairulkabir\Steadfast\Services\Sms;

use Botble\SmsGateways\Models\SmsDeliveryLog;
use Botble\SmsGateways\Services\SmsDispatcher;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Models\Steadfast;

class SmsGatewayBridge
{
    protected int $sendDelaySeconds = 35;

    public function isAvailable(): bool
    {
        return class_exists(SmsDispatcher::class) && is_plugin_active('sms-gateways');
    }

    public function sendRaw(
        string $phone,
        string $message,
        ?CourierSmsTemplate $template = null,
        ?Steadfast $parcel = null,
        ?string $statusKey = null,
        bool $respectThrottle = true
    ): CourierSmsLog {
        $log = CourierSmsLog::query()->create([
            'order_id' => $parcel?->order_id,
            'steadfast_id' => $parcel?->getKey(),
            'template_id' => $template?->getKey(),
            'status_key' => $statusKey ?: $template?->status_key,
            'phone' => $phone,
            'message' => $message,
            'status' => 'pending',
        ]);

        if (! $this->isAvailable()) {
            $log->update([
                'status' => 'failed',
                'response' => 'SMS Gateways plugin is not active.',
            ]);

            return $log;
        }

        try {
            if ($respectThrottle) {
                $this->waitForSmsThrottle($log);
            }

            $deliveryLog = app(SmsDispatcher::class)->dispatchRaw($phone, $message);

            $log->update([
                'status' => $deliveryLog instanceof SmsDeliveryLog ? 'queued' : 'failed',
                'sms_gateways_log_id' => $deliveryLog?->getKey(),
                'response' => json_encode([
                    'sms_gateways_log_id' => $deliveryLog?->getKey(),
                    'sms_gateways_status' => $deliveryLog?->status?->value ?? null,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
        } catch (\Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'response' => $exception->getMessage(),
            ]);
        }

        return $log;
    }

    protected function waitForSmsThrottle(CourierSmsLog $currentLog): void
    {
        $previousLog = CourierSmsLog::query()
            ->whereKeyNot($currentLog->getKey())
            ->whereIn('status', ['pending', 'queued', 'sent', 'delivered'])
            ->latest('created_at')
            ->first();

        if (! $previousLog?->created_at) {
            return;
        }

        $elapsedSeconds = max(0, now()->getTimestamp() - $previousLog->created_at->getTimestamp());
        $waitSeconds = min($this->sendDelaySeconds, $this->sendDelaySeconds - $elapsedSeconds);

        if ($waitSeconds > 0) {
            sleep($waitSeconds);
        }
    }
}
