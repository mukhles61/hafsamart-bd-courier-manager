<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Facades\PageTitle;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\Sms\SmsFailureAlertService;

class SmsFailureAlertController extends BaseController
{
    public function index(SmsFailureAlertService $alerts)
    {
        PageTitle::setTitle('SMS Failure Alerts');

        return view('plugins/steadfast::sms-failure-alerts.index', [
            'config' => $alerts->settings(),
            'gatewayAvailable' => class_exists(\Botble\SmsGateways\Services\SmsDispatcher::class)
                && is_plugin_active('sms-gateways'),
            'smsLogsUrl' => Route::has('steadfast.logs.sms') ? route('steadfast.logs.sms') : null,
        ]);
    }

    public function update(Request $request, SmsFailureAlertService $alerts, CourierActivityLogger $activityLogger)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'alert_email' => ['nullable', 'email', 'max:191'],
            'failure_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'cooldown_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $enabled = $request->boolean('enabled');

        if ($enabled && empty($data['alert_email'])) {
            return back()
                ->withInput()
                ->withErrors(['alert_email' => 'An alert email address is required while alerts are enabled.']);
        }

        $alerts->saveSettings([
            'enabled' => $enabled,
            'alert_email' => $data['alert_email'] ?? null,
            'failure_threshold' => (int) $data['failure_threshold'],
            'cooldown_minutes' => (int) $data['cooldown_minutes'],
        ]);

        $activityLogger->log('update_sms_failure_alerts', 'sms_failure_alerts', null, [
            'enabled' => $enabled,
            'threshold' => (int) $data['failure_threshold'],
            'cooldown_minutes' => (int) $data['cooldown_minutes'],
            'has_email' => ! empty($data['alert_email']),
        ]);

        return back()->with('success_msg', 'SMS failure alert settings saved.');
    }

    public function test(Request $request, SmsFailureAlertService $alerts)
    {
        $data = $request->validate([
            'test_email' => ['nullable', 'email', 'max:191'],
        ]);

        $to = $data['test_email'] ?: ($alerts->settings()->alert_email ?: config('mail.from.address'));

        if (! $to) {
            return back()->withErrors('Set and save an alert email address first, or enter one to test.');
        }

        $result = $alerts->sendTestAlert($to);

        if (! ($result['ok'] ?? false)) {
            return back()->withErrors('Test alert could not be sent: ' . ($result['error'] ?? 'unknown error'));
        }

        return back()->with('success_msg', 'Test alert sent to ' . $to . '.');
    }
}
