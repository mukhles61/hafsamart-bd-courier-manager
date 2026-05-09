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
        $currentMonthParcels = Steadfast::query()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);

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

        $recentCourierOrders = Steadfast::query()
            ->with(['order.shippingAddress', 'order.billingAddress', 'order.user'])
            ->latest('id')
            ->limit(8)
            ->get();

        $recentSmsLogs = CourierSmsLog::query()
            ->with(['template', 'order'])
            ->latest('id')
            ->limit(8)
            ->get();

        $sentToCourier = Steadfast::query()->where('steadfast_is_sent', true)->count();
        $delivered = Steadfast::query()->whereIn('stdf_delivery_status', ['delivered', 'partial_delivered'])->count();
        $returned = Steadfast::query()->whereIn('stdf_delivery_status', ['returned', 'cancelled'])->count();
        $failed = Steadfast::query()->whereIn('stdf_delivery_status', ['error', 'failed'])->count();
        $totalCourier = max(1, Steadfast::query()->where('steadfast_is_sent', true)->count());

        $codUsedThisMonth = (clone $currentMonthParcels)->sum('steadfast_amount');
        $codOnHold = Steadfast::query()
            ->where('steadfast_is_sent', true)
            ->whereNotIn('stdf_delivery_status', ['delivered', 'partial_delivered', 'cancelled', 'returned'])
            ->sum('steadfast_amount');

        $attentionRequired = [
            [
                'label' => 'Orders not sent to courier',
                'count' => max(0, (clone $ordersQuery)->count() - $sentToCourier),
                'tone' => 'yellow',
                'url' => route('steadfast.index'),
            ],
            [
                'label' => 'Sent without tracking ID',
                'count' => Steadfast::query()
                    ->where('steadfast_is_sent', true)
                    ->where(function ($query) {
                        $query->whereNull('steadfast_consignment_id')->orWhere('steadfast_consignment_id', '');
                    })
                    ->count(),
                'tone' => 'red',
                'url' => route('steadfast.logs.courier'),
            ],
            [
                'label' => 'SMS failed',
                'count' => CourierSmsLog::query()->where('status', 'failed')->count(),
                'tone' => 'red',
                'url' => route('steadfast.logs.sms', ['status' => 'failed']),
            ],
            [
                'label' => 'Courier errors',
                'count' => Steadfast::query()->whereNotNull('error')->where('error', '!=', '')->count(),
                'tone' => 'red',
                'url' => route('steadfast.logs.courier'),
            ],
        ];

        $deliveryRate = round(($delivered / $totalCourier) * 100, 1);

        return view('plugins/steadfast::dashboard.index', [
            'cards' => [
                'today_orders' => (clone $ordersQuery)->whereDate('created_at', today())->count(),
                'total_orders' => (clone $ordersQuery)->count(),
                'sent_to_courier' => $sentToCourier,
                'out_for_delivery' => Steadfast::query()->whereIn('stdf_delivery_status', ['out_for_delivery', 'in_transit', 'picked'])->count(),
                'delivered' => $delivered,
                'returned' => $returned,
                'failed' => $failed,
                'sms_sent' => CourierSmsLog::query()->whereIn('status', ['queued', 'sent', 'delivered'])->count(),
                'sms_failed' => CourierSmsLog::query()->where('status', 'failed')->count(),
            ],
            'courierBalances' => [
                [
                    'name' => 'SteadFast',
                    'accent' => 'green',
                    'balance' => null,
                    'on_hold' => $codOnHold,
                    'available' => null,
                    'used_mtd' => $codUsedThisMonth,
                    'status' => 'Connected',
                ],
                [
                    'name' => 'Pathao',
                    'accent' => 'blue',
                    'balance' => null,
                    'on_hold' => 0,
                    'available' => null,
                    'used_mtd' => 0,
                    'status' => 'Next phase',
                ],
                [
                    'name' => 'RedX',
                    'accent' => 'red',
                    'balance' => null,
                    'on_hold' => 0,
                    'available' => null,
                    'used_mtd' => 0,
                    'status' => 'Next phase',
                ],
                [
                    'name' => 'eCourier',
                    'accent' => 'teal',
                    'balance' => null,
                    'on_hold' => 0,
                    'available' => null,
                    'used_mtd' => 0,
                    'status' => 'Next phase',
                ],
            ],
            'attentionRequired' => $attentionRequired,
            'deliveryRate' => $deliveryRate,
            'statusCounts' => $statusCounts,
            'smsCounts' => $smsCounts,
            'recentOrders' => $recentOrders,
            'recentCourierOrders' => $recentCourierOrders,
            'recentSmsLogs' => $recentSmsLogs,
        ]);
    }
}
