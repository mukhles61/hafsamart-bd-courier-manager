<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierTimelineLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Services\Tracking\PublicTrackingService;
use Khairulkabir\Steadfast\Support\OrderContact;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class InternalTrackingController extends BaseController
{
    public function index(PublicTrackingService $tracking)
    {
        $this->pageTitle('Internal Tracking');

        return view('plugins/steadfast::tracking.search', [
            'recentSearches' => collect(session('bdcm_internal_tracking_recent', [])),
            'publicTrackingUrl' => url('track-order'),
            'config' => $tracking->config(),
        ]);
    }

    public function orders(Request $request, PublicTrackingService $tracking)
    {
        $this->pageTitle('Internal Tracking');

        $phone = PhoneNumber::normalize($request->input('phone'));

        if (! $phone) {
            return redirect()
                ->route('steadfast.tracking.index')
                ->withErrors(['phone' => 'Please enter a valid Bangladesh mobile number.']);
        }

        $this->rememberSearch($phone);

        $ordersPaginator = $this->ordersForPhone($phone, $request);
        $orders = $ordersPaginator->getCollection();
        $this->attachParcels($orders);

        return view('plugins/steadfast::tracking.orders', [
            'phone' => $phone,
            'maskedPhone' => $tracking->maskPhone($phone),
            'orders' => $orders,
            'ordersPaginator' => $ordersPaginator,
            'summary' => $this->summaryForPhone($phone, $tracking),
            'statusLabels' => $this->statusLabels(),
            'statusTones' => $this->statusTones(),
            'tracking' => $tracking,
            'publicTrackingUrl' => url('track-order'),
            'dateWindow' => $request->input('date_window', '90'),
        ]);
    }

    public function show(int $order, Request $request, PublicTrackingService $tracking)
    {
        $this->pageTitle('Internal Tracking');

        $phone = PhoneNumber::normalize($request->input('phone'));

        if (! $phone) {
            return redirect()
                ->route('steadfast.tracking.index')
                ->withErrors(['phone' => 'Please search a phone number first.']);
        }

        $orderModel = $this->selectedOrder($phone, $order, collect());

        if (! $orderModel) {
            abort(404);
        }

        $parcel = Steadfast::query()->where('order_id', $orderModel->getKey())->first();
        $orderModel->setAttribute('courier_parcel', $parcel);

        return view('plugins/steadfast::tracking.internal', [
            'phone' => $phone,
            'maskedPhone' => $tracking->maskPhone($phone),
            'recentSearches' => collect(session('bdcm_internal_tracking_recent', [])),
            'selectedOrder' => $orderModel,
            'selectedParcel' => $parcel,
            'timeline' => $this->timelineForOrder($orderModel, $parcel, $tracking),
            'statusLabels' => $this->statusLabels(),
            'statusTones' => $this->statusTones(),
            'tracking' => $tracking,
            'publicTrackingUrl' => url('track-order'),
        ]);
    }

    public function clearRecent(): RedirectResponse
    {
        session()->forget('bdcm_internal_tracking_recent');

        return redirect()->route('steadfast.tracking.index');
    }

    protected function ordersForPhone(string $phone, Request $request): LengthAwarePaginator
    {
        $phoneTail = substr($phone, -10);
        $dateWindow = $request->input('date_window', '90');

        return Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user', 'products.product'])
            ->where('is_finished', 1)
            ->where(function ($query) use ($phoneTail): void {
                $query
                    ->whereHas('shippingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('billingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('user', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail));
            })
            ->when($dateWindow !== 'all', function ($query) use ($dateWindow): void {
                $days = max(1, (int) $dateWindow);
                $query->where('created_at', '>=', now()->subDays($days));
            })
            ->latest('created_at')
            ->paginate(8)
            ->withQueryString();
    }

    protected function selectedOrder(string $phone, int $selectedOrderId, Collection $orders): ?Order
    {
        if ($selectedOrderId > 0) {
            $order = Order::query()
                ->with(['shippingAddress', 'billingAddress', 'user', 'products.product', 'payment'])
                ->where('is_finished', 1)
                ->whereKey($selectedOrderId)
                ->first();

            if ($order && OrderContact::phone($order) === $phone) {
                return $order;
            }
        }

        $firstOrder = $orders->first();

        if (! $firstOrder) {
            return null;
        }

        return Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user', 'products.product', 'payment'])
            ->whereKey($firstOrder->getKey())
            ->first();
    }

    protected function attachParcels(Collection $orders): void
    {
        if ($orders->isEmpty()) {
            return;
        }

        $parcels = Steadfast::query()
            ->whereIn('order_id', $orders->pluck('id')->all())
            ->get()
            ->keyBy('order_id');

        $orders->each(fn (Order $order) => $order->setAttribute('courier_parcel', $parcels->get($order->getKey())));
    }

    protected function summaryForPhone(string $phone, PublicTrackingService $tracking): array
    {
        $phoneTail = substr($phone, -10);
        $orders = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->where('is_finished', 1)
            ->where(function ($query) use ($phoneTail): void {
                $query
                    ->whereHas('shippingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('billingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('user', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail));
            })
            ->get();

        $this->attachParcels($orders);
        $summary = $this->emptySummary();
        $summary['total'] = $orders->count();

        foreach ($orders as $order) {
            $status = $tracking->currentStatus($order);

            if ($status === CourierStatusEnum::Delivered->value) {
                $summary['delivered']++;
            } elseif ($status === CourierStatusEnum::Pending->value) {
                $summary['pending']++;
            } elseif ($status === CourierStatusEnum::SentToCourier->value) {
                $summary['sent_to_courier']++;
            } elseif ($status === CourierStatusEnum::OutForDelivery->value) {
                $summary['out_for_delivery']++;
            } elseif ($status === CourierStatusEnum::InTransit->value) {
                $summary['in_transit']++;
            } elseif ($status === CourierStatusEnum::Returned->value) {
                $summary['returned']++;
            } elseif ($status === CourierStatusEnum::Cancelled->value) {
                $summary['cancelled']++;
            }
        }

        return $summary;
    }

    protected function emptySummary(): array
    {
        return [
            'total' => 0,
            'delivered' => 0,
            'pending' => 0,
            'sent_to_courier' => 0,
            'out_for_delivery' => 0,
            'in_transit' => 0,
            'returned' => 0,
            'cancelled' => 0,
        ];
    }

    protected function timelineForOrder(Order $order, ?Steadfast $parcel, PublicTrackingService $tracking): Collection
    {
        $logs = CourierTimelineLog::query()
            ->where('order_id', $order->getKey())
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        if ($logs->isNotEmpty()) {
            return $logs->map(fn (CourierTimelineLog $log) => [
                'title' => $log->title ?: ($this->statusLabels()[$log->normalized_status] ?? 'Tracking Update'),
                'description' => $log->description ?: 'Courier tracking status was updated.',
                'status' => $log->normalized_status ?: $log->event_key,
                'tone' => $this->statusTones()[$log->normalized_status] ?? 'gray',
                'source' => $log->source ?: $log->courier ?: 'system',
                'courier' => $tracking->courierName($log->courier ?: $parcel?->courier_driver),
                'tracking_id' => $log->tracking_id ?: $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id,
                'occurred_at' => $log->occurred_at ?: $log->created_at,
            ]);
        }

        $fallback = collect([
            [
                'title' => 'Order Placed',
                'description' => 'Order was created in the store.',
                'status' => 'order_placed',
                'tone' => 'blue',
                'source' => 'system',
                'courier' => '-',
                'tracking_id' => null,
                'occurred_at' => $order->created_at,
            ],
        ]);

        if ($parcel?->steadfast_is_sent) {
            $fallback->prepend([
                'title' => $tracking->statusLabel($tracking->currentStatus($order)),
                'description' => 'Parcel has courier tracking information available.',
                'status' => $tracking->currentStatus($order),
                'tone' => $tracking->statusTone($tracking->currentStatus($order)),
                'source' => 'courier',
                'courier' => $tracking->courierName($parcel->courier_driver),
                'tracking_id' => $parcel->tracking_code ?: $parcel->steadfast_consignment_id,
                'occurred_at' => $parcel->updated_at ?: $parcel->created_at,
            ]);
        }

        return $fallback;
    }

    protected function rememberSearch(string $phone): void
    {
        $recent = collect(session('bdcm_internal_tracking_recent', []))
            ->reject(fn (array $item) => ($item['phone'] ?? null) === $phone)
            ->prepend([
                'phone' => $phone,
                'searched_at' => now()->toDateTimeString(),
            ])
            ->take(6)
            ->values()
            ->all();

        session(['bdcm_internal_tracking_recent' => $recent]);
    }

    protected function statusLabels(): array
    {
        return [
            'order_placed' => 'Order Placed',
            CourierStatusEnum::Pending->value => 'Pending',
            CourierStatusEnum::Confirmed->value => 'Confirmed',
            CourierStatusEnum::SentToCourier->value => 'Sent to Courier',
            CourierStatusEnum::Picked->value => 'Picked Up',
            CourierStatusEnum::HubReceived->value => 'Hub Received',
            CourierStatusEnum::InTransit->value => 'In Transit',
            CourierStatusEnum::OutForDelivery->value => 'Out for Delivery',
            CourierStatusEnum::Delivered->value => 'Delivered',
            CourierStatusEnum::PartialDelivered->value => 'Partial Delivered',
            CourierStatusEnum::Returned->value => 'Returned',
            CourierStatusEnum::Failed->value => 'Delivery Failed',
            CourierStatusEnum::OnHold->value => 'On Hold',
            CourierStatusEnum::Cancelled->value => 'Cancelled',
        ];
    }

    protected function statusTones(): array
    {
        return [
            'order_placed' => 'blue',
            CourierStatusEnum::Pending->value => 'yellow',
            CourierStatusEnum::Confirmed->value => 'blue',
            CourierStatusEnum::SentToCourier->value => 'blue',
            CourierStatusEnum::Picked->value => 'purple',
            CourierStatusEnum::HubReceived->value => 'blue',
            CourierStatusEnum::InTransit->value => 'blue',
            CourierStatusEnum::OutForDelivery->value => 'orange',
            CourierStatusEnum::Delivered->value => 'green',
            CourierStatusEnum::PartialDelivered->value => 'orange',
            CourierStatusEnum::Returned->value => 'red',
            CourierStatusEnum::Failed->value => 'red',
            CourierStatusEnum::OnHold->value => 'orange',
            CourierStatusEnum::Cancelled->value => 'red',
        ];
    }
}
