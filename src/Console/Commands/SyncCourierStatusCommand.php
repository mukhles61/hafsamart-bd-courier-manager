<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Illuminate\Console\Command;
use Khairulkabir\Steadfast\Jobs\SyncCourierStatusJob;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\CourierStatusSyncService;

class SyncCourierStatusCommand extends Command
{
    protected $signature = 'courier:sync-status
        {--limit=25 : Maximum sent courier orders to sync}
        {--order= : Sync one ecommerce order ID only}
        {--no-sms : Do not trigger courier status SMS on status change}
        {--queue : Dispatch sync work to queue instead of running immediately}';

    protected $description = 'Sync sent courier order statuses from the courier API.';

    public function handle(CourierStatusSyncService $syncService): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $sendSms = ! (bool) $this->option('no-sms');
        $orderId = $this->option('order');
        $useQueue = (bool) $this->option('queue');
        $triggerSource = $orderId ? 'manual_sync' : 'bulk_sync';

        // Ordered by the sync cursor (last_synced_at), not updated_at: an unchanged parcel's updated_at never
        // advances (see CourierStatusSyncService::markSynced()), so ordering by updated_at let old,
        // already-settled parcels permanently win every batch once their count exceeded --limit, starving
        // newer/pending ones. Never-synced parcels (NULL) sort first so new parcels are picked up immediately.
        $query = Steadfast::query()
            ->where('steadfast_is_sent', true)
            ->whereNotNull('steadfast_consignment_id')
            ->where('steadfast_consignment_id', '!=', '')
            ->orderByRaw('last_synced_at IS NOT NULL')
            ->orderBy('last_synced_at');

        if ($orderId) {
            $query->where('order_id', $orderId);
        } else {
            $query->limit($limit);
        }

        $parcels = $query->get();

        if ($parcels->isEmpty()) {
            $this->warn('No sent courier orders found for syncing.');

            return self::SUCCESS;
        }

        $rows = [];
        $failed = 0;
        $changed = 0;

        foreach ($parcels as $parcel) {
            if ($useQueue) {
                SyncCourierStatusJob::dispatch($parcel->getKey(), $sendSms, $triggerSource);

                $rows[] = [
                    $parcel->order_id,
                    $parcel->steadfast_consignment_id,
                    $parcel->courier_status ?: $parcel->stdf_delivery_status,
                    'queued',
                    '-',
                    '-',
                    'queued',
                ];

                continue;
            }

            $result = $syncService->syncParcel($parcel, $sendSms, $triggerSource);

            if (! ($result['ok'] ?? false)) {
                $failed++;
            }

            if ($result['changed'] ?? false) {
                $changed++;
            }

            $rows[] = [
                $parcel->order_id,
                $parcel->steadfast_consignment_id,
                $result['old_status'] ?? $parcel->courier_status ?? $parcel->stdf_delivery_status,
                $result['new_status'] ?? '-',
                ($result['changed'] ?? false) ? 'yes' : 'no',
                $result['sms_log_id'] ?? '-',
                ($result['ok'] ?? false) ? 'ok' : ($result['message'] ?? 'failed'),
            ];
        }

        $this->table(
            ['Order ID', 'Consignment', 'Old Status', 'New Status', 'Changed', 'SMS Log', 'Result'],
            $rows
        );

        $this->info($useQueue
            ? sprintf('Queued %d courier status sync job(s).', $parcels->count())
            : sprintf('Synced %d parcel(s). Changed: %d. Failed: %d.', $parcels->count(), $changed, $failed)
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
