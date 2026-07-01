<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Khairulkabir\Steadfast\Support\SteadFastStatusMapper;

class BackfillCourierStatusCommand extends Command
{
    protected $signature = 'steadfast:backfill-status';

    protected $description = 'Re-normalize courier_timeline_logs and steadfasts courier_status';

    public function handle(SteadFastStatusMapper $mapper): int
    {
        $rows = DB::table('courier_timeline_logs')
            ->whereNull('raw_status')
            ->orWhere('normalized_status', 'unknown')
            ->get(['id', 'normalized_status', 'raw_status', 'description', 'courier']);

        $fixed = 0;

        foreach ($rows as $row) {
            $desc = strtolower($row->description ?? '');
            $normalized = null;

            if (str_contains($desc, 'assigned to rider') || str_contains($desc, 'assigned for delivery')) {
                $normalized = 'out_for_delivery';
            } elseif (str_contains($desc, 'hub') || str_contains($desc, 'sorting')) {
                $normalized = 'hub_received';
            } elseif (str_contains($desc, 'in transit') || str_contains($desc, 'on the way')) {
                $normalized = 'in_transit';
            } elseif (str_contains($desc, 'picked') || str_contains($desc, 'pickup complete')) {
                $normalized = 'picked';
            } elseif (str_contains($desc, 'delivered') && ! str_contains($desc, 'partial')) {
                $normalized = 'delivered';
            } elseif (str_contains($desc, 'partial')) {
                $normalized = 'partial_delivered';
            } elseif (str_contains($desc, 'cancelled') || str_contains($desc, 'canceled')) {
                $normalized = 'cancelled';
            } elseif (str_contains($desc, 'returned')) {
                $normalized = 'returned';
            } elseif (str_contains($desc, 'on hold') || str_contains($desc, 'hold')) {
                $normalized = 'on_hold';
            } elseif (str_contains($desc, 'failed')) {
                $normalized = 'failed';
            } elseif (str_contains($desc, 'out for delivery')) {
                $normalized = 'out_for_delivery';
            }

            if ($normalized && $normalized !== $row->normalized_status) {
                DB::table('courier_timeline_logs')->where('id', $row->id)->update([
                    'normalized_status' => $normalized,
                    'raw_status' => $row->raw_status ?: $normalized,
                ]);
                $fixed++;
            }
        }

        DB::table('steadfasts')
            ->whereNull('courier_status')
            ->orWhere('courier_status', '')
            ->orWhere('courier_status', 'unknown')
            ->update(['courier_status' => DB::raw('stdf_delivery_status')]);

        $this->info("Fixed {$fixed} timeline rows. Done.");

        return self::SUCCESS;
    }
}
