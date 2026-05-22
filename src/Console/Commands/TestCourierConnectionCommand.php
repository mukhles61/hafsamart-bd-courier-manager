<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeCourierService;

class TestCourierConnectionCommand extends Command
{
    protected $signature = 'courier:test-connection {courier : Courier code, e.g. carrybee} {--debug : Show endpoint, masked headers, and response details}';

    protected $description = 'Test a courier API connection without exposing secrets.';

    public function handle(CarryBeeCourierService $carryBeeService): int
    {
        $courier = strtolower((string) $this->argument('courier'));

        if ($courier !== 'carrybee') {
            $this->error('Only carrybee is supported by this command right now.');

            return self::FAILURE;
        }

        $result = $carryBeeService->testConnection((bool) $this->option('debug'));
        $this->line(json_encode($this->redact($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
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
