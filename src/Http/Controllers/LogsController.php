<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\CourierWebhookLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Webhooks\CourierWebhookProcessor;

class LogsController extends BaseController
{
    public function sms(Request $request)
    {
        $this->pageTitle('Courier SMS Logs');

        $query = CourierSmsLog::query()
            ->with(['template', 'order'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query
                    ->where('phone', 'like', "%{$search}%")
                    ->orWhere('status_key', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::logs.sms', [
            'logs' => $query->paginate(20)->withQueryString(),
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    public function courier(Request $request)
    {
        $this->pageTitle('Courier Status Logs');

        $query = Steadfast::query()
            ->with(['order.shippingAddress', 'order.billingAddress', 'order.user'])
            ->latest('id');

        if ($status = $request->string('status')->toString()) {
            $query->where('stdf_delivery_status', $status);
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query
                    ->where('steadfast_consignment_id', 'like', "%{$search}%")
                    ->orWhere('tracking_code', 'like', "%{$search}%")
                    ->orWhere('error', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::logs.courier', [
            'parcels' => $query->paginate(20)->withQueryString(),
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    public function webhooks(Request $request)
    {
        $this->pageTitle('Courier Webhook Logs');

        $query = CourierWebhookLog::query()
            ->with(['order', 'parcel'])
            ->latest('id');

        if ($courier = $request->string('courier')->toString()) {
            $query->where('courier', $courier);
        }

        if ($event = $request->string('event')->toString()) {
            $query->where('event', 'like', "%{$event}%");
        }

        if ($status = $request->string('status')->toString()) {
            match ($status) {
                'processed' => $query->where('processed', true),
                'failed_webhook' => $query->where('processed', false),
                'sms' => $query->where('sms_sent', true),
                default => $query->where('new_status', $status),
            };
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($query) use ($search) {
                $query
                    ->where('consignment_id', 'like', "%{$search}%")
                    ->orWhere('merchant_order_id', 'like', "%{$search}%")
                    ->orWhere('tracking_message', 'like', "%{$search}%")
                    ->orWhere('error_message', 'like', "%{$search}%");
            });
        }

        $baseQuery = CourierWebhookLog::query();

        return view('plugins/steadfast::logs.webhooks', [
            'logs' => $query->paginate(20)->withQueryString(),
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'processed' => (clone $baseQuery)->where('processed', true)->count(),
                'failed' => (clone $baseQuery)->where('processed', false)->count(),
                'sms' => (clone $baseQuery)->where('sms_sent', true)->count(),
                'last' => (clone $baseQuery)->latest('id')->value('created_at'),
            ],
            'courierStats' => CourierWebhookLog::query()
                ->selectRaw('courier, count(*) as total, sum(case when processed = 1 then 1 else 0 end) as processed_total')
                ->groupBy('courier')
                ->get(),
            'selectedCourier' => $courier,
            'selectedEvent' => $event,
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    public function retryWebhook(CourierWebhookLog $log, CourierWebhookProcessor $processor)
    {
        $newLog = $processor->retry($log);

        return redirect()
            ->route('steadfast.logs.webhooks')
            ->with($newLog->processed ? 'success_msg' : 'error_msg', $newLog->processed ? 'Webhook retried successfully.' : ($newLog->error_message ?: 'Webhook retry failed.'));
    }
}
