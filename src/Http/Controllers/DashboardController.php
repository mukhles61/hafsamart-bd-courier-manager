<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierSmsLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\CourierManager;

class DashboardController extends BaseController
{
    public function index(CourierManager $courierManager)
    {
        $this->pageTitle('BD Courier Manager');

        $ordersQuery = Order::query()->where('is_finished', 1);
        $currentMonthParcels = Steadfast::query()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);

        $sentToCourier = Steadfast::query()->where('steadfast_is_sent', true)->count();
        $delivered = Steadfast::query()->whereIn('courier_status', [CourierStatusEnum::Delivered->value, CourierStatusEnum::PartialDelivered->value])->count();
        $returned = Steadfast::query()->whereIn('courier_status', [CourierStatusEnum::Returned->value, CourierStatusEnum::Cancelled->value])->count();
        $failed = Steadfast::query()->where('courier_status', CourierStatusEnum::Failed->value)->count();
        $totalCourier = max(1, Steadfast::query()->where('steadfast_is_sent', true)->count());

        $deliveryRate = round(($delivered / $totalCourier) * 100, 1);
        $drivers = collect($courierManager->drivers());
        $enabledDriverCodes = collect($courierManager->enabledDrivers())->pluck('code')->all();

        $courierBalances = $drivers->map(function (array $driver) use ($currentMonthParcels, $enabledDriverCodes) {
            $code = $driver['code'];
            $driverQuery = Steadfast::query()
                ->where('steadfast_is_sent', true)
                ->where(function ($query) use ($code) {
                    $query->where('courier_driver', $code);

                    if ($code === 'steadfast') {
                        $query->orWhereNull('courier_driver')->orWhere('courier_driver', '');
                    }
                });

            $monthQuery = (clone $currentMonthParcels)
                ->where('steadfast_is_sent', true)
                ->where(function ($query) use ($code) {
                    $query->where('courier_driver', $code);

                    if ($code === 'steadfast') {
                        $query->orWhereNull('courier_driver')->orWhere('courier_driver', '');
                    }
                });

            return [
                'name' => $driver['name'],
                'accent' => match ($code) {
                    'steadfast' => 'green',
                    'pathao' => 'blue',
                    'redx' => 'red',
                    'ecourier' => 'teal',
                    default => 'blue',
                },
                'balance' => null,
                'on_hold' => (clone $driverQuery)
                    ->whereNotIn('courier_status', [
                        CourierStatusEnum::Delivered->value,
                        CourierStatusEnum::PartialDelivered->value,
                        CourierStatusEnum::Cancelled->value,
                        CourierStatusEnum::Returned->value,
                    ])
                    ->sum('steadfast_amount'),
                'available' => null,
                'used_mtd' => $monthQuery->sum('steadfast_amount'),
                'status' => in_array($code, $enabledDriverCodes, true) ? 'Connected' : 'Next phase',
            ];
        })->all();

        return view('plugins/steadfast::dashboard.index', [
            'cards' => [
                'today_orders' => (clone $ordersQuery)->whereDate('created_at', today())->count(),
                'total_orders' => (clone $ordersQuery)->count(),
                'sent_to_courier' => $sentToCourier,
                'out_for_delivery' => Steadfast::query()->whereIn('courier_status', [
                    CourierStatusEnum::OutForDelivery->value,
                    CourierStatusEnum::InTransit->value,
                    CourierStatusEnum::Picked->value,
                ])->count(),
                'delivered' => $delivered,
                'returned' => $returned,
                'failed' => $failed,
                'sms_sent' => CourierSmsLog::query()->whereIn('status', ['queued', 'sent', 'delivered'])->count(),
                'sms_failed' => CourierSmsLog::query()->where('status', 'failed')->count(),
            ],
            'courierBalances' => $courierBalances,
            'deliveryRate' => $deliveryRate,
        ]);
    }
}
