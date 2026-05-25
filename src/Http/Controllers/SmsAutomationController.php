<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierSmsTemplate;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Khairulkabir\Steadfast\Services\Sms\CourierSmsTemplateRenderer;
use Khairulkabir\Steadfast\Services\Sms\SmsGatewayBridge;

class SmsAutomationController extends BaseController
{
    public function index()
    {
        $this->pageTitle('SMS Automation');

        $this->ensureDefaultTemplates();

        return view('plugins/steadfast::sms.index', [
            'templates' => CourierSmsTemplate::query()
                ->orderByRaw("FIELD(status_key, '" . implode("','", array_keys(CourierStatusEnum::labels())) . "')")
                ->get(),
            'logsCount' => CourierSmsLog::query()->count(),
            'failedLogsCount' => CourierSmsLog::query()->where('status', 'failed')->count(),
            'statusLabels' => CourierStatusEnum::labels(),
            'variables' => CourierSmsTemplateRenderer::VARIABLES,
            'gatewaySettingsUrl' => Route::has('sms-gateways.settings.edit') ? route('sms-gateways.settings.edit') : '#',
            'gatewayAvailable' => class_exists(\Botble\SmsGateways\Services\SmsDispatcher::class) && is_plugin_active('sms-gateways'),
        ]);
    }

    public function update(Request $request)
    {
        $statusKeys = array_keys(CourierStatusEnum::labels());

        $data = $request->validate([
            'templates' => ['required', 'array'],
            'templates.*.status_key' => ['required', Rule::in($statusKeys)],
            'templates.*.title' => ['required', 'string', 'max:255'],
            'templates.*.message' => ['required', 'string', 'max:480'],
            'templates.*.is_enabled' => ['nullable', 'boolean'],
            'templates.*.send_once' => ['nullable', 'boolean'],
        ]);

        foreach ($data['templates'] as $templateData) {
            CourierSmsTemplate::query()->updateOrCreate(
                ['status_key' => $templateData['status_key']],
                [
                    'title' => $templateData['title'],
                    'message' => $templateData['message'],
                    'is_enabled' => (bool) ($templateData['is_enabled'] ?? false),
                    'send_once' => (bool) ($templateData['send_once'] ?? false),
                ]
            );
        }

        app(CourierActivityLogger::class)->log('update_sms_automation', 'sms_automation', null, [
            'template_count' => count($data['templates']),
            'enabled_count' => collect($data['templates'])->filter(fn ($template) => (bool) ($template['is_enabled'] ?? false))->count(),
        ]);

        return redirect()->back()->with('success_msg', 'Courier SMS templates updated successfully.');
    }

    public function test(Request $request, SmsGatewayBridge $bridge)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:480'],
        ]);

        $log = $bridge->sendRaw(
            phone: $data['phone'],
            message: $data['message'],
            statusKey: 'test',
        );

        app(CourierActivityLogger::class)->log('send_test_sms', 'sms', $log, [
            'phone' => $data['phone'],
            'provider' => 'sms-gateways',
            'status' => $log->status,
        ]);

        if ($log->status === 'failed') {
            return redirect()->back()->withErrors($log->response ?: 'Test SMS failed.');
        }

        return redirect()->back()->with('success_msg', 'Test SMS queued through SMS Gateways.');
    }

    protected function ensureDefaultTemplates(): void
    {
        foreach (CourierStatusEnum::labels() as $statusKey => $label) {
            CourierSmsTemplate::query()->firstOrCreate(
                ['status_key' => $statusKey],
                [
                    'title' => $label,
                    'message' => 'Hi {customer_name}, your order {order_id} is now {shipping_status}. Courier: {courier_name}. Tracking: {tracking_id}.',
                    'is_enabled' => false,
                    'send_once' => true,
                ]
            );
        }
    }
}
