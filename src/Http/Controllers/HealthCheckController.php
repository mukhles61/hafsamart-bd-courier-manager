<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\SmsGateways\Services\SmsDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierSmsCampaignLog;
use Khairulkabir\Steadfast\Models\CourierWebhookLog;
use Khairulkabir\Steadfast\Jobs\QueueHealthHeartbeatJob;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeCourierService;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\PathaoApiService;
use Khairulkabir\Steadfast\Services\RedxApiService;
use Khairulkabir\Steadfast\Services\Sms\SmsGatewayBridge;
use Khairulkabir\Steadfast\Services\SteadfastApiServices;

class HealthCheckController extends BaseController
{
    private const CACHE_KEY = 'bdcm_health_check_last_result';

    public function index(Request $request)
    {
        $this->pageTitle('BD Courier Manager Health Check');

        $force = $request->boolean('run');
        $report = $force ? $this->buildReport(true) : Cache::get(self::CACHE_KEY);

        if (! $report) {
            $report = $this->buildReport(false);
        }

        if ($force) {
            app(CourierActivityLogger::class)->log('run_health_check', 'health_check', null, [
                'overall_status' => $report['summary']['overall'] ?? null,
                'warnings_count' => $report['summary']['warnings'] ?? null,
            ]);
        }

        return view('plugins/steadfast::health.index', [
            'report' => $report,
            'force' => $force,
        ]);
    }

    public function sendTestSms(Request $request, SmsGatewayBridge $bridge)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $log = $bridge->sendRaw(
            phone: trim($data['phone']),
            message: 'BD Courier Manager SMS test successful.',
            statusKey: 'health_check_test',
            respectThrottle: false
        );

        app(CourierActivityLogger::class)->log('send_test_sms', 'sms', $log, [
            'phone' => $data['phone'],
            'provider' => 'sms-gateways',
            'status' => $log->status,
        ]);

        if ($log->status === 'failed') {
            return redirect()
                ->route('steadfast.health.index')
                ->withErrors($log->response ?: 'Health check test SMS failed.');
        }

