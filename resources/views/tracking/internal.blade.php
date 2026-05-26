@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::tracking.partials.style')

    @php
        $order = $selectedOrder;
        $parcel = $selectedParcel;
        $status = $tracking->currentStatus($order);
        $courier = $parcel?->steadfast_is_sent ? $tracking->courierName($parcel?->courier_driver) : '-';
        $trackingId = $parcel?->tracking_code ?: $parcel?->steadfast_consignment_id ?: '-';
        $recipientName = \Khairulkabir\Steadfast\Support\OrderContact::name($order) ?: 'Customer';
        $recipientPhone = \Khairulkabir\Steadfast\Support\OrderContact::phone($order);
        $shippingAddress = $order->shippingAddress ?: $order->billingAddress;
        $alternatePhone = $order->billingAddress?->phone && $order->billingAddress?->phone !== $shippingAddress?->phone ? $order->billingAddress->phone : null;
        $email = $shippingAddress?->email ?: $order->billingAddress?->email ?: $order->user?->email;
        $address = trim(collect([$shippingAddress?->address, $shippingAddress?->city, $shippingAddress?->state, $shippingAddress?->country, $shippingAddress?->zip_code])->filter()->implode(', '));
        $whatsAppPhone = $recipientPhone ? preg_replace('/\D+/', '', '88' . ltrim($recipientPhone, '0')) : null;
        $productOptions = function ($product, string $needle): string {
            foreach (($product->product_options_array ?: []) as $option) {
                if (stripos((string) ($option['label'] ?? ''), $needle) !== false) {
                    return (string) ($option['value'] ?? '-');
                }
            }

            return '-';
        };
    @endphp

    <section class="bdcm-track">
        <main class="bdcm-track-shell">
            <a class="bdcm-back" href="{{ route('steadfast.tracking.orders', ['phone' => $phone]) }}">Back to Orders</a>

            <div class="bdcm-detail-grid">
                <section class="bdcm-stack">
                    <div class="bdcm-track-card bdcm-panel">
                        <div class="d-flex justify-content-between gap-3 align-items-start">
                            <div>
                                <div class="bdcm-small-muted">Current Status</div>
                                <div class="bdcm-current-status">{{ $tracking->statusLabel($status) }}</div>
                                <p class="bdcm-track-subtitle" style="margin-bottom: 0;">
                                    @if($status === 'delivered')
                                        Parcel has been delivered successfully.
                                    @elseif(in_array($status, ['returned', 'failed', 'cancelled'], true))
                                        Delivery needs attention from support.
                                    @else
                                        Latest normalized courier/order status.
                                    @endif
                                </p>
                            </div>
                            <span class="bdcm-status {{ $tracking->statusTone($status) }}">{{ $tracking->statusLabel($status) }}</span>
                        </div>
                        <div class="bdcm-details-list" style="margin-top: 16px;">
                            <div class="bdcm-detail-row"><span>Courier</span><strong>{{ $courier }}</strong></div>
                            <div class="bdcm-detail-row">
                                <span>Tracking ID</span>
                                <strong>
                                    {{ $trackingId }}
                                    @if($trackingId !== '-')
                                        <button class="bdcm-copy" type="button" data-copy="{{ $trackingId }}">Copy</button>
                                    @endif
                                </strong>
                            </div>
                            <div class="bdcm-detail-row"><span>COD Amount</span><strong>{{ format_price($parcel?->steadfast_amount ?: $order->amount) }}</strong></div>
                            <div class="bdcm-detail-row"><span>Order Date</span><strong>{{ optional($order->created_at)->format('d M Y, h:i A') }}</strong></div>
                        </div>
                    </div>

                    <div class="bdcm-track-card bdcm-panel">
                        <h2 class="bdcm-section-title">Order Products / Invoice Items</h2>
                        @foreach($order->products as $product)
                            @php
                                $linkedProduct = $product->product?->original_product ?: $product->product;
                                $productUrl = $linkedProduct ? rescue(fn () => $linkedProduct->url ?: null, null, false) : null;
                            @endphp
                            <div class="bdcm-product">
                                @if($productUrl)
                                    <a href="{{ $productUrl }}" target="_blank" rel="noopener">
                                        <img src="{{ $product->product_image_url }}" alt="{{ $product->product_name }}">
                                    </a>
                                @else
                                    <img src="{{ $product->product_image_url }}" alt="{{ $product->product_name }}">
                                @endif
                                <div>
                                    @if($productUrl)
                                        <a href="{{ $productUrl }}" target="_blank" rel="noopener"><strong>{{ \Illuminate\Support\Str::limit($product->product_name, 72) }}</strong></a>
                                    @else
                                        <strong>{{ \Illuminate\Support\Str::limit($product->product_name, 72) }}</strong>
                                    @endif
                                    <span class="bdcm-small-muted">
                                        SKU: {{ $product->product?->sku ?: '-' }} ·
                                        Size: {{ $productOptions($product, 'size') }} ·
                                        Color: {{ $productOptions($product, 'color') }} ·
                                        Qty: {{ (int) $product->qty }} ·
                                        Unit: {{ format_price($product->price) }}
                                    </span>
                                </div>
                                <strong>{{ format_price($product->price * $product->qty) }}</strong>
                            </div>
                        @endforeach
                    </div>

                    <div class="bdcm-track-card bdcm-panel">
                        <h2 class="bdcm-section-title">Courier Tracking Timeline</h2>
                        <div class="bdcm-timeline">
                            @forelse($timeline as $event)
                                <div class="bdcm-timeline-row">
                                    <span class="bdcm-timeline-icon">✓</span>
                                    <div>
                                        <strong>{{ $event['title'] }}</strong>
                                        <div class="bdcm-small-muted">{{ $event['description'] ?: 'Courier status updated.' }}</div>
                                        <div class="bdcm-small-muted">
                                            {{ optional($event['occurred_at'])->format('d M Y, h:i A') }}
                                            @if($event['courier'] && $event['courier'] !== '-')
                                                · {{ $event['courier'] }}
                                            @endif
                                            @if($event['source'])
                                                · {{ ucfirst($event['source']) }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="bdcm-small-muted">Tracking history will appear here once courier updates are received.</div>
                            @endforelse
                        </div>
                    </div>
                </section>

                <aside class="bdcm-stack">
                    <section class="bdcm-track-card bdcm-panel">
                        <h2 class="bdcm-section-title">Invoice Summary</h2>
                        <div class="bdcm-details-list">
                            <div class="bdcm-detail-row"><span>Subtotal</span><strong>{{ format_price($order->sub_total) }}</strong></div>
                            <div class="bdcm-detail-row"><span>Discount</span><strong>{{ format_price($order->discount_amount) }}</strong></div>
                            <div class="bdcm-detail-row"><span>Shipping/Courier</span><strong>{{ format_price($order->shipping_amount) }}</strong></div>
                            <div class="bdcm-detail-row"><span>Total/COD</span><strong>{{ format_price($order->amount) }}</strong></div>
                            <div class="bdcm-detail-row"><span>Payment Method</span><strong>{{ $order->payment?->payment_channel ?: 'Cash on Delivery' }}</strong></div>
                            <div class="bdcm-detail-row"><span>Payment Status</span><strong>{{ $order->payment?->status ?: '-' }}</strong></div>
                            <div class="bdcm-detail-row"><span>Order Status</span><strong>{{ $order->status }}</strong></div>
                        </div>
                    </section>

                    <section class="bdcm-track-card bdcm-panel">
                        <h2 class="bdcm-section-title">Customer Details</h2>
                        <div class="bdcm-details-list">
                            <div class="bdcm-detail-row"><span>Name</span><strong>{{ $recipientName }}</strong></div>
                            <div class="bdcm-detail-row"><span>Phone</span><strong>{{ $recipientPhone ?: '-' }}</strong></div>
                            <div class="bdcm-detail-row"><span>Alternate Phone</span><strong>{{ $alternatePhone ?: '-' }}</strong></div>
                            <div class="bdcm-detail-row"><span>Email</span><strong>{{ $email ?: '-' }}</strong></div>
                        </div>
                    </section>

                    <section class="bdcm-track-card bdcm-panel">
                        <h2 class="bdcm-section-title">Delivery Address</h2>
                        <p class="bdcm-track-subtitle" style="margin: 0;">{{ $address ?: '-' }}</p>
                    </section>

                </aside>
            </div>
        </main>
    </section>
@endsection

@section('javascript')
    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', () => navigator.clipboard.writeText(button.dataset.copy || ''));
        });
    </script>
@endsection
