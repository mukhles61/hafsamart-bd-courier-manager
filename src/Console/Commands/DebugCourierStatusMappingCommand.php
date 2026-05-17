<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;

class DebugCourierStatusMappingCommand extends Command
{
    protected $signature = 'courier:debug-status-mapping {statuses?* : Raw SteadFast statuses to test}';

    protected $description = 'Debug SteadFast raw status to normalized courier status mapping.';

    public function handle(SteadFastStatusMapper $mapper): int
    {
        $statuses = $this->argument('statuses') ?: [
            'pending',
            'confirmed',
            'processing',
            'sent_to_courier',
            'consignment_created',
            'delivered',
            'partial_delivered',
            'cancelled',
            'unknown',
            'error',
            'picked_up',
            'in_transit',
            'out_for_delivery',
            'returned',
            'hold',
        ];

        $rows = [];

        foreach ($statuses as $status) {
            $normalized = $mapper->normalize($status);

            $rows[] = [
                'raw' => $status,
                'normalized' => $normalized->value,
                'label' => $normalized->label(),
            ];
        }

        $this->table(['Raw Status', 'Normalized Status', 'Label'], $rows);

        return self::SUCCESS;
    }
}
