@extends('plugins/steadfast::public-tracking.layout')

@section('title', 'Your Orders')

@section('content')
    <div class="bdcm-grid">
        <section>
            <div class="bdcm-orders-head">
                <div>
                    <h1 class="bdcm-title">Your Orders</h1>
                    <p class="bdcm-subtitle" style="margin-bottom: 0;">All orders associated with {{ $maskedPhone }}</p>
                </div>
                <form method="POST" action="{{ route('steadfast.public-tracking.edit-number') }}">
                    @csrf
                    <button class="bdcm-button secondary" type="submit">Change Number</button>
                </form>
            </div>

            @if (session('success_msg'))
                <div class="bdcm-alert success">{{ session('success_msg') }}</div>
            @endif

            <div class="bdcm-order-list">
                @forelse ($orders as $order)
                    @php
                        $parcel = $order->getAttribute('courier_parcel');
                        $status = $tracking->currentStatus($order);
                        $courier = $tracking->courierName($parcel?->courier_driver);
                        $trackingId = $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-';
                    @endphp
                    <a class="bdcm-card bdcm-order-card" href="{{ route('steadfast.public-tracking.show', $order->getKey()) }}">
                        <span class="bdcm-package-icon">▣</span>
                        <span>
                            <span class="bdcm-order-title">Order {{ $order->code ?: '#' . $order->getKey() }}</span>
                            <span class="bdcm-small-muted">{{ optional($order->created_at)->format('d M Y, h:i A') }}</span>
                        </span>
                        <span>
                            <span class="bdcm-courier-logo-text">{{ $courier }}</span>
                            <span class="bdcm-small-muted" style="display: block;">{{ $trackingId }}</span>
                        </span>
                        <span class="bdcm-status {{ $tracking->statusTone($status) }}">{{ $tracking->statusLabel($status) }}</span>
                        <span class="bdcm-open">›</span>
                    </a>
                @empty
                    <div class="bdcm-card bdcm-panel">
                        <h2 class="bdcm-side-title">No orders found</h2>
                        <p class="bdcm-subtitle" style="margin-bottom: 0;">We could not find any order connected with {{ $maskedPhone }}.</p>
                    </div>
                @endforelse
            </div>

            <div style="margin-top: 18px;">
                {{ $orders->links() }}
            </div>
        </section>

        @include('plugins/steadfast::public-tracking.partials.sidebar')
    </div>
@endsection
