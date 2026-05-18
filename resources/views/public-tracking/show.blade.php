@extends('plugins/steadfast::public-tracking.layout')

@section('title', 'Order Tracking')

@section('content')
    @php
        $parcel = $order->getAttribute('courier_parcel');
        $status = $tracking->currentStatus($order);
        $progress = $tracking->progressPercent($status);
        $courier = $tracking->courierName($parcel?->courier_driver);
        $trackingId = $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-';
        $recipientName = $order->shippingAddress?->name ?: $order->billingAddress?->name ?: $order->user?->name ?: 'Customer';
        $progressSteps = [
            'sent_to_courier' => 'Sent to Courier',
            'picked' => 'Picked',
            'in_transit' => 'In Transit',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
        ];
    @endphp

    <div style="margin-bottom: 18px;">
        <a href="{{ route('steadfast.public-tracking.orders') }}" style="color: var(--bdcm-blue); font-weight: 750;">← Back to Orders</a>
    </div>

    <div class="bdcm-detail-grid">
        <section style="display: grid; gap: 18px;">
            <div class="bdcm-card bdcm-panel">
                <div class="bdcm-status-head">
                    <div>
                        <div class="bdcm-small-muted">Current Status</div>
                        <div class="bdcm-current-status {{ $tracking->statusTone($status) }}" style="color: {{ $tracking->statusTone($status) === 'green' ? '#16a34a' : 'var(--bdcm-text)' }};">
                            {{ $tracking->statusLabel($status) }}
                        </div>
                        <p class="bdcm-subtitle" style="margin: 8px 0 0;">
                            @if ($status === 'delivered')
                                Your parcel has been delivered successfully.
                            @elseif (in_array($status, ['returned', 'failed', 'cancelled'], true))
                                Your parcel has a delivery exception. Please contact support if needed.
                            @else
                                Your parcel is being processed by the courier.
                            @endif
                        </p>
                    </div>
                    <div>
                        <div class="bdcm-small-muted">Tracking ID</div>
                        <strong>{{ $trackingId }}</strong>
                        @if ($trackingId !== '-')
                            <button class="bdcm-copy" type="button" data-copy="{{ $trackingId }}">Copy</button>
                        @endif
                    </div>
                    <div>
                        <div class="bdcm-small-muted">Courier</div>
                        <strong class="bdcm-courier-logo-text">{{ $courier }}</strong>
                    </div>
                </div>

                <div class="bdcm-progress" style="--progress: {{ $progress }}%;">
                    <span class="bdcm-progress-fill"></span>
                    @foreach ($progressSteps as $stepKey => $stepLabel)
                        @php
                            $stepPercent = $tracking->progressPercent($stepKey);
                            $done = $progress >= $stepPercent && ! in_array($status, ['returned', 'failed', 'cancelled'], true);
                        @endphp
                        <div class="bdcm-progress-step {{ $done ? 'done' : '' }}">
                            <div class="bdcm-progress-dot">{{ $done ? '✓' : '•' }}</div>
                            <div class="bdcm-progress-label">{{ $stepLabel }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bdcm-card bdcm-panel">
                <h2 class="bdcm-side-title">Tracking History</h2>
                <div class="bdcm-timeline">
                    @forelse ($timeline as $event)
                        <div class="bdcm-timeline-row">
                            <span class="bdcm-timeline-icon">✓</span>
                            <div>
                                <strong>{{ $event->title }}</strong>
                                <div class="bdcm-small-muted">{{ $event->description ?: 'Courier status updated.' }}</div>
                            </div>
                            <div class="bdcm-small-muted">{{ optional($event->occurred_at ?: $event->created_at)->format('d M Y, h:i A') }}</div>
                        </div>
                    @empty
                        <div class="bdcm-small-muted">Tracking history will appear here once courier updates are received.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <aside class="bdcm-side">
            <section class="bdcm-card bdcm-side-card">
                <h2 class="bdcm-side-title">Parcel Details</h2>
                <div class="bdcm-details-list">
                    <div class="bdcm-detail-item"><span>Recipient Name</span><strong>{{ $recipientName }}</strong></div>
                    <div class="bdcm-detail-item"><span>Phone</span><strong>{{ $maskedPhone }}</strong></div>
                    @if ($config->tracking_show_address ?? true)
                        <div class="bdcm-detail-item"><span>Address</span><strong>{{ $tracking->maskedAddress($order) }}</strong></div>
                    @endif
                    @if ($config->tracking_show_cod_amount ?? true)
                        <div class="bdcm-detail-item"><span>Cash on Delivery</span><strong>{{ function_exists('format_price') ? format_price($order->amount) : number_format((float) $order->amount, 2) }}</strong></div>
                    @endif
                    <div class="bdcm-detail-item"><span>Parcel Weight</span><strong>{{ $parcel?->courier_driver === 'redx' ? '0.50 kg' : '-' }}</strong></div>
                    <div class="bdcm-detail-item"><span>Service Type</span><strong>{{ $courier }}</strong></div>
                    <div class="bdcm-detail-item"><span>Merchant Invoice</span><strong>{{ $order->code ?: '#' . $order->getKey() }}</strong></div>
                </div>
            </section>

            <section class="bdcm-card bdcm-side-card">
                <h2 class="bdcm-side-title">Need Help?</h2>
                <p class="bdcm-subtitle" style="margin-top: 0;">If you have any issues with your delivery, feel free to contact our support team.</p>
                @if ($config->tracking_whatsapp_link)
                    <a class="bdcm-button secondary" style="width: 100%;" href="{{ $config->tracking_whatsapp_link }}" target="_blank" rel="noopener">Contact Support</a>
                @elseif ($config->tracking_support_phone ?: $config->business_number)
                    <a class="bdcm-button secondary" style="width: 100%;" href="tel:{{ $config->tracking_support_phone ?: $config->business_number }}">Contact Support</a>
                @endif
            </section>
        </aside>
    </div>
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', () => navigator.clipboard.writeText(button.dataset.copy || ''));
        });
    </script>
@endsection
