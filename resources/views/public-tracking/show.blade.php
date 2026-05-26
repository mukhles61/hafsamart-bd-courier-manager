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
        $amount = function_exists('format_price') ? format_price($order->amount) : number_format((float) $order->amount, 2);
        $formatAmount = fn ($value) => function_exists('format_price') ? format_price($value) : number_format((float) $value, 2);
        $productOptions = function ($product, string $needle): string {
            foreach (($product->product_options_array ?: []) as $option) {
                if (stripos((string) ($option['label'] ?? ''), $needle) !== false) {
                    return (string) ($option['value'] ?? '-');
                }
            }

            return '-';
        };
        $progressSteps = [
            'sent_to_courier' => 'Sent to Courier',
            'picked' => 'Picked',
            'in_transit' => 'In Transit',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
        ];
    @endphp

    <a class="bdcm-back" href="{{ route('steadfast.public-tracking.orders') }}">Back to Orders</a>

    <div class="bdcm-detail-grid">
        <section class="bdcm-stack">
            <div class="bdcm-card bdcm-panel">
                <div class="bdcm-order-meta">
                    <div>
                        <div class="bdcm-small-muted">Current Status</div>
                        <div class="bdcm-current-status {{ $tracking->statusTone($status) }}" style="color: {{ $tracking->statusTone($status) === 'green' ? '#16a34a' : 'var(--bdcm-text)' }};">
                            {{ $tracking->statusLabel($status) }}
                        </div>
                    </div>
                    <span class="bdcm-status {{ $tracking->statusTone($status) }}">{{ $tracking->statusLabel($status) }}</span>
                </div>
                <p class="bdcm-subtitle" style="margin-bottom: 18px;">
                    @if ($status === 'delivered')
                        Your parcel has been delivered successfully.
                    @elseif (in_array($status, ['returned', 'failed', 'cancelled'], true))
                        Your parcel has a delivery exception. Please contact support if needed.
                    @else
                        Your parcel is being processed by the courier.
                    @endif
                </p>

                <div class="bdcm-details-list">
                    <div class="bdcm-detail-row">
                        <span>Tracking ID</span>
                        <strong>
                            {{ $trackingId }}
                            @if ($trackingId !== '-')
                                <button class="bdcm-copy" type="button" data-copy="{{ $trackingId }}">Copy</button>
                            @endif
                        </strong>
                    </div>
                    <div class="bdcm-detail-row"><span>Courier</span><strong>{{ $courier }}</strong></div>
                </div>
            </div>

            <div class="bdcm-card bdcm-panel">
                <h2 class="bdcm-section-title">Tracking Progress</h2>
                <div class="bdcm-progress">
                    @foreach ($progressSteps as $stepKey => $stepLabel)
                        @php
                            $stepPercent = $tracking->progressPercent($stepKey);
                            $done = $progress >= $stepPercent && ! in_array($status, ['returned', 'failed', 'cancelled'], true);
                        @endphp
                        <div class="bdcm-progress-step {{ $done ? 'done' : '' }}">
                            <div class="bdcm-progress-dot">{{ $done ? '✓' : '•' }}</div>
                            <div>
                                <div class="bdcm-progress-label">{{ $stepLabel }}</div>
                                <div class="bdcm-small-muted">{{ $done ? 'Completed' : 'Waiting for update' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bdcm-card bdcm-panel">
                <h2 class="bdcm-section-title">Tracking History</h2>
                <div class="bdcm-timeline">
                    @forelse ($timeline as $event)
                        <div class="bdcm-timeline-row">
                            <span class="bdcm-timeline-icon">✓</span>
                            <div>
                                <strong>{{ $event->title }}</strong>
                                <div class="bdcm-small-muted">{{ $event->description ?: 'Courier status updated.' }}</div>
                                <div class="bdcm-small-muted">{{ optional($event->occurred_at ?: $event->created_at)->format('d M Y, h:i A') }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="bdcm-small-muted">Tracking history will appear here once courier updates are received.</div>
                    @endforelse
                </div>
            </div>

            <div class="bdcm-card bdcm-panel">
                <h2 class="bdcm-section-title">Order Products</h2>
                @foreach ($order->products as $product)
                    @php
                        $linkedProduct = $product->product?->original_product ?: $product->product;
                        $productUrl = $linkedProduct ? rescue(fn () => $linkedProduct->url ?: null, null, false) : null;
                    @endphp
                    <div class="bdcm-product">
                        @if($productUrl)
                            <a href="{{ $productUrl }}">
                                <img src="{{ $product->product_image_url }}" alt="{{ $product->product_name }}">
                            </a>
                        @else
                            <img src="{{ $product->product_image_url }}" alt="{{ $product->product_name }}">
                        @endif
                        <div>
                            @if($productUrl)
                                <a href="{{ $productUrl }}"><strong>{{ \Illuminate\Support\Str::limit($product->product_name, 72) }}</strong></a>
                            @else
                                <strong>{{ \Illuminate\Support\Str::limit($product->product_name, 72) }}</strong>
                            @endif
                            <span class="bdcm-small-muted" style="display: block;">
                                SKU: {{ $product->product?->sku ?: '-' }} ·
                                Size: {{ $productOptions($product, 'size') }} ·
                                Color: {{ $productOptions($product, 'color') }} ·
                                Qty: {{ (int) $product->qty }} ·
                                Price: {{ $formatAmount($product->price) }}
                            </span>
                        </div>
                        <strong>{{ $formatAmount($product->price * $product->qty) }}</strong>
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="bdcm-stack">
            <section class="bdcm-card bdcm-panel">
                <h2 class="bdcm-section-title">Parcel Details</h2>
                <div class="bdcm-details-list">
                    <div class="bdcm-detail-row"><span>Recipient Name</span><strong>{{ $recipientName }}</strong></div>
                    <div class="bdcm-detail-row"><span>Phone</span><strong>{{ $maskedPhone }}</strong></div>
                    @if ($config->tracking_show_address ?? true)
                        <div class="bdcm-detail-row"><span>Address</span><strong>{{ $tracking->maskedAddress($order) }}</strong></div>
                    @endif
                    @if ($config->tracking_show_cod_amount ?? true)
                        <div class="bdcm-detail-row"><span>COD Amount</span><strong>{{ $amount }}</strong></div>
                    @endif
                    <div class="bdcm-detail-row"><span>Courier</span><strong>{{ $courier }}</strong></div>
                    <div class="bdcm-detail-row"><span>Tracking ID</span><strong>{{ $trackingId }}</strong></div>
                    <div class="bdcm-detail-row"><span>Order ID</span><strong>{{ $order->code ?: '#' . $order->getKey() }}</strong></div>
                </div>
            </section>

            @if ($config->tracking_show_cod_amount ?? true)
                <section class="bdcm-card bdcm-panel">
                    <h2 class="bdcm-section-title">Invoice Summary</h2>
                    <div class="bdcm-details-list">
                        <div class="bdcm-detail-row"><span>Subtotal</span><strong>{{ $formatAmount($order->sub_total) }}</strong></div>
                        <div class="bdcm-detail-row"><span>Discount</span><strong>{{ $formatAmount($order->discount_amount) }}</strong></div>
                        <div class="bdcm-detail-row"><span>Shipping</span><strong>{{ $formatAmount($order->shipping_amount) }}</strong></div>
                        <div class="bdcm-detail-row bdcm-invoice-total"><span>Total/COD</span><strong>{{ $formatAmount($order->amount) }}</strong></div>
                        <div class="bdcm-detail-row"><span>Payment Method</span><strong>{{ $order->payment?->payment_channel ?: 'Cash on Delivery' }}</strong></div>
                        <div class="bdcm-detail-row"><span>Payment Status</span><strong>{{ $order->payment?->status ?: '-' }}</strong></div>
                    </div>
                </section>
            @endif

            <section class="bdcm-card bdcm-panel">
                <h2 class="bdcm-section-title">Need Help?</h2>
                <p class="bdcm-subtitle" style="margin-top: 0;">Contact our support team if you need help with this delivery.</p>
                @if ($config->tracking_whatsapp_link)
                    <a class="bdcm-button secondary full" href="{{ $config->tracking_whatsapp_link }}" target="_blank" rel="noopener">Contact Support</a>
                @elseif ($config->tracking_support_phone ?: $config->business_number)
                    <a class="bdcm-button secondary full" href="tel:{{ $config->tracking_support_phone ?: $config->business_number }}">Contact Support</a>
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
