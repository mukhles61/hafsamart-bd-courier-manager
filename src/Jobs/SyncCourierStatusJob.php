<?php

namespace Khairulkabir\Steadfast\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\CourierStatusSyncService;

class SyncCourierStatusJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        protected int $parcelId,
        protected bool $sendSms = true,
        protected string $triggerSource = 'bulk_sync'
    ) {
    }

    public function handle(CourierStatusSyncService $syncService): void
    {
        $parcel = Steadfast::query()->find($this->parcelId);

        if (! $parcel) {
            return;
        }

        $syncService->syncParcel($parcel, $this->sendSms, $this->triggerSource);
    }
}
