<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Illuminate\Support\Facades\DB;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\Steadfast;

class DashboardController extends BaseController
{
    public function index()
    {
        $this->pageTitle('BD Courier Manager');

        $ordersQuery = Order::query()->where('is_finished', 1);

        $statusCounts = (clone $ordersQuery)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $smsCounts = CourierSmsLog::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentOrders = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->where('is_finished', 1)
            ->latest('id')
            ->limit(8)
            ->get();

        $recentSmsLogs = CourierSmsLog::query()
            ->with(['template', 'order'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('plugins/steadfast::dashboard.index', [
            'cards' => [
                'today_orders' => (clone $ordersQuery)->whereDate('created_at', today())->count(),
                'total_orders' => (clone $ordersQuery)->count(),
                'sent_to_courier' => Steadfast::query()->where('steadfast_is_sent', true)->count(),
                'delivered' => Steadfast::query()->whereIn('stdf_delivery_status', ['delivered', 'partial_delivered'])->count(),
                'returned' => Steadfast::query()->whereIn('stdf_delivery_status', ['returned', 'cancelled'])->count(),
                'sms_sent' => CourierSmsLog::query()->whereIn('status', ['queued', 'sent', 'delivered'])->count(),
                'sms_failed' => CourierSmsLog::query()->where('status', 'failed')->count(),
            ],
            'statusCounts' => $statusCounts,
            'smsCounts' => $smsCounts,
            'recentOrders' => $recentOrders,
            'recentSmsLogs' => $recentSmsLogs,
        ]);
    }
}