        return redirect()
            ->route('steadfast.health.index', ['run' => 1])
            ->with('success_msg', 'Health check test SMS handed to SMS Gateway successfully.');
    }

    protected function buildReport(bool $runLiveChecks): array
    {
        $config = Schema::hasTable('steadfasts_configs')
            ? SteadfastsConfig::query()->firstOrNew()
            : new SteadfastsConfig();

        $sections = [
            'couriers' => $this->courierChecks($config, $runLiveChecks),
            'sms' => $this->smsGatewayChecks(),
            'queue' => $this->queueChecks($runLiveChecks),
            'scheduler' => $this->schedulerChecks($runLiveChecks),
            'webhooks' => $this->webhookChecks($config),
            'tracking' => $this->trackingChecks($config),
            'database' => $this->databaseChecks(),
            'system' => $this->systemChecks(),
        ];

        $summary = $this->summary($sections);

        $report = [
            'generated_at' => now(),
            'run_live_checks' => $runLiveChecks,
            'summary' => $summary,
            'sections' => $sections,
        ];

        Cache::put(self::CACHE_KEY, $report, now()->addHours(6));

        return $report;
    }

    protected function courierChecks(SteadfastsConfig $config, bool $runLiveChecks): array
    {
        $checks = [
            $this->steadfastCheck($config, $runLiveChecks),
            $this->pathaoCheck($config, $runLiveChecks),
            $this->redxCheck($config, $runLiveChecks),
            $this->carrybeeCheck($config, $runLiveChecks),
        ];

        return [
            'title' => 'Courier Connections',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function steadfastCheck(SteadfastsConfig $config, bool $runLiveChecks): array
    {
        $details = [
            'API key' => filled($config->api_key) ? 'Configured' : 'Missing',
            'Secret key' => filled($config->secret_key) ? 'Configured' : 'Missing',
            'Base URL' => 'https://portal.packzy.com/api/v1',
            'Enabled' => $config->enable_disable ? 'Yes' : 'No',
        ];

        if (! $config->enable_disable || ! filled($config->api_key) || ! filled($config->secret_key)) {
            return $this->checkResult('SteadFast', 'not_configured', 'Not configured', 'Enable SteadFast and add API key/secret first.', $details);
        }

        if (! $runLiveChecks) {
            return $this->checkResult('SteadFast', 'warning', 'Configured', 'Click Run Health Check to test the live balance endpoint.', $details);
        }

        try {
            $response = app(SteadfastApiServices::class)->getCurrentBalance();
            $ok = (bool) ($response['ok'] ?? false);
            $balance = $response['current_balance'] ?? $response['balance'] ?? $response['data']['current_balance'] ?? $response['data']['balance'] ?? null;

            if ($balance !== null) {
                $details['Balance'] = '৳ ' . $balance;
            }

            return $this->checkResult(
                'SteadFast',
                $ok ? 'ok' : 'failed',
                $ok ? 'Connected' : 'Failed',
                $response['message'] ?? ($ok ? 'SteadFast balance endpoint responded.' : 'SteadFast balance endpoint failed.'),
                $details
            );
        } catch (\Throwable $exception) {
            return $this->checkResult('SteadFast', 'failed', 'Failed', $exception->getMessage(), $details);
        }
    }

    protected function pathaoCheck(SteadfastsConfig $config, bool $runLiveChecks): array
    {
        $details = [
            'Client ID' => filled($config->pathao_client_id) ? 'Configured' : 'Missing',
            'Client Secret' => filled($config->pathao_client_secret) ? 'Configured' : 'Missing',
            'Username' => filled($config->pathao_username) ? $config->pathao_username : 'Missing',
            'Password' => filled($config->pathao_password) ? 'Configured' : 'Missing',
            'Store ID' => filled($config->pathao_store_id) ? $config->pathao_store_id : 'Missing',
            'Base URL' => $config->pathao_base_url ?: 'https://api-hermes.pathao.com',
            'Enabled' => $config->pathao_enabled ? 'Yes' : 'No',
        ];

        if (! app(PathaoApiService::class)->isConfigured()) {
            return $this->checkResult('Pathao', 'not_configured', 'Not configured', 'Enable Pathao and fill client, login, and store settings.', $details);
        }

        if (! $runLiveChecks) {
            return $this->checkResult('Pathao', 'warning', 'Configured', 'Click Run Health Check to generate an access token.', $details);
        }

        try {
            $response = app(PathaoApiService::class)->accessToken();
            $ok = (bool) ($response['ok'] ?? false);

            return $this->checkResult(
                'Pathao',
                $ok ? 'ok' : 'failed',
                $ok ? 'Connected' : 'Failed',
                $ok ? 'Pathao access token generated successfully.' : ($response['message'] ?? 'Pathao token request failed.'),
                $details
            );
        } catch (\Throwable $exception) {
            return $this->checkResult('Pathao', 'failed', 'Failed', $exception->getMessage(), $details);
        }
    }

    protected function redxCheck(SteadfastsConfig $config, bool $runLiveChecks): array
    {
        $details = [
            'Environment' => $config->redx_environment ?: env('REDX_ENVIRONMENT', 'sandbox'),
            'Base URL' => $config->redx_base_url ?: env('REDX_BASE_URL', 'https://sandbox.redx.com.bd/v1.0.0-beta'),
            'API Token' => filled($config->redx_api_token ?: env('REDX_API_TOKEN')) ? 'Configured' : 'Missing',
            'Pickup Store ID' => filled($config->redx_default_pickup_store_id ?: $config->redx_store_id ?: env('REDX_DEFAULT_PICKUP_STORE_ID')) ? 'Configured' : 'Missing',
            'Enabled' => $config->redx_enabled ? 'Yes' : 'No',
        ];

        if (! app(RedxApiService::class)->isConfigured()) {
            return $this->checkResult('RedX', 'not_configured', 'Not configured', 'Enable RedX and add the API token first.', $details);
        }

        if (! $runLiveChecks) {
            return $this->checkResult('RedX', 'warning', 'Configured', 'Click Run Health Check to test RedX pickup stores.', $details);
        }

        try {
            $response = app(RedxApiService::class)->getPickupStores();
            $ok = (bool) ($response['ok'] ?? false);

            return $this->checkResult(
                'RedX',
                $ok ? 'ok' : 'failed',
                $ok ? 'Connected' : 'Failed',
                $response['message'] ?? ($ok ? 'RedX pickup store endpoint responded.' : 'RedX pickup store endpoint failed.'),
                $details
            );
        } catch (\Throwable $exception) {
            return $this->checkResult('RedX', 'failed', 'Failed', $exception->getMessage(), $details);
        }
    }

    protected function carrybeeCheck(SteadfastsConfig $config, bool $runLiveChecks): array
    {
        $environment = $config->carrybee_environment ?: env('CARRYBEE_ENV', 'sandbox');
        $baseUrl = $environment === 'production'
            ? ($config->carrybee_production_base_url ?: env('CARRYBEE_PRODUCTION_BASE_URL'))
            : ($config->carrybee_sandbox_base_url ?: env('CARRYBEE_SANDBOX_BASE_URL', 'https://sandbox.carrybee.com'));

        $details = [
            'Environment' => $environment,
            'Base URL' => $baseUrl ?: 'Missing',
            'Client ID' => filled($config->carrybee_client_id ?: env('CARRYBEE_CLIENT_ID')) ? 'Configured' : 'Missing',
            'Client Secret' => filled($config->carrybee_client_secret ?: env('CARRYBEE_CLIENT_SECRET')) ? 'Configured' : 'Missing',
            'Client Context' => filled($config->carrybee_client_context ?: env('CARRYBEE_CLIENT_CONTEXT')) ? 'Configured' : 'Missing',
            'Enabled' => $config->carrybee_enabled ? 'Yes' : 'No',
            'Webhook URL' => Route::has('steadfast.webhooks.carrybee') ? route('steadfast.webhooks.carrybee') : 'Route missing',
            'Webhook Secret' => filled($config->carrybee_webhook_secret ?: env('CARRYBEE_WEBHOOK_SECRET')) ? 'Configured' : 'Not configured',
            'Balance' => 'Connected — No balance API',
        ];

        if (! app(CarryBeeCourierService::class)->isConfigured()) {
            return $this->checkResult('CarryBee', 'not_configured', 'Not configured', 'Enable CarryBee and fill client credentials.', $details);
        }

        if (! $runLiveChecks) {
            return $this->checkResult('CarryBee', 'warning', 'Configured', 'Click Run Health Check to test the CarryBee API endpoint.', $details);
        }

        try {
            $response = app(CarryBeeCourierService::class)->testConnection();
            $ok = (bool) ($response['ok'] ?? false);

            return $this->checkResult(
                'CarryBee',
                $ok ? 'ok' : 'failed',
                $ok ? 'Connected' : 'API error',
                $response['message'] ?? ($ok ? 'CarryBee API endpoint responded. Connected — No balance API.' : 'CarryBee API endpoint failed.'),
                $details
            );
        } catch (\Throwable $exception) {
            return $this->checkResult('CarryBee', 'failed', 'API error', $exception->getMessage(), $details);
        }
    }

    protected function smsGatewayChecks(): array
    {
        $bridge = app(SmsGatewayBridge::class);
        $available = $bridge->isAvailable();
        $lastLog = Schema::hasTable('courier_sms_logs')
            ? CourierSmsLog::query()->latest('id')->first()
            : null;

        $checks = [
            $this->checkResult('SMS Gateway plugin', $available ? 'ok' : 'failed', $available ? 'Installed' : 'Missing', $available ? 'SMS Gateways plugin is active.' : 'SMS Gateways plugin is not active.', []),
            $this->checkResult('SMS Dispatcher class', class_exists(SmsDispatcher::class) ? 'ok' : 'failed', class_exists(SmsDispatcher::class) ? 'Found' : 'Missing', SmsDispatcher::class, []),
            $this->checkResult('SMS Bridge', class_exists(SmsGatewayBridge::class) ? 'ok' : 'failed', 'Bridge', SmsGatewayBridge::class, []),
            $this->checkResult('Last SMS log', $lastLog ? ($lastLog->status === 'failed' ? 'warning' : 'ok') : 'not_configured', $lastLog?->status ?: 'No logs', $lastLog?->response ?: 'No courier SMS log found yet.', []),
        ];

        return [
            'title' => 'SMS Gateway',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function queueChecks(bool $runLiveChecks = false): array
    {
        $connection = config('queue.default', 'sync');
        $jobsTable = Schema::hasTable('jobs');
        $failedJobsTable = Schema::hasTable('failed_jobs');
        $commands = Artisan::all();
        $workerCommandExists = array_key_exists('queue:work', $commands);
        $usableConnection = in_array($connection, ['database', 'redis', 'sync'], true);
        $databaseQueueReady = $connection !== 'database' || ($jobsTable && $failedJobsTable);
        $heartbeatDispatchError = null;

        if ($runLiveChecks && $usableConnection && $databaseQueueReady) {
            try {
                Cache::put('bdcm_queue_health_heartbeat_requested_at', now()->toDateTimeString(), now()->addDays(7));
                Cache::put('bdcm_queue_health_heartbeat_status', 'queued', now()->addDays(7));
                QueueHealthHeartbeatJob::dispatch();
            } catch (\Throwable $exception) {
                $heartbeatDispatchError = $exception->getMessage();
                Cache::put('bdcm_queue_health_heartbeat_status', 'dispatch_failed', now()->addDays(7));
            }
        }

        $pendingJobs = $jobsTable ? DB::table('jobs')->count() : null;
        $failedJobs = $failedJobsTable ? DB::table('failed_jobs')->count() : null;
        $lastHeartbeat = $this->lastQueueHeartbeatTime();
        $lastHeartbeatStatus = Cache::get('bdcm_queue_health_heartbeat_status');
        $lastHeartbeatRequested = Cache::get('bdcm_queue_health_heartbeat_requested_at');
        $lastProcessedJob = $this->lastProcessedQueueJobTime();

        $cloudPanelCron = '* * * * * cd /home/hafsa_mart/htdocs/hafsamart.com && php artisan queue:work --stop-when-empty --sleep=3 --tries=3 >> /dev/null 2>&1';
        $schedulerCron = '* * * * * cd /home/hafsa_mart/htdocs/hafsamart.com && php artisan schedule:run >> /dev/null 2>&1';
        $supervisorCommand = 'php artisan queue:work --sleep=3 --tries=3 --timeout=90';
        $queueMessage = match (true) {
            $connection === 'sync' => 'Sync queue is active and runs jobs inline. Use database or Redis only if you need background processing for heavy campaigns.',
            ! $usableConnection => "QUEUE_CONNECTION={$connection} is not a supported queue connection here.",
            $connection === 'database' && ! $jobsTable => 'QUEUE_CONNECTION=database requires a jobs table.',
            $connection === 'database' && ! $failedJobsTable => 'QUEUE_CONNECTION=database should have a failed_jobs table for production visibility.',
            default => "QUEUE_CONNECTION={$connection} is configured.",
        };
        $workerDetected = $connection === 'sync' || filled($lastHeartbeat) || filled($lastProcessedJob);
        $workerMessage = $connection === 'sync'
            ? 'Sync queue runs jobs inline, so a separate queue worker is not required.'
            : ($workerDetected
                ? ($lastHeartbeat ? 'Queue worker heartbeat detected.' : 'Recent processed queue activity detected.')
                : 'No recent BD Courier Manager queue heartbeat was processed yet. Run the queue worker cron or Supervisor, then run this health check again.');

        $checks = [
            $this->checkResult('Queue connection', $usableConnection ? 'ok' : 'failed', "QUEUE_CONNECTION={$connection}", $queueMessage, [
                'QUEUE_CONNECTION' => $connection,
            ]),
            $this->checkResult('Jobs table', $jobsTable ? 'ok' : ($connection === 'database' ? 'failed' : 'not_configured'), $jobsTable ? 'Exists' : 'Missing', $jobsTable ? 'Database queue jobs table exists.' : 'jobs table is required when QUEUE_CONNECTION=database.', [
                'Jobs table exists' => $jobsTable ? 'Yes' : 'No',
                'Pending jobs count' => $pendingJobs ?? 'Not available',
            ]),
            $this->checkResult('Failed jobs table', $failedJobsTable ? 'ok' : ($connection === 'database' ? 'failed' : 'not_configured'), $failedJobsTable ? 'Exists' : 'Missing', $failedJobsTable ? 'Failed jobs table exists.' : 'failed_jobs table is recommended for production.', [
                'Failed jobs table exists' => $failedJobsTable ? 'Yes' : 'No',
                'Failed jobs count' => $failedJobs ?? 'Not available',
            ]),
            $this->checkResult('Queue worker command', $workerCommandExists ? 'ok' : 'failed', $workerCommandExists ? 'Available' : 'Missing', $workerCommandExists ? 'queue:work command is available.' : 'Laravel queue:work command is missing.', [
                'CloudPanel/cPanel cron' => $cloudPanelCron,
                'Scheduler cron' => $schedulerCron,
                'VPS/Supervisor command' => $supervisorCommand,
            ]),
            $this->checkResult('BD Courier Manager heartbeat dispatch', $heartbeatDispatchError ? 'failed' : 'ok', $heartbeatDispatchError ? 'Failed' : ($runLiveChecks ? 'Queued' : 'Ready'), $heartbeatDispatchError ?: 'Health check can queue a harmless BD Courier Manager heartbeat job.', [
                'Last BD Courier Manager heartbeat requested' => $lastHeartbeatRequested ?: 'Not available',
                'Last BD Courier Manager heartbeat status' => $lastHeartbeatStatus ?: 'Not available',
            ]),
            $this->checkResult('Queue worker heartbeat', $workerDetected ? 'ok' : 'warning', $lastHeartbeat ?: ($connection === 'sync' ? 'Inline execution' : ($lastProcessedJob ?: 'Not detected')), $workerMessage, [
                'Last BD Courier Manager heartbeat requested' => $lastHeartbeatRequested ?: 'Not available',
                'Last BD Courier Manager heartbeat status' => $lastHeartbeatStatus ?: 'Not available',
                'Last BD Courier Manager heartbeat processed' => $lastHeartbeat ?: 'Not available',
                'Last processed queued SMS/campaign job' => $lastProcessedJob ?: 'Not available',
                'Pending jobs count' => $pendingJobs ?? 'Not available',
                'Failed jobs count' => $failedJobs ?? 'Not available',
            ]),
        ];
        $summaryChecks = array_filter($checks, fn (array $check): bool => $check['name'] !== 'Queue worker heartbeat');

        return [
            'title' => 'Queue Worker',
            'status' => $this->worstStatus($summaryChecks),
            'meta' => [
                'command' => "CloudPanel/cPanel queue cron:\n{$cloudPanelCron}\n\nScheduler cron:\n{$schedulerCron}\n\nVPS/Supervisor:\n{$supervisorCommand}",
            ],
            'checks' => $checks,
        ];
    }

    protected function lastProcessedQueueJobTime(): ?string
    {
        $times = [];

        if (Schema::hasTable('courier_sms_campaign_logs')) {
            $campaignLog = CourierSmsCampaignLog::query()
                ->whereIn('status', ['sent', 'failed', 'skipped'])
                ->latest('updated_at')
                ->first();

            if ($campaignLog?->updated_at) {
                $times[] = $campaignLog->updated_at;
            }
        }

        if (Schema::hasTable('courier_sms_logs')) {
            $smsLog = CourierSmsLog::query()
                ->whereIn('status', ['sent', 'delivered', 'failed', 'skipped'])
                ->latest('updated_at')
                ->first();

            if ($smsLog?->updated_at) {
                $times[] = $smsLog->updated_at;
            }
        }

        return collect($times)
            ->sortDesc()
            ->first()
            ?->format('Y-m-d H:i:s');
    }

    protected function lastQueueHeartbeatTime(): ?string
    {
        $processedAt = Cache::get('bdcm_queue_health_heartbeat_processed_at')
            ?: Cache::get('bdcm_queue_worker_heartbeat_at')
            ?: Cache::get('bdcm_queue_last_worker_heartbeat_at');

        if (! $processedAt) {
            return null;
        }

        $timestamp = strtotime((string) $processedAt);

        if (! $timestamp || $timestamp < now()->subMinutes(15)->timestamp) {
            return null;
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    protected function schedulerChecks(bool $runLiveChecks = false): array
    {
        $commands = Artisan::all();
        $syncExists = array_key_exists('courier:sync-status', $commands);
        $scheduleExists = array_key_exists('schedule:run', $commands);
        $lastRun = Cache::get('bdcm_scheduler_last_run_at');

        if ($runLiveChecks && $scheduleExists) {
            $lastRun = now()->toDateTimeString();
            Cache::put('bdcm_scheduler_last_run_at', $lastRun, now()->addDays(7));
        }

        $checks = [
            $this->checkResult('Courier sync command', $syncExists ? 'ok' : 'failed', $syncExists ? 'Available' : 'Missing', 'courier:sync-status', []),
            $this->checkResult('Laravel scheduler command', $scheduleExists ? 'ok' : 'failed', $scheduleExists ? 'Available' : 'Missing', 'schedule:run', []),
            $this->checkResult('Last schedule readiness check', $lastRun ? 'ok' : 'not_configured', $lastRun ?: 'Not detected', $lastRun ? 'Health check confirmed scheduler prerequisites recently.' : 'Cron may be configured, but no local readiness marker is recorded yet. Click Run Health Check after adding cron.', []),
            $this->checkResult('Cron command', 'ok', 'Server cron', '* * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1', []),
        ];

        return [
            'title' => 'Scheduler / Cron',
            'status' => $this->worstStatus($checks),
            'meta' => [
                'command' => '* * * * * php ' . base_path('artisan') . ' schedule:run >> /dev/null 2>&1',
            ],
            'checks' => $checks,
        ];
    }

    protected function webhookChecks(SteadfastsConfig $config): array
    {
        $publicUrlWarning = $this->publicUrlWarning();
        $couriers = [
            'steadfast' => ['name' => 'SteadFast', 'route' => 'steadfast.webhooks.steadfast', 'enabled' => (bool) $config->steadfast_webhook_enabled, 'secret' => $config->steadfast_webhook_secret],
            'pathao' => ['name' => 'Pathao', 'route' => 'steadfast.webhooks.pathao', 'enabled' => (bool) $config->pathao_webhook_enabled, 'secret' => $config->pathao_webhook_secret],
            'redx' => ['name' => 'RedX', 'route' => 'steadfast.webhooks.redx', 'enabled' => (bool) $config->redx_webhook_enabled, 'secret' => $config->redx_webhook_token],
            'carrybee' => ['name' => 'CarryBee', 'route' => 'steadfast.webhooks.carrybee', 'enabled' => (bool) $config->carrybee_webhook_enabled, 'secret' => $config->carrybee_webhook_secret],
        ];

        $checks = [];

        foreach ($couriers as $key => $courier) {
            $routeExists = Route::has($courier['route']);
            $lastLog = Schema::hasTable('courier_webhook_logs')
                ? CourierWebhookLog::query()->where('courier', $key)->latest('id')->first()
                : null;

            $details = [
                'URL' => $routeExists ? route($courier['route']) : 'Route missing',
                'Enabled' => $courier['enabled'] ? 'Yes' : 'No',
                'Secret' => filled($courier['secret']) ? 'Configured' : 'Not configured',
                'Last webhook' => $lastLog?->created_at?->format('Y-m-d H:i:s') ?: 'Never',
                'Last result' => $lastLog ? ($lastLog->processed ? 'Processed' : 'Failed/Pending') : 'No logs',
            ];

            $status = ! $routeExists ? 'failed' : ($publicUrlWarning ? 'warning' : ($courier['enabled'] ? 'ok' : 'not_configured'));
            $message = $publicUrlWarning ?: ($courier['enabled'] ? 'Webhook route is ready.' : 'Webhook route exists, but webhook is not enabled in settings.');

            $checks[] = $this->checkResult($courier['name'], $status, $status === 'ok' ? 'Ready' : ucfirst(str_replace('_', ' ', $status)), $message, $details);
        }

        return [
            'title' => 'Webhook Readiness',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function trackingChecks(SteadfastsConfig $config): array
    {
        $checks = [
            $this->checkResult('Public tracking route', Route::has('steadfast.public-tracking.index') ? 'ok' : 'failed', Route::has('steadfast.public-tracking.index') ? 'Available' : 'Missing', Route::has('steadfast.public-tracking.index') ? route('steadfast.public-tracking.index') : 'Route missing.', []),
            $this->checkResult('Public tracking enabled', $config->public_tracking_enabled ? 'ok' : 'warning', $config->public_tracking_enabled ? 'Enabled' : 'Disabled', 'Customers can use /track-order when enabled.', []),
            $this->checkResult('OTP table', Schema::hasTable('courier_tracking_otps') ? 'ok' : 'failed', Schema::hasTable('courier_tracking_otps') ? 'Exists' : 'Missing', 'courier_tracking_otps', []),
            $this->checkResult('Internal tracking route', Route::has('steadfast.tracking.index') ? 'ok' : 'failed', Route::has('steadfast.tracking.index') ? 'Available' : 'Missing', Route::has('steadfast.tracking.index') ? route('steadfast.tracking.index') : 'Route missing.', []),
            $this->checkResult('Timeline service', class_exists(\Khairulkabir\Steadfast\Services\CourierTimelineService::class) ? 'ok' : 'failed', 'Service', \Khairulkabir\Steadfast\Services\CourierTimelineService::class, []),
        ];

        return [
            'title' => 'Tracking Pages',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function databaseChecks(): array
    {
        $baseTables = [
            'steadfasts',
            'steadfasts_translations',
            'steadfasts_configs',
        ];

        $required = [
            ...$baseTables,
            'courier_timeline_logs',
            'courier_webhook_logs',
            'courier_sms_logs',
            'courier_tracking_otps',
        ];

        if (config('queue.default') === 'database') {
            $required[] = 'jobs';
            $required[] = 'failed_jobs';
        }

        $checks = [];

        foreach ($required as $table) {
            $exists = Schema::hasTable($table);
            $checks[] = $this->checkResult(
                $table,
                $exists ? 'ok' : 'failed',
                $exists ? 'Exists' : 'Missing',
                $exists
                    ? 'Database table is ready.'
                    : (in_array($table, $baseTables, true)
                        ? 'Required BD Courier Manager table is missing. Run repair migration steps from documentation.'
                        : 'Run migrations before using this feature.'),
                []
            );
        }

        return [
            'title' => 'Database & Migrations',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function systemChecks(): array
    {
        $appUrl = (string) config('app.url');
        $environment = app()->environment();
        $debug = (bool) config('app.debug');
        $storageWritable = is_writable(storage_path());
        $cacheWritable = is_writable(base_path('bootstrap/cache'));

        $checks = [
            $this->checkResult('Storage writable', $storageWritable ? 'ok' : 'failed', $storageWritable ? 'Writable' : 'Not writable', storage_path(), []),
            $this->checkResult('Bootstrap cache writable', $cacheWritable ? 'ok' : 'failed', $cacheWritable ? 'Writable' : 'Not writable', base_path('bootstrap/cache'), []),
            $this->checkResult('APP_URL', filled($appUrl) ? ($this->publicUrlWarning() ? 'warning' : 'ok') : 'failed', $appUrl ?: 'Missing', filled($appUrl) ? ($this->publicUrlWarning() ?: 'APP_URL is configured.') : 'Set APP_URL in .env.', []),
            $this->checkResult('APP_ENV', $environment === 'production' ? 'ok' : 'warning', $environment, $environment === 'production' ? 'Production environment.' : 'Use production environment on a live site.', []),
            $this->checkResult('APP_DEBUG', $debug && $environment === 'production' ? 'failed' : ($debug ? 'warning' : 'ok'), $debug ? 'Enabled' : 'Disabled', $debug ? 'Disable APP_DEBUG on production.' : 'Debug mode is off.', []),
            $this->checkResult('Config cached', app()->configurationIsCached() ? 'ok' : 'warning', app()->configurationIsCached() ? 'Cached' : 'Not cached', 'Use config cache on production after final settings are stable.', []),
            $this->checkResult('Routes cached', app()->routesAreCached() ? 'ok' : 'warning', app()->routesAreCached() ? 'Cached' : 'Not cached', 'Route cache is optional during development.', []),
        ];

        return [
            'title' => 'System Readiness',
            'status' => $this->worstStatus($checks),
            'checks' => $checks,
        ];
    }

    protected function publicUrlWarning(): ?string
    {
        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);

        if (! str_starts_with($url, 'https://')) {
            return 'Webhook requires a public HTTPS APP_URL. Localhost/test URLs cannot be reached by courier servers.';
        }

        if (in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with((string) $host, '.test')) {
            return 'Webhook requires a public HTTPS URL. Localhost/test URLs cannot be reached by courier servers.';
        }

        return null;
    }

    protected function summary(array $sections): array
    {
        $mainSectionKeys = ['couriers', 'sms', 'queue', 'scheduler', 'webhooks', 'tracking'];
        $mainStatuses = collect($mainSectionKeys)
            ->map(fn (string $sectionKey) => $sections[$sectionKey]['status'] ?? 'warning')
            ->all();
        $advisoryChecks = $this->advisoryChecks($sections, $mainSectionKeys);
        $statuses = $mainStatuses;
        $errors = count(array_filter($statuses, fn ($status) => $status === 'failed'));
        $warnings = count(array_filter($statuses, fn ($status) => $status === 'warning'));
        $notConfigured = count(array_filter($statuses, fn ($status) => $status === 'not_configured'));
        $overall = $errors > 0 ? 'failed' : ($warnings > 0 || $notConfigured > 0 ? 'warning' : 'ok');

        return [
            'overall' => $overall,
            'errors' => $errors,
            'warnings' => $warnings,
            'not_configured' => $notConfigured,
            'advisory_checks' => $advisoryChecks,
            'advisory_count' => count($advisoryChecks),
            'cards' => [
                ['label' => 'Overall Status', 'value' => ucfirst($overall), 'status' => $overall],
                ['label' => 'Couriers Ready', 'value' => $this->readyCouriers($sections['couriers']['checks'] ?? []), 'status' => $sections['couriers']['status'] ?? 'warning'],
                ['label' => 'SMS Gateway', 'value' => ucfirst($sections['sms']['status'] ?? 'warning'), 'status' => $sections['sms']['status'] ?? 'warning'],
                ['label' => 'Queue', 'value' => ucfirst($sections['queue']['status'] ?? 'warning'), 'status' => $sections['queue']['status'] ?? 'warning'],
                ['label' => 'Scheduler', 'value' => ucfirst($sections['scheduler']['status'] ?? 'warning'), 'status' => $sections['scheduler']['status'] ?? 'warning'],
                ['label' => 'Webhooks', 'value' => ucfirst($sections['webhooks']['status'] ?? 'warning'), 'status' => $sections['webhooks']['status'] ?? 'warning'],
                ['label' => 'Tracking Pages', 'value' => ucfirst($sections['tracking']['status'] ?? 'warning'), 'status' => $sections['tracking']['status'] ?? 'warning'],
            ],
        ];
    }

    protected function advisoryChecks(array $sections, array $mainSectionKeys): array
    {
        $advisories = [];

        foreach ($sections as $sectionKey => $section) {
            if (in_array($sectionKey, $mainSectionKeys, true)) {
                continue;
            }

            foreach ($section['checks'] ?? [] as $check) {
                $status = $check['status'] ?? 'warning';

                if ($status === 'ok') {
                    continue;
                }

                $advisories[] = [
                    'section' => $section['title'] ?? ucfirst((string) $sectionKey),
                    'name' => $check['name'] ?? 'Check',
                    'status' => $status,
                    'label' => $check['label'] ?? ucfirst(str_replace('_', ' ', $status)),
                    'message' => $check['message'] ?? '',
                ];
            }
        }

        return $advisories;
    }

    protected function readyCouriers(array $checks): string
    {
        $ready = count(array_filter($checks, fn ($check) => ($check['status'] ?? null) === 'ok'));
        $total = count($checks);

        return "{$ready}/{$total}";
    }

    protected function checkResult(string $name, string $status, string $label, string $message, array $details = []): array
    {
        return compact('name', 'status', 'label', 'message', 'details');
    }

    protected function worstStatus(array $checks): string
    {
        $order = ['failed' => 4, 'warning' => 3, 'not_configured' => 2, 'ok' => 1];
        $worst = 'ok';

        foreach ($checks as $check) {
            $status = $check['status'] ?? 'warning';

            if (($order[$status] ?? 3) > ($order[$worst] ?? 1)) {
                $worst = $status;
            }
        }

        return $worst;
    }
}
