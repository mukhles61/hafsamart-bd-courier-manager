<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Facades\PageTitle;
use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\PaymentAutomationLog;

class PaymentLogsController extends BaseController
{
    public function index(Request $request)
    {
        PageTitle::setTitle('Payment Logs');

        $query = PaymentAutomationLog::query()->with('order')->latest();

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        foreach (['action', 'reason', 'courier', 'trigger_source', 'new_payment_status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($query) use ($search): void {
                $query
                    ->where('order_code', 'like', "%{$search}%")
                    ->orWhere('order_id', $search)
                    ->orWhere('tracking_code', 'like', "%{$search}%")
                    ->orWhere('consignment_id', 'like', "%{$search}%");
            });
        }

        return view('plugins/steadfast::payment-logs.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'filters' => $request->only(['date_from', 'date_to', 'action', 'reason', 'courier', 'trigger_source', 'new_payment_status', 'search']),
        ]);
    }
}
