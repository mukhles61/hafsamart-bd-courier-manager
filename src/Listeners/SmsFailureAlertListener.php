<?php

namespace Khairulkabir\Steadfast\Listeners;

use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\Services\Sms\SmsFailureAlertService;
use Throwable;

/**
 * Bridges the SMS Gateways plugin's own lifecycle events to
 * SmsFailureAlertService, without touching that plugin.
 *
 * Wired in SteadfastServiceProvider via Event::listen() against
 * `Botble\SmsGateways\Events\SmsFailed` and `...\SmsSent`, guarded by
 * class_exists() + is_plugin_active('sms-gateways'). Both handlers accept the
 * event as a loosely-typed object so this class still autoloads (e.g. for
 * `php artisan` / composer) even when the SMS Gateways plugin is absent.
 *
 * These run inside the gateway's synchronous send transaction, so nothing here
 * may throw: the service already swallows its own errors, and each handler adds
 * a final guard.
 */
class SmsFailureAlertListener
{
    public function __construct(protected SmsFailureAlertService $service)
    {
    }

    /** @param object $event Botble\SmsGateways\Events\SmsFailed */
    public function handleFailed(object $event): void
    {
        try {
            if (isset($event->log)) {
                $this->service->recordFailure($event->log);
            }
        } catch (Throwable $e) {
            Log::warning('[bd-courier-manager] SmsFailureAlertListener::handleFailed error', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** @param object $event Botble\SmsGateways\Events\SmsSent */
    public function handleSent(object $event): void
    {
        try {
            $this->service->recordSuccess();
        } catch (Throwable $e) {
            Log::warning('[bd-courier-manager] SmsFailureAlertListener::handleSent error', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
