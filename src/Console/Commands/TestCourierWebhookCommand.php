<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Models\CourierWebhookLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Webhooks\CourierWebhookProcessor;

class TestCourierWebhookCommand extends Command
{
    protected $signature = 'courier:test-webhook
        {courier : steadfast, pathao, redx, or carrybee}
        {--order= : Ecommerce order ID to use}
        {--status= : Raw/event status to simulate}';

    protected $description = 'Simulate a courier webhook payload, status mapping, SMS trigger, and webhook logging.';

    public function handle(CourierWebhookProcessor $processor): int
    {
        if (app()->environment('production')) {
            $this->error('This test command is disabled in production.');

            return self::FAILURE;
        }

        $courier = strtolower((string) $this->argument('courier'));

        if (! in_array($courier, ['steadfast', 'pathao', 'redx', 'carrybee'], true)) {
            $this->error('Courier must be steadfast, pathao, redx, or carrybee.');

            return self::FAILURE;
        }

        $parcel = Steadfast::query()
            ->when($this->option('order'), fn ($query, $orderId) => $query->where('order_id', $orderId))
            ->where('steadfast_is_sent', true)
            ->whereNotNull('steadfast_consignment_id')
            ->latest('id')
            ->first();

        if (! $parcel) {
            $this->error('No sent courier order found for webhook testing.');

            return self::FAILURE;
        }

        $payload = match ($courier) {
            'pathao' => $this->pathaoPayload($parcel),
            'redx' => $this->redxPayload($parcel),
            'carrybee' => $this->carrybeePayload($parcel),
            default => $this->steadfastPayload($parcel),
        };
        $payload['bdcm_dry_run'] = true;

        $log = match ($courier) {
            'pathao' => $processor->processPathao($payload),
            'redx' => $processor->processRedx($payload),
            'carrybee' => $processor->processCarryBee($payload),
            default => $processor->processSteadFast($payload),
        };

        $this->table(['Field', 'Value'], [
            ['Webhook Log ID', $log->getKey()],
            ['Courier', $log->courier],
            ['Event', $log->event],
            ['Order ID', $log->order_id ?: '-'],
            ['Consignment', $log->consignment_id ?: '-'],
            ['Old Status', $log->old_status ?: '-'],
            ['New Status', $log->new_status ?: '-'],
            ['Processed', $log->processed ? 'yes' : 'no'],
            ['SMS Sent', $log->sms_sent ? 'yes' : 'no'],
            ['SMS Result', $log->sms_result ?: '-'],
            ['Error', $log->error_message ?: '-'],
        ]);

        $this->info('Webhook test completed.');

        return $log->processed ? self::SUCCESS : self::FAILURE;
    }

    protected function steadfastPayload(Steadfast $parcel): array
    {
        return [
            'notification_type' => 'delivery_status',
            'consignment_id' => $parcel->steadfast_consignment_id,
            'invoice' => '#' . $parcel->order_id,
            'cod_amount' => (float) $parcel->steadfast_amount,
            'status' => $this->option('status') ?: 'Delivered',
            'delivery_charge' => 0,
            'tracking_message' => 'Local test webhook from BD Courier Manager.',
            'updated_at' => now()->toDateTimeString(),
        ];
    }

    protected function pathaoPayload(Steadfast $parcel): array
    {
        return [
            'event' => $this->option('status') ?: 'order.delivered',
            'consignment_id' => $parcel->steadfast_consignment_id,
            'merchant_order_id' => '#' . $parcel->order_id,
            'tracking_message' => 'Local Pathao test webhook from BD Courier Manager.',
            'updated_at' => now()->toDateTimeString(),
            'data' => [
                'consignment_id' => $parcel->steadfast_consignment_id,
                'merchant_order_id' => '#' . $parcel->order_id,
            ],
        ];
    }

    protected function redxPayload(Steadfast $parcel): array
    {
        return [
            'tracking_number' => $parcel->steadfast_consignment_id,
            'timestamp' => now()->toDateTimeString(),
            'status' => $this->option('status') ?: 'delivered',
            'message_en' => 'Local RedX test webhook from BD Courier Manager.',
            'message_bn' => '',
            'invoice_number' => '#' . $parcel->order_id,
            'delivery_type' => 'regular',
        ];
    }

    protected function carrybeePayload(Steadfast $parcel): array
    {
        $status = $this->option('status') ?: 'Delivered';

        return [
            'event' => $status,
            'tracking_id' => $parcel->steadfast_consignment_id,
            'merchant_order_id' => '#' . $parcel->order_id,
            'message' => 'Local CarryBee test webhook from BD Courier Manager.',
            'updated_at' => now()->toDateTimeString(),
            'data' => [
                'tracking_id' => $parcel->steadfast_consignment_id,
                'merchant_order_id' => '#' . $parcel->order_id,
                'status' => $status,
            ],
        ];
    }
}
