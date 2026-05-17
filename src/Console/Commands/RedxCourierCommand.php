<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\Ecommerce\Models\Order;
use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Henddler\SteadfastHenddler;
use Khairulkabir\Steadfast\Services\RedxApiService;

class RedxCourierCommand extends Command
{
    protected $signature = 'courier {action=create : create|track|info|areas|stores|charge} {--order=} {--tracking=} {--dry-run}';

    protected $description = 'Test RedX courier API actions for BD Courier Manager.';

    public function handle(RedxApiService $redxApiService, SteadfastHenddler $handler): int
    {
        $action = strtolower((string) $this->argument('action'));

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

    protected function create(RedxApiService $redxApiService, SteadfastHenddler $handler): int
    {
        $orderId = $this->option('order');

        if (! $orderId) {
            $this->error('Please pass --order=ID for RedX create testing.');

            return self::FAILURE;
        }

        $order = Order::query()->find($orderId);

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

    protected function redact(array $result): array
    {
        array_walk_recursive($result, function (&$value, $key): void {
            if (str_contains(strtolower((string) $key), 'token')) {
                $value = '[redacted]';
            }
        });

        return $result;
    }
}
