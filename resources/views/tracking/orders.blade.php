@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::tracking.partials.style')

    @php
        $kpis = [
            ['key' => 'total', 'label' => 'Total Orders', 'tone' => 'blue', 'icon' => 'ti ti-package'],
            ['key' => 'delivered', 'label' => 'Delivered', 'tone' => 'green', 'icon' => 'ti ti-circle-check'],
            ['key' => 'pending', 'label' => 'Pending', 'tone' => 'yellow', 'icon' => 'ti ti-clock'],
            ['key' => 'sent_to_courier', 'label' => 'Sent to Courier', 'tone' => 'blue', 'icon' => 'ti ti-send'],
            ['key' => 'out_for_delivery', 'label' => 'Out for Delivery', 'tone' => 'orange', 'icon' => 'ti ti-truck-delivery'],
            ['key' => 'in_transit', 'label' => 'In Transit', 'tone' => 'blue', 'icon' => 'ti ti-route'],
            ['key' => 'returned', 'label' => 'Returned', 'tone' => 'red', 'icon' => 'ti ti-rotate-2'],
            ['key' => 'cancelled', 'label' => 'Cancelled', 'tone' => 'gray', 'icon' => 'ti ti-ban'],
        ];
    @endphp

    <section class="bdcm-track">
        <main class="bdcm-track-shell">
            <div class="bdcm-track-head">
                <div>
                    <h1 class="bdcm-track-title">Your Orders</h1>
                    <p class="bdcm-track-subtitle" style="margin-bottom: 0;">All orders associated with {{ $maskedPhone }}</p>
                </div>
                <a class="bdcm-track-button secondary" href="{{ route('steadfast.tracking.index') }}">Change Number</a>
            </div>

            <div class="bdcm-kpi-scroll">
                @foreach($kpis as $kpi)
                    <div class="bdcm-kpi">
                        <span class="bdcm-kpi-icon bdcm-tone-{{ $kpi['tone'] }}"><i class="{{ $kpi['icon'] }}"></i></span>
                        <span class="bdcm-kpi-value">{{ number_format($summary[$kpi['key']] ?? 0) }}</span>
                        <span class="bdcm-kpi-label">{{ $kpi['label'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="bdcm-order-list">
                @forelse ($orders as $order)
                    @php
                        $parcel = $order->getAttribute('courier_parcel');
                        $status = $tracking->currentStatus($order);
                        $courier = $parcel?->steadfast_is_sent ? $tracking->courierName($parcel?->courier_driver) : '-';
                        $trackingId = $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-';
                    @endphp
                    <a class="bdcm-track-card bdcm-order-card" href="{{ route('steadfast.tracking.show', ['order' => $order->getKey(), 'phone' => $phone]) }}">
                        <span>
                            <span class="bdcm-order-title">Order {{ $order->code ?: '#' . $order->getKey() }}</span>
                            <span class="bdcm-small-muted">{{ optional($order->created_at)->format('d M Y, h:i A') }}</span>
                            <span class="bdcm-status {{ $tracking->statusTone($status) }}" style="margin-top: 8px;">{{ $tracking->statusLabel($status) }}</span>
                        </span>
                        <span>
                            <span class="bdcm-courier-text">{{ $courier }}</span>
                            <span class="bdcm-small-muted" style="display: block;">{{ $trackingId }}</span>
                        </span>
                        <span>
                            <span class="bdcm-small-muted">Total/COD</span>
                            <strong style="display: block;">{{ format_price($parcel?->steadfast_amount ?: $order->amount) }}</strong>
                        </span>
                        <span class="bdcm-open">></span>
                    </a>
                @empty
                    <div class="bdcm-track-card" style="padding: 24px; text-align: center;">
                        <h2 class="bdcm-section-title">No orders found for this mobile number.</h2>
                        <p class="bdcm-track-subtitle" style="margin-bottom: 0;">Try another number if the customer ordered with a different phone.</p>
                    </div>
                @endforelse
            </div>

            <div style="margin-top: 18px;">
                {{ $ordersPaginator->links() }}
            </div>
        </main>
    </section>
@endsection
