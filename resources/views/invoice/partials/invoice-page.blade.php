@php
    $brandName = trim((string) ($data['print_brand_name'] ?? $data['company_name'] ?? 'Hafsa Mart Official'));
    $websiteUrl = trim((string) ($data['print_website_url'] ?? 'hafsamart.com')) ?: 'hafsamart.com';
    $businessAddress = trim((string) ($data['print_address'] ?? $data['company_address'] ?? 'Sardarpara, Jamalpur Sadar'));
    $businessPhone = trim((string) ($data['print_phone'] ?? $data['company_phone'] ?? '01707931900'));
    $showLogo = filter_var($data['show_invoice_logo'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $logoUrl = trim((string) ($data['invoice_header_logo_url'] ?? ''));
    $brandMain = $brandName;
    $brandSub = '';
    if (mb_strtolower($brandName) === 'hafsa mart official') {
        $brandMain = 'HAFSA MART';
        $brandSub = 'OFFICIAL';
    }
    $customerAddressLines = $data['customer_print_address_lines'] ?? \Khairulkabir\Steadfast\Support\PrintAddressFormatter::lineParts(
        $data['customer_address'] ?? null,
        $data['customer_city'] ?? null,
        $data['customer_state'] ?? null,
        $data['customer_zip_code'] ?? null
    );
    $moneyValue = function ($value): float {
        return (float) preg_replace('/[^\d.-]/', '', (string) $value);
    };
    $money = function ($value) use ($moneyValue): string {
        return '&#2547;' . number_format($moneyValue($value), 2);
    };
    $codAmount = ! empty($data['courier_amount'] ?? $data['steadfast_amount']) && ($data['courier_amount'] ?? $data['steadfast_amount']) !== 'N/A'
        ? ($data['courier_amount'] ?? $data['steadfast_amount'])
        : ($data['total_amount'] ?? 0);
    $invoiceNumber = ltrim(trim((string) ($data['order_code'] ?? '')), '#');
    $invoiceNumber = '#' . $invoiceNumber;
    $trackingId = $data['courier_consignment_id'] ?? $data['steadfast_consignment_id'] ?? 'N/A';
    $showCourierSummary = filter_var($data['show_invoice_courier_summary'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $paymentMethod = trim((string) ($data['order_payment_method'] ?? '')) ?: 'Cash on delivery (COD)';
    $termsHeading = trim((string) ($data['print_terms_heading'] ?? '')) ?: 'শর্তাবলী';
@endphp
<div class="bdcm-invoice-page">
    <header class="bdcm-invoice-header">
        <div class="bdcm-brand">
            @if($showLogo)
                <div class="bdcm-brand-mark">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                    @else
                        <svg class="bdcm-default-logo" viewBox="0 0 120 120" aria-hidden="true">
                            <rect x="23" y="31" width="74" height="70" rx="10" fill="none" stroke="#000" stroke-width="6"/>
                            <path d="M42 31c0-17 36-17 36 0" fill="none" stroke="#000" stroke-width="6" stroke-linecap="round"/>
                            <text x="60" y="75" text-anchor="middle" font-size="34" font-family="Arial, sans-serif" font-weight="900">HM</text>
                            <path d="M69 98c13-15 25-15 35-16-7 12-17 19-35 16z" fill="#000"/>
                        </svg>
                    @endif
                </div>
            @endif
            <div>
                <div class="bdcm-brand-title">{{ $brandMain }}</div>
                @if($brandSub)
                    <div class="bdcm-brand-subtitle">{{ $brandSub }}</div>
                @endif
            </div>
        </div>
        <div>
            <h1 class="bdcm-invoice-title">INVOICE</h1>
            <div class="bdcm-invoice-meta">Invoice No: {{ $invoiceNumber }}</div>
            <div class="bdcm-invoice-meta">Date: {{ $data['order_date'] ?? '' }}</div>
        </div>
    </header>

    <section class="bdcm-address-box bdcm-rounded-box">
        <div class="bdcm-address-card">
            <div class="bdcm-section-heading">
                <span class="bdcm-icon-circle">@include('plugins/steadfast::invoice.partials.icons.user')</span>
                <span>INVOICE TO</span>
            </div>
            <div class="bdcm-address-name">{{ $data['customer_name'] ?? '' }}</div>
            @foreach($customerAddressLines as $line)
                <div class="bdcm-address-line">{{ $line }}</div>
            @endforeach
            @if(! empty($data['customer_phone'] ?? ''))
                <div class="bdcm-address-line">{{ $data['customer_phone'] ?? '' }}</div>
            @endif
        </div>
        <div class="bdcm-divider"></div>
        <div class="bdcm-address-card">
            <div class="bdcm-section-heading">
                <span class="bdcm-icon-circle">@include('plugins/steadfast::invoice.partials.icons.wallet')</span>
                <span>PAY TO</span>
            </div>
            <div class="bdcm-address-name">{{ $brandName }}</div>
            <div class="bdcm-address-line">{{ $businessAddress }}</div>
            <div class="bdcm-address-line">{{ $businessPhone }}</div>
        </div>
    </section>

    @if($showCourierSummary)
        <section class="bdcm-courier-box">
            <div class="bdcm-courier-cell">
                @include('plugins/steadfast::invoice.partials.icons.truck')
                <div><div class="bdcm-courier-label">Shipping Method</div><div class="bdcm-courier-value">{{ $data['courier_name'] ?? 'Courier' }}</div></div>
            </div>
            <div class="bdcm-divider"></div>
            <div class="bdcm-courier-cell">
                @include('plugins/steadfast::invoice.partials.icons.box')
                <div><div class="bdcm-courier-label">Parcel ID</div><div class="bdcm-courier-value">#{{ $trackingId }}</div></div>
            </div>
            <div class="bdcm-divider"></div>
            <div class="bdcm-courier-cell">
                @include('plugins/steadfast::invoice.partials.icons.money')
                <div><div class="bdcm-courier-label">COD Amount</div><div class="bdcm-courier-value">{!! $money($codAmount) !!}</div></div>
            </div>
        </section>
    @endif

    <table class="bdcm-items">
        <thead><tr><th class="bdcm-item-name">Item</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
        @foreach($data['order_products'] as $product)
            @php
                $qty = (int) ($product->qty ?? 0);
                $price = $moneyValue($product->price ?? 0);
            @endphp
            <tr>
                <td class="bdcm-item-name">
                    <div>{{ $product->product_name }}</div>
                    @if(! empty($product->product_meta_line))
                        <div class="bdcm-item-meta">{{ $product->product_meta_line }}</div>
                    @endif
                </td>
                <td>{!! $money($price) !!}</td>
                <td>{{ $qty }}</td>
                <td>{!! $money($qty * $price) !!}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <section class="bdcm-summary">
        <div>
            <div class="bdcm-payment-text"><strong>Payment:</strong> {{ $paymentMethod }}</div>
        </div>
        <div>
            <div class="bdcm-total-row"><div>Subtotal</div><div>{!! $money($data['sub_total'] ?? 0) !!}</div></div>
            @if(($data['discount_amount'] ?? 0) > 0)
                <div class="bdcm-total-row"><div>Discount</div><div>- {!! $money($data['discount_amount']) !!}</div></div>
            @endif
            <div class="bdcm-total-row"><div>Delivery Charge</div><div>{!! $money($data['shipping_amount'] ?? 0) !!}</div></div>
            <div class="bdcm-total-row bdcm-grand-total"><div>Grand Total</div><div>{!! $money($data['total_amount'] ?? 0) !!}</div></div>
        </div>
    </section>

    {!! $data['coupon_block'] ?? '' !!}

    @if (! empty($data['print_terms']))
        <div class="bdcm-print-terms">
            <div>
                <div class="bdcm-print-terms-title">{{ $termsHeading }}</div>
                <div>{!! nl2br(e($data['print_terms'])) !!}</div>
            </div>
        </div>
    @endif

    <div class="bdcm-footer-note">Thank you for shopping with <strong>{{ $brandName }}</strong>. Visit <strong>{{ $websiteUrl }}</strong></div>
</div>
