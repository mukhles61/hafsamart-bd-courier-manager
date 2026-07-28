<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Khairulkabir\Steadfast\Jobs\SendCampaignSmsJob;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Models\CourierSmsCampaign;
use Khairulkabir\Steadfast\Models\CourierSmsCampaignLog;
use Khairulkabir\Steadfast\Models\CourierSmsCampaignTemplate;
use Khairulkabir\Steadfast\Models\CourierSmsContact;
use Khairulkabir\Steadfast\Models\CourierSmsImportBatch;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\Sms\SmsCampaignMessageService;
use Khairulkabir\Steadfast\Services\Sms\SmsCampaignRecipientResolver;
use Khairulkabir\Steadfast\Services\Sms\SmsGatewayBridge;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class SmsCampaignController extends BaseController
{
    public function index(Request $request)
    {
        $this->pageTitle('SMS Campaigns');
        $this->ensureDefaultTemplates();
        $this->refreshActiveCampaignStats();

        $campaigns = CourierSmsCampaign::query()
            ->with('template')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('plugins/steadfast::sms-campaigns.index', [
            'campaigns' => $campaigns,
            'templates' => CourierSmsCampaignTemplate::query()->latest()->get(),
            'contacts' => CourierSmsContact::query()->latest()->paginate(10, ['*'], 'contacts_page'),
            'imports' => CourierSmsImportBatch::query()->latest()->limit(8)->get(),
            'selectedCampaign' => $request->filled('campaign') ? CourierSmsCampaign::query()->with('logs')->find($request->integer('campaign')) : null,
            'stats' => $this->stats(),
            'settings' => $this->settings(),
            'targetTypes' => $this->targetTypes(),
            'templateCategories' => $this->templateCategories(),
            'sendingModes' => $this->sendingModes(),
            'smsGatewayAvailable' => app(SmsGatewayBridge::class)->isAvailable(),
            'preview' => session('bdcm_campaign_preview'),
            'activeTab' => $request->input('tab', session('bdcm_campaign_tab', 'campaigns')),
        ]);
    }

    public function store(Request $request, SmsCampaignMessageService $messageService, SmsCampaignRecipientResolver $resolver): RedirectResponse
    {
        $data = $this->campaignPayload($request);
        $recipients = $resolver->resolve($data['target_type'], $data['filters_json'], (bool) $this->settings()->sms_campaign_respect_opt_out);
        $segments = $messageService->segmentCount($data['message']);

        $campaign = CourierSmsCampaign::query()->create(array_merge($data, [
            'total_recipients' => $recipients->count(),
            'pending_count' => $recipients->count(),
            'estimated_segments' => $segments,
            'estimated_cost' => $messageService->estimateCost($recipients->count(), $segments, (float) ($this->settings()->sms_campaign_cost_per_segment ?: 0)),
            'created_by' => auth()->id(),
            'status' => 'draft',
        ]));

        app(CourierActivityLogger::class)->log('create_sms_campaign', 'sms_campaigns', $campaign, [
            'name' => $campaign->name,
            'target_type' => $campaign->target_type,
            'total_recipients' => $campaign->total_recipients,
            'estimated_cost' => $campaign->estimated_cost,
        ]);

        return redirect()
            ->route('steadfast.sms-campaigns.index', ['campaign' => $campaign->getKey()])
            ->with('success_msg', 'Campaign draft saved. Preview recipients before sending.');
    }

    public function update(CourierSmsCampaign $campaign, Request $request, SmsCampaignMessageService $messageService, SmsCampaignRecipientResolver $resolver): RedirectResponse
    {
        if ($campaign->status !== 'draft') {
            return redirect()->back()->with('error_msg', 'Only draft campaigns can be edited.');
        }

        $data = $this->campaignPayload($request);
        $recipients = $resolver->resolve($data['target_type'], $data['filters_json'], (bool) $this->settings()->sms_campaign_respect_opt_out);
        $segments = $messageService->segmentCount($data['message']);

        $oldData = $campaign->getAttributes();

        $campaign->update(array_merge($data, [
            'total_recipients' => $recipients->count(),
            'pending_count' => $recipients->count(),
            'estimated_segments' => $segments,
            'estimated_cost' => $messageService->estimateCost($recipients->count(), $segments, (float) ($this->settings()->sms_campaign_cost_per_segment ?: 0)),
        ]));

        $logger = app(CourierActivityLogger::class);
        $logger->log('update_sms_campaign', 'sms_campaigns', $campaign, $logger->changedFields($oldData, $campaign->fresh()->getAttributes()));

        return redirect()
            ->route('steadfast.sms-campaigns.index', ['campaign' => $campaign->getKey()])
            ->with('success_msg', 'Campaign draft updated.');
    }

    public function preview(Request $request, SmsCampaignMessageService $messageService, SmsCampaignRecipientResolver $resolver): RedirectResponse
    {
        $data = $this->campaignPayload($request);
        $settings = $this->settings();
        $recipients = $resolver->resolve($data['target_type'], $data['filters_json'], (bool) $settings->sms_campaign_respect_opt_out);
        $excludedPhones = $data['filters_json']['excluded_phones'] ?? [];
        $sample = $recipients->first() ?: ['name' => 'Customer', 'phone' => '017XXXXXXXX'];
        $rendered = $messageService->render($data['message'], $sample, $this->messageDefaults());
        $segments = $messageService->segmentCount($rendered);
        $seconds = $messageService->estimatedSeconds(
            $recipients->count(),
            (int) $data['delay_between_sms_seconds'],
            (int) $data['batch_size'],
            (int) $data['delay_between_batches_seconds'],
            (int) $data['max_sms_per_minute']
        );

        session([
            'bdcm_campaign_tab' => 'create',
            'bdcm_campaign_preview' => [
                'data' => $data,
                'total' => $recipients->count(),
                'total_matched' => $recipients->count() + count($excludedPhones),
                'duplicates_removed' => 0,
                'invalid_skipped' => 0,
                'opt_out_skipped' => 0,
                'manual_excluded' => count($excludedPhones),
                'first_20' => $recipients->take(20)->values()->all(),
                'message' => $rendered,
                'segments' => $segments,
                'unicode' => $messageService->hasUnicode($rendered),
                'estimated_cost' => $messageService->estimateCost($recipients->count(), $segments, (float) ($settings->sms_campaign_cost_per_segment ?: 0)),
                'cost_per_segment' => (float) ($settings->sms_campaign_cost_per_segment ?: 0),
                'estimated_time' => $this->humanDuration($seconds),
            ],
        ]);

        return redirect()->route('steadfast.sms-campaigns.index', ['tab' => 'create']);
    }

    public function send(CourierSmsCampaign $campaign, SmsCampaignMessageService $messageService, SmsCampaignRecipientResolver $resolver): RedirectResponse
    {
        if (! app(SmsGatewayBridge::class)->isAvailable()) {
            return redirect()->back()->with('error_msg', 'SMS Gateway is not configured. Please check Health Check first.');
        }

        if (! in_array($campaign->status, ['draft', 'paused', 'failed'], true)) {
            return redirect()->back()->with('error_msg', 'This campaign cannot be started from its current status.');
        }

        $settings = $this->settings();
        $recipients = $resolver->resolve($campaign->target_type, $campaign->filters_json ?: [], (bool) $settings->sms_campaign_respect_opt_out);
        $maxRecipients = max(1, (int) ($settings->sms_campaign_max_recipients ?: 5000));

        if ($recipients->count() > $maxRecipients) {
            $recipients = $recipients->take($maxRecipients);
        }

        if ($recipients->isEmpty()) {
            return redirect()->back()->with('error_msg', 'No final recipients found for this campaign.');
        }

        $campaign->logs()->delete();

        $batchSize = max(1, (int) $campaign->batch_size);
        $delay = max(0, (int) $campaign->delay_between_sms_seconds);
        $batchDelay = max(0, (int) $campaign->delay_between_batches_seconds);

        foreach ($recipients->values() as $index => $recipient) {
            $scheduledAt = now()->addSeconds(($index * $delay) + ((int) floor($index / $batchSize) * $batchDelay));
            $message = $messageService->render($campaign->message, $recipient, $this->messageDefaults());

            $log = CourierSmsCampaignLog::query()->create([
                'campaign_id' => $campaign->getKey(),
                'contact_id' => $recipient['contact_id'] ?? null,
                'order_id' => $recipient['order_id'] ?? null,
                'customer_name' => $recipient['name'] ?? null,
                'phone' => $recipient['phone'],
                'message' => $message,
                'status' => 'pending',
                'scheduled_at' => $scheduledAt,
            ]);

            SendCampaignSmsJob::dispatch($log->getKey())->delay($scheduledAt);
        }

        $campaign->update([
            'status' => 'running',
            'started_at' => now(),
            'completed_at' => null,
            'total_recipients' => $recipients->count(),
            'pending_count' => $recipients->count(),
            'sent_count' => 0,
            'failed_count' => 0,
            'skipped_count' => 0,
        ]);

        $this->refreshCampaignStats($campaign, false);

        app(CourierActivityLogger::class)->log('start_sms_campaign', 'sms_campaigns', $campaign, [
            'name' => $campaign->name,
            'recipient_count' => $recipients->count(),
            'batch_size' => $batchSize,
            'delay_between_sms_seconds' => $delay,
        ]);

        return redirect()
            ->route('steadfast.sms-campaigns.index', ['campaign' => $campaign->getKey()])
            ->with('success_msg', 'Campaign queued. Run queue worker to process SMS safely.');
    }

    public function action(CourierSmsCampaign $campaign, string $action): RedirectResponse
    {
        if (in_array($action, ['resume', 'retry'], true) && ! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return redirect()->back()->with('error_msg', 'License required. Activate BD Courier Manager to resume sending this campaign.');
        }

        if ($action === 'pause') {
            $campaign->update(['status' => 'paused']);
        } elseif ($action === 'resume') {
            $campaign->update(['status' => 'running']);
            $this->dispatchPendingCampaignLogs($campaign);
        } elseif ($action === 'retry') {
            $campaign->logs()->where('status', 'failed')->update(['status' => 'pending', 'error_message' => null]);
            $campaign->update(['status' => 'running']);
            $this->dispatchPendingCampaignLogs($campaign);
        } elseif ($action === 'cancel') {
            $campaign->update(['status' => 'cancelled']);
            $campaign->logs()->whereIn('status', ['pending', 'queued'])->update(['status' => 'skipped']);
        } elseif ($action === 'duplicate') {
            $copy = $campaign->replicate(['sent_count', 'failed_count', 'skipped_count', 'pending_count', 'started_at', 'completed_at']);
            $copy->fill([
                'name' => $campaign->name . ' Copy',
                'status' => 'draft',
                'sent_count' => 0,
                'failed_count' => 0,
                'skipped_count' => 0,
                'pending_count' => 0,
                'started_at' => null,
                'completed_at' => null,
            ]);
            $copy->save();
        }

        $this->refreshCampaignStats($campaign, ! in_array($campaign->status, ['paused', 'cancelled'], true));

        $auditAction = match ($action) {
            'pause' => 'pause_sms_campaign',
            'cancel' => 'cancel_sms_campaign',
            default => 'update_sms_campaign',
        };

        app(CourierActivityLogger::class)->log($auditAction, 'sms_campaigns', $campaign, [
            'campaign_action' => $action,
            'status' => $campaign->status,
        ]);

        return redirect()->back()->with('success_msg', 'Campaign action completed.');
    }

    public function destroy(CourierSmsCampaign $campaign): RedirectResponse
    {
        if (! in_array($campaign->status, ['draft', 'cancelled', 'failed'], true)) {
            return redirect()->back()->with('error_msg', 'Only draft/cancelled/failed campaigns can be deleted.');
        }

        app(CourierActivityLogger::class)->log('delete_sms_campaign', 'sms_campaigns', $campaign, [
            'name' => $campaign->name,
            'status' => $campaign->status,
        ]);

        $campaign->delete();

        return redirect()->route('steadfast.sms-campaigns.index')->with('success_msg', 'Campaign deleted.');
    }

    public function testSms(Request $request, SmsGatewayBridge $bridge): RedirectResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:500'],
        ]);

        $phone = PhoneNumber::normalize($request->input('phone'));

        if (! $phone) {
            return redirect()->back()->with('error_msg', 'Please enter a valid phone number.');
        }

        $log = $bridge->sendRaw($phone, $request->input('message'), statusKey: 'campaign_test', respectThrottle: false);

        app(CourierActivityLogger::class)->log('send_test_sms', 'sms', $log, [
            'phone' => $phone,
            'provider' => 'sms-gateways',
            'status' => $log->status,
            'campaign_test' => true,
        ]);

        return redirect()->back()->with($log->status === 'failed' ? 'error_msg' : 'success_msg', $log->status === 'failed' ? ($log->response ?: 'SMS failed.') : 'Test SMS sent to gateway.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = array_merge($data, ['is_active' => $request->boolean('is_active')]);
        $templateId = $request->integer('template_id');

        if ($templateId) {
            CourierSmsCampaignTemplate::query()->whereKey($templateId)->update($payload);
        } else {
            CourierSmsCampaignTemplate::query()->create(array_merge($payload, ['created_by' => auth()->id()]));
        }

        return redirect()->route('steadfast.sms-campaigns.index', ['tab' => 'templates'])->with('success_msg', 'Template saved.');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'district' => ['nullable', 'string', 'max:120'],
            'tags' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $phone = PhoneNumber::normalize($data['phone']);

        if (! preg_match('/^01[3-9]\d{8}$/', (string) $phone)) {
            return redirect()->back()->with('error_msg', 'Invalid Bangladesh phone number.');
        }

        CourierSmsContact::query()->updateOrCreate(
            ['phone' => $phone],
            [
                'name' => $data['name'] ?? null,
                'raw_phone' => $data['phone'],
                'district' => $data['district'] ?? null,
                'source' => 'manual',
                'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? ''))))),
                'notes' => $data['notes'] ?? null,
            ]
        );

        return redirect()->route('steadfast.sms-campaigns.index', ['tab' => 'contacts'])->with('success_msg', 'Contact saved.');
    }

    public function importContacts(Request $request, SmsCampaignRecipientResolver $resolver): RedirectResponse
    {
        $request->validate([
            'contacts' => ['nullable', 'required_without:file', 'string'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:5120'],
            'district' => ['nullable', 'string', 'max:120'],
        ]);

        $raw = (string) $request->input('contacts');
        $fileName = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file?->getClientOriginalName();
            $raw .= PHP_EOL . file_get_contents($file->getRealPath());
        }

        $import = $resolver->importRows($raw, $request->input('district'));
        $stats = $import['stats'];

        foreach ($import['preview'] as $row) {
            if (! $row['valid'] || ! $row['normalized'] || CourierSmsContact::query()->where('phone', $row['normalized'])->exists()) {
                continue;
            }

            CourierSmsContact::query()->create([
                'name' => $row['name'],
                'phone' => $row['normalized'],
                'raw_phone' => $row['phone'],
                'district' => $row['district'],
                'source' => 'import',
                'tags' => $row['tags'] ? array_map('trim', explode(',', $row['tags'])) : null,
                'notes' => $row['notes'],
            ]);

            $stats['imported']++;
        }

        $stats['skipped'] = max(0, $stats['total'] - $stats['imported']);

        CourierSmsImportBatch::query()->create([
            'name' => $request->input('batch_name'),
            'file_name' => $fileName,
            'total_rows' => $stats['total'],
            'imported_count' => $stats['imported'],
            'duplicate_count' => $stats['duplicate'],
            'invalid_count' => $stats['invalid'],
            'skipped_count' => $stats['skipped'],
            'created_by' => auth()->id(),
        ]);

        return redirect()
            ->route('steadfast.sms-campaigns.index', ['tab' => 'contacts'])
            ->with('success_msg', sprintf('Imported %d contacts. %d invalid, %d duplicate/skipped.', $stats['imported'], $stats['invalid'], $stats['duplicate']));
    }

    public function export(Request $request, SmsCampaignRecipientResolver $resolver)
    {
        abort_unless(auth()->user()?->hasPermission('steadfast.sms-campaigns.export'), 403);

        $recipients = $resolver->resolve($request->input('target_type', 'all'), $request->all(), (bool) $this->settings()->sms_campaign_respect_opt_out);

        $callback = function () use ($recipients): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['name', 'phone', 'district', 'source', 'total_orders', 'total_spent', 'last_order_date', 'last_campaign_sent_at']);

            foreach ($recipients as $recipient) {
                fputcsv($handle, [
                    $recipient['name'] ?? '',
                    $recipient['phone'] ?? '',
                    $recipient['district'] ?? '',
                    $recipient['source'] ?? '',
                    $recipient['total_orders'] ?? '',
                    $recipient['total_spent'] ?? '',
                    $recipient['last_order_date'] ?? '',
                    $recipient['last_campaign_sent_at'] ?? '',
                ]);
            }

            fclose($handle);
        };

        return Response::streamDownload($callback, 'bd-courier-sms-contacts-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    protected function campaignPayload(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'target_type' => ['required', 'string', 'max:80'],
            'template_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'max:1000'],
            'sending_mode' => ['required', 'string', 'max:30'],
            'delay_between_sms_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'batch_size' => ['nullable', 'integer', 'min:1', 'max:500'],
            'delay_between_batches_seconds' => ['nullable', 'integer', 'min:0', 'max:600'],
            'max_sms_per_minute' => ['nullable', 'integer', 'min:1', 'max:600'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $mode = $this->sendingModes()[$validated['sending_mode']] ?? $this->sendingModes()['safe'];

        $filters = array_filter($request->only([
            'date_from',
            'date_to',
            'district',
            'courier',
            'min_amount',
            'max_amount',
            'tag',
            'exclude_contacted_days',
            'max_recipients',
        ]), fn ($value) => $value !== null && $value !== '');

        $excludedPhones = $this->normalizedExcludedPhones($request->input('excluded_phones'));

        if ($excludedPhones) {
            $filters['excluded_phones'] = $excludedPhones;
        }

        return [
            'name' => $validated['name'],
            'target_type' => $validated['target_type'],
            'template_id' => $validated['template_id'] ?? null,
            'message' => $validated['message'],
            'filters_json' => $filters,
            'sending_mode' => $validated['sending_mode'],
            'delay_between_sms_seconds' => (int) ($validated['delay_between_sms_seconds'] ?? $mode['delay']),
            'batch_size' => (int) ($validated['batch_size'] ?? $mode['batch']),
            'delay_between_batches_seconds' => (int) ($validated['delay_between_batches_seconds'] ?? $mode['batch_delay']),
            'max_sms_per_minute' => (int) ($validated['max_sms_per_minute'] ?? $mode['max_per_minute']),
            'scheduled_at' => $validated['scheduled_at'] ?? null,
        ];
    }

    protected function dispatchPendingCampaignLogs(CourierSmsCampaign $campaign): void
    {
        $batchSize = max(1, (int) $campaign->batch_size);
        $delay = max(0, (int) $campaign->delay_between_sms_seconds);
        $batchDelay = max(0, (int) $campaign->delay_between_batches_seconds);

        $campaign->logs()
            ->where('status', 'pending')
            ->orderBy('id')
            ->get()
            ->values()
            ->each(function (CourierSmsCampaignLog $log, int $index) use ($batchSize, $delay, $batchDelay): void {
                $scheduledAt = now()->addSeconds(($index * $delay) + ((int) floor($index / $batchSize) * $batchDelay));
                $log->update(['scheduled_at' => $scheduledAt]);
                SendCampaignSmsJob::dispatch($log->getKey())->delay($scheduledAt);
            });

        $this->refreshCampaignStats($campaign, false);
    }

    protected function refreshActiveCampaignStats(): void
    {
        CourierSmsCampaign::query()
            ->whereIn('status', ['running', 'failed'])
            ->pluck('id')
            ->each(function (int $campaignId): void {
                $campaign = CourierSmsCampaign::query()->find($campaignId);

                if ($campaign) {
                    $this->refreshCampaignStats($campaign);
                }
            });
    }

    protected function refreshCampaignStats(CourierSmsCampaign $campaign, bool $allowComplete = true): CourierSmsCampaign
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

        return $campaign->refresh();
    }

    protected function normalizedExcludedPhones(mixed $phones): array
    {
        if (is_string($phones)) {
            $phones = preg_split('/[\s,]+/', $phones) ?: [];
        }

        if (! is_array($phones)) {
            return [];
        }

        return collect($phones)
            ->map(fn ($phone) => PhoneNumber::normalize((string) $phone))
            ->filter(fn (?string $phone) => is_string($phone) && preg_match('/^01[3-9]\d{8}$/', $phone))
            ->unique()
            ->values()
            ->all();
    }

    protected function stats(): array
    {
        return [
            'total_campaigns' => CourierSmsCampaign::query()->count(),
            'draft' => CourierSmsCampaign::query()->where('status', 'draft')->count(),
            'scheduled' => CourierSmsCampaign::query()->where('status', 'scheduled')->count(),
            'running' => CourierSmsCampaign::query()->where('status', 'running')->count(),
            'completed' => CourierSmsCampaign::query()->where('status', 'completed')->count(),
            'recipients' => CourierSmsCampaignLog::query()->distinct('phone')->count('phone'),
            'sent' => CourierSmsCampaignLog::query()->where('status', 'sent')->count(),
            'failed' => CourierSmsCampaignLog::query()->where('status', 'failed')->count(),
            'pending' => CourierSmsCampaignLog::query()->whereIn('status', ['pending', 'queued'])->count(),
            'cost' => CourierSmsCampaign::query()->sum('estimated_cost'),
        ];
    }

    protected function ensureDefaultTemplates(): void
    {
        if (CourierSmsCampaignTemplate::query()->exists()) {
            return;
        }

        foreach ([
            [
                'name' => 'Special Offer',
                'category' => 'offer',
                'message' => 'Hi {customer_name}, {shop_name} special offer is live! Visit {website_url}',
            ],
            [
                'name' => 'Previous Buyer Update',
                'category' => 'previous_buyer',
                'message' => 'Hi {customer_name}, thanks for shopping with {shop_name}. New products are available now: {website_url}',
            ],
            [
                'name' => 'Winback',
                'category' => 'winback',
                'message' => 'Hi {customer_name}, we miss you at {shop_name}. Order today and enjoy special discount.',
            ],
        ] as $template) {
            CourierSmsCampaignTemplate::query()->create(array_merge($template, [
                'is_active' => true,
                'created_by' => auth()->id(),
            ]));
        }
    }

    protected function settings(): SteadfastsConfig
    {
        return SteadfastsConfig::query()->first() ?: new SteadfastsConfig();
    }

    protected function messageDefaults(): array
    {
        $settings = $this->settings();

        return [
            'shop_name' => $settings->sms_campaign_default_shop_name ?: $settings->tracking_shop_name ?: $settings->business_name ?: 'Hafsa Mart',
            'website_url' => $settings->sms_campaign_default_website_url ?: url('/'),
        ];
    }

    protected function targetTypes(): array
    {
        return [
            'all_customers' => 'All previous customers',
            'delivered' => 'Delivered customers',
            'pending_orders' => 'Pending order customers',
            'processing_orders' => 'Processing/confirmed customers',
            'cancelled_orders' => 'Cancelled order customers',
            'returned' => 'Returned parcel customers',
            'failed' => 'Failed delivery customers',
            'out_for_delivery' => 'Out for delivery customers',
            'sent_to_courier' => 'Waiting for courier pickup',
            'last_7_days' => 'Ordered in last 7 days',
            'last_30_days' => 'Ordered in last 30 days',
            'last_60_days' => 'Ordered in last 60 days',
            'last_90_days' => 'Ordered in last 90 days',
            'last_180_days' => 'Ordered in last 180 days',
            'offline' => 'Offline imported/manual contacts',
            'mixed' => 'Ecommerce + offline contacts',
        ];
    }

    protected function templateCategories(): array
    {
        return ['offer', 'discount', 'new_product', 'previous_buyer', 'delivery_follow_up', 'winback', 'custom'];
    }

    protected function sendingModes(): array
    {
        return [
            'safe' => ['label' => 'Safe Mode', 'delay' => 2, 'batch' => 20, 'batch_delay' => 30, 'max_per_minute' => 30],
            'balanced' => ['label' => 'Balanced Mode', 'delay' => 1, 'batch' => 50, 'batch_delay' => 30, 'max_per_minute' => 60],
            'fast' => ['label' => 'Fast Mode', 'delay' => 0, 'batch' => 100, 'batch_delay' => 10, 'max_per_minute' => 120],
            'custom' => ['label' => 'Custom Mode', 'delay' => 2, 'batch' => 20, 'batch_delay' => 30, 'max_per_minute' => 30],
        ];
    }

    protected function humanDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' seconds';
        }

        if ($seconds < 3600) {
            return (int) ceil($seconds / 60) . ' minutes';
        }

        return round($seconds / 3600, 1) . ' hours';
    }
}
