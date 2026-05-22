<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\Ecommerce\Models\Order;
use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Henddler\SteadfastHenddler;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeCourierService;
use Khairulkabir\Steadfast\Services\RedxApiService;

class RedxCourierCommand extends Command
{
    protected $signature = 'courier {action=create : create|track|info|areas|stores|charge} {--order=} {--courier=redx : redx|carrybee} {--tracking=} {--dry-run}';

    protected $description = 'Test courier API actions for BD Courier Manager.';

    public function handle(RedxApiService $redxApiService, CarryBeeCourierService $carryBeeService, SteadfastHenddler $handler): int
    {
        $action = strtolower((string) $this->argument('action'));
        $courier = strtolower((string) $this->option('courier'));

        if ($courier === 'carrybee') {
            return $this->carrybee($action, $carryBeeService, $handler);
        }

        if ($courier !== 'redx') {
            $this->error('Courier must be redx or carrybee.');

            return self::FAILURE;
        }

        if ($action === 'create') {
            return $this->create($redxApiService, $handler);
        }

        $tracking = (string) $this->option('tracking');

        $result = match ($action) {
            'track' => $tracking ? $redxApiService->trackParcel($tracking) : $this->missingTracking(),
            'info' => $tracking ? $redxApiService->getParcelInfo($tracking) : $this->missingTracking(),
            'areas' => $redxApiService->getAreas(),
            'stores' => $redxApiService->getPickupStores(),
            'charge' => $redxApiService->calculateCharge([]),
            default => ['ok' => false, 'message' => 'Unknown action. Use create, track, info, areas, stores, or charge.'],
        };

        $this->line(json_encode($this->redact($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }

    protected function carrybee(string $action, CarryBeeCourierService $carryBeeService, SteadfastHenddler $handler): int
    {
        if ($action === 'create') {
            return $this->createCarryBee($carryBeeService, $handler);
        }

        if ($action === 'track') {
            $tracking = (string) $this->option('tracking');

            if (! $tracking) {
                $this->error('Please pass --tracking=TRACKING_ID.');

                return self::FAILURE;
            }

            $result = $carryBeeService->checkDeliveryStatus($tracking);
            $this->line(json_encode($this->redact($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
        }

        $this->error('CarryBee supports create and track actions.');

        return self::FAILURE;
    }

    protected function createCarryBee(CarryBeeCourierService $carryBeeService, SteadfastHenddler $handler): int
    {
        $orderId = $this->option('order');

        if (! $orderId) {
            $this->error('Please pass --order=ID for CarryBee create testing.');

            return self::FAILURE;
        }

        $order = $this->findOrder($orderId);

        if (! $order) {
            $this->error("Order {$orderId} was not found.");

            return self::FAILURE;
        }

        $data = $handler->filterData($order, $order->amount);

        if ($this->option('dry-run')) {
            $prepared = $carryBeeService->prepareCreatePayload($data);
            $debug = $carryBeeService->debugRequest('create', $prepared['payload']);
            $debug['address_resolution'] = $prepared['address_resolution'];

            $this->info('Dry run only. No CarryBee API call will be made.');
            $this->line(json_encode($this->redact($debug), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $result = $carryBeeService->placeOrder($data);
        $this->line(json_encode($this->redact($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }

    protected function create(RedxApiService $redxApiService, SteadfastHenddler $handler): int
    {
        $orderId = $this->option('order');

        if (! $orderId) {
            $this->error('Please pass --order=ID for RedX create testing.');

            return self::FAILURE;
        }

        $order = $this->findOrder($orderId);

        if (! $order) {
            $this->error("Order {$orderId} was not found.");

            return self::FAILURE;
        }

        $data = $handler->filterData($order, $order->amount);

        if ($this->option('dry-run')) {
            $this->info('Dry run only. No RedX API call will be made.');
            $this->line(json_encode($redxApiService->payload($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $result = $redxApiService->placeOrder($data);
        $this->line(json_encode($this->redact($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }

    protected function missingTracking(): array
    {
        return ['ok' => false, 'message' => 'Please pass --tracking=TRACKING_ID.'];
    }

    protected function findOrder(string|int $orderId): ?Order
    {
        $orderId = trim((string) $orderId);

        return Order::query()->find($orderId)
            ?: Order::query()->where('code', $orderId)->first()
            ?: Order::query()->where('code', '#' . ltrim($orderId, '#'))->first();
    }

    protected function redact(array $result): array
    {
        array_walk_recursive($result, function (&$value, $key): void {
            if (preg_match('/token|secret|password|context|client_id/i', (string) $key)) {
                $value = '[redacted]';
            }
        });

        return $result;
    }
}
