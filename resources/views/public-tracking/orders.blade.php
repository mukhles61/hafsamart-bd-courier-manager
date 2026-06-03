@extends('plugins/steadfast::public-tracking.layout')

@section('title', 'Your Orders')

@section('content')
    <section>
        <div class="bdcm-page-head">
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
                    $amount = function_exists('format_price') ? format_price($order->amount) : number_format((float) $order->amount, 2);
                    $detailsUrl = route('steadfast.public-tracking.show', $order->getKey());
                @endphp
                <div class="bdcm-card bdcm-order-card bdcm-tracking-card">
                    <span class="bdcm-order-top">
                        <span>
                            <span class="bdcm-order-title">Order {{ $order->code ?: '#' . $order->getKey() }}</span>
                            <span class="bdcm-small-muted" style="display: block;">{{ optional($order->created_at)->format('d M Y, h:i A') }}</span>
                        </span>
                        <span class="bdcm-status {{ $tracking->statusTone($status) }}">{{ $tracking->statusLabel($status) }}</span>
                    </span>
                    <span class="bdcm-order-meta">
                        <span class="bdcm-courier-text">{{ $courier }}</span>
                        <span class="bdcm-small-muted" style="display: block;">{{ $trackingId }}</span>
                    </span>
                    @if ($config->tracking_show_cod_amount ?? true)
                        <span>
                            <span class="bdcm-small-muted">Total/COD</span>
                            <strong style="display: block;">{{ $amount }}</strong>
                        </span>
                    @endif
                    <span class="bdcm-order-actions">
                        <a class="bdcm-order-details-btn" href="{{ $detailsUrl }}">Order Details</a>
                    </span>
                </div>
            @empty
                <div class="bdcm-card bdcm-empty">
                    <h2 class="bdcm-section-title">No orders found for this mobile number.</h2>
                    <p class="bdcm-subtitle" style="margin-bottom: 0;">Try another number if your order was placed with a different phone.</p>
                </div>
            @endforelse
        </div>

        <div style="margin-top: 18px;">
            {{ $orders->links() }}
        </div>
    </section>
@endsection
