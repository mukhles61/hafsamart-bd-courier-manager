<?php

namespace Khairulkabir\Steadfast\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class QueueHealthHeartbeatJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        $now = now()->toDateTimeString();

        Cache::put('bdcm_queue_worker_heartbeat_at', $now, now()->addDays(7));
        Cache::put('bdcm_queue_health_heartbeat_processed_at', $now, now()->addDays(7));
        Cache::put('bdcm_queue_health_heartbeat_status', 'processed', now()->addDays(7));
    }
}
