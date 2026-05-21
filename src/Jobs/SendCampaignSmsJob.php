<?php

namespace Khairulkabir\Steadfast\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Khairulkabir\Steadfast\Models\CourierSmsCampaign;
use Khairulkabir\Steadfast\Models\CourierSmsCampaignLog;
use Khairulkabir\Steadfast\Models\CourierSmsContact;
use Khairulkabir\Steadfast\Services\Sms\SmsGatewayBridge;

class SendCampaignSmsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public function __construct(public int $campaignLogId)
    {
    }

    public function handle(SmsGatewayBridge $bridge): void
    {
        $log = CourierSmsCampaignLog::query()->find($this->campaignLogId);

        if (! $log || ! in_array($log->status, ['pending', 'queued', 'failed'], true)) {
            return;
        }

        $campaign = CourierSmsCampaign::query()->find($log->campaign_id);

        if (! $campaign || in_array($campaign->status, ['paused', 'cancelled', 'completed'], true)) {
            $log->update(['status' => $campaign?->status === 'cancelled' ? 'skipped' : 'pending']);
            if ($campaign) {
                $this->refreshCampaignCounters($campaign, false);
            }

            return;
        }

        $log->update([
            'status' => 'queued',
            'attempts' => $log->attempts + 1,
        ]);

        $smsLog = $bridge->sendRaw($log->phone, $log->message, statusKey: 'campaign', respectThrottle: false);
        $failed = $smsLog->status === 'failed';

        $log->update([
            'status' => $failed ? 'failed' : 'sent',
            'gateway_log_id' => $smsLog->sms_gateways_log_id,
            'gateway_response' => [
                'courier_sms_log_id' => $smsLog->getKey(),
                'status' => $smsLog->status,
                'response' => $smsLog->response,
            ],
            'error_message' => $failed ? $smsLog->response : null,
            'sent_at' => $failed ? null : now(),
        ]);

        if (! $failed && $log->contact_id) {
            CourierSmsContact::query()
                ->whereKey($log->contact_id)
                ->update(['last_campaign_sent_at' => now()]);
        }

        $this->refreshCampaignCounters($campaign);
    }

    protected function refreshCampaignCounters(CourierSmsCampaign $campaign, bool $allowComplete = true): void
    {
        $counts = CourierSmsCampaignLog::query()
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_count")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count")
            ->selectRaw("SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) as skipped_count")
            ->selectRaw("SUM(CASE WHEN status IN ('pending', 'queued') THEN 1 ELSE 0 END) as pending_count")
            ->where('campaign_id', $campaign->getKey())
            ->first();

        $total = (int) ($counts->total_count ?? 0);
        $sent = (int) ($counts->sent_count ?? 0);
        $failed = (int) ($counts->failed_count ?? 0);
        $skipped = (int) ($counts->skipped_count ?? 0);
        $pending = (int) ($counts->pending_count ?? 0);
        $processed = $sent + $failed + $skipped;

        $updates = [
            'total_recipients' => $total ?: $campaign->total_recipients,
            'sent_count' => $sent,
            'failed_count' => $failed,
            'skipped_count' => $skipped,
            'pending_count' => $pending,
        ];

        if ($allowComplete && in_array($campaign->status, ['running', 'failed'], true) && $total > 0 && $pending === 0 && $processed >= $total) {
            $updates['status'] = 'completed';
            $updates['completed_at'] = $campaign->completed_at ?: now();
        }

        $campaign->update($updates);
    }
}
