<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\Ecommerce\Models\Order;
use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\CourierTimelineService;

class TestCourierTimelineCommand extends Command
{
    protected $signature = 'courier:test-timeline {--order=} {--status=delivered}';

    protected $description = 'Create and display a local courier timeline event for testing.';

    public function handle(CourierTimelineService $timelineService): int
    {
        if (! app()->environment('local')) {
            $this->error('This command can only run when APP_ENV=local.');

            return self::FAILURE;
        }

        $orderId = $this->option('order');

        if (! $orderId) {
            $this->error('Please pass --order=ID.');

            return self::FAILURE;
        }

        $order = Order::query()->find($orderId);

        if (! $order) {
            $this->error("Order {$orderId} was not found.");

            return self::FAILURE;
        }

        $parcel = Steadfast::query()->firstOrCreate(
            ['order_id' => $order->getKey()],
            [
                'courier_driver' => 'steadfast',
                'courier_status' => CourierStatusEnum::SentToCourier->value,
                'stdf_delivery_status' => CourierStatusEnum::SentToCourier->value,
                'steadfast_is_sent' => true,
                'steadfast_consignment_id' => 'LOCAL-' . $order->getKey(),
                'tracking_code' => 'LOCAL-' . $order->getKey(),
            ]
        );

        $status = (string) $this->option('status');
        $log = $timelineService->recordStatusChange($parcel, $parcel->courier_status, $status, [
            'source' => 'dry_run',
            'raw_status' => $status,
            'description' => 'Local timeline test event.',
            'payload' => ['command' => 'courier:test-timeline', 'order_id' => $order->getKey()],
        ]);

        $this->table(['Field', 'Value'], [
            ['Order ID', $order->getKey()],
            ['Order Code', $order->code],
            ['Timeline Log ID', $log?->getKey() ?: 'duplicate/skipped'],
            ['Status', $status],
        ]);

        return self::SUCCESS;
    }
}
