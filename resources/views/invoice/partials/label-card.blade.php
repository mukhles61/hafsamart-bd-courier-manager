@php
    $brandName = trim((string) ($data['print_brand_name'] ?? $data['company_name'] ?? 'Hafsa Mart Official'));
    $businessAddress = trim((string) ($data['print_address'] ?? $data['company_address'] ?? 'Sardarpara, Jamalpur Sadar'));
    $businessPhone = trim((string) ($data['print_phone'] ?? $data['company_phone'] ?? '01707931900'));
    $showLogo = filter_var($data['show_invoice_logo'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $logoUrl = trim((string) ($data['invoice_header_logo_url'] ?? ''));
    $brandMain = mb_strtolower($brandName) === 'hafsa mart official' ? 'HAFSA MART OFFICIAL' : mb_strtoupper($brandName);
    $trackingId = trim((string) ($data['courier_consignment_id'] ?? $data['steadfast_consignment_id'] ?? 'N/A'));
    $trackingLength = strlen((string) $trackingId);
    $trackingClass = $trackingLength > 30
        ? ' bdcm-label-tracking-extreme'
        : ($trackingLength > 24
            ? ' bdcm-label-tracking-long'
            : ($trackingLength > 18 ? ' bdcm-label-tracking-medium' : ''));
    $barcodeDensityClass = $trackingLength >= 18 ? ' bdcm-label-long-barcode' : '';
    $labelPaperSizeValue = $data['label_paper_size'] ?? '100x150';
    $labelPaperSize = in_array($labelPaperSizeValue, ['100x150', 'a6', '80x120'], true)
        ? $labelPaperSizeValue
        : '100x150';
    $codAmount = ! empty($data['courier_amount'] ?? $data['steadfast_amount']) && ($data['courier_amount'] ?? $data['steadfast_amount']) !== 'N/A'
        ? ($data['courier_amount'] ?? $data['steadfast_amount'])
        : ($data['total_amount'] ?? 0);
    $codAmountValue = (float) preg_replace('/[^\d.-]/', '', (string) $codAmount);
    $codAmountText = trim((string) $codAmount) === 'N/A' ? 'N/A' : '&#2547;' . number_format($codAmountValue, 2);
    $orderCode = ltrim(trim((string) ($data['order_code'] ?? '')), '#');
    $orderCode = $orderCode === '' ? '' : '#' . $orderCode;
    $customerAddress = $data['customer_print_address'] ?? \Khairulkabir\Steadfast\Support\PrintAddressFormatter::fromAddressParts(
        $data['customer_address'] ?? null,
        $data['customer_city'] ?? null,
        $data['customer_state'] ?? null,
        $data['customer_zip_code'] ?? null,
    );
    $printTerms = trim((string) ($data['print_terms'] ?? ''));
    $termsLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $printTerms))));
    $termsHeading = trim((string) ($data['print_terms_heading'] ?? '')) ?: 'শর্তাবলী:';
    $showCourierSummary = filter_var($data['show_label_courier_summary'] ?? true, FILTER_VALIDATE_BOOLEAN);
@endphp
<div class="label-container bdcm-label-card bdcm-label-size-{{ $labelPaperSize }}{{ $barcodeDensityClass }}{{ $printTerms !== '' ? ' bdcm-label-has-terms' : '' }}">
    <header class="bdcm-label-header{{ $showLogo ? '' : ' bdcm-label-header-no-logo' }}">
        @if($showLogo)
            <div class="bdcm-label-logo">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}">
                @else
                    <svg class="bdcm-label-default-logo" viewBox="0 0 120 120" aria-hidden="true">
                        <rect x="23" y="31" width="74" height="70" rx="10" fill="none" stroke="#000" stroke-width="6"/>
                        <path d="M42 31c0-17 36-17 36 0" fill="none" stroke="#000" stroke-width="6" stroke-linecap="round"/>
                        <text x="60" y="75" text-anchor="middle" font-size="34" font-family="Arial, sans-serif" font-weight="900">HM</text>
                        <path d="M69 98c13-15 25-15 35-16-7 12-17 19-35 16z" fill="#000"/>
                    </svg>
                @endif
            </div>
        @endif
        <div class="bdcm-label-brand">{{ $brandMain }}</div>
    </header>

    <section class="bdcm-label-party-grid">
        <div class="bdcm-label-party bdcm-label-party-sender">
            <div class="bdcm-label-badge">SENDER</div>
            <div class="bdcm-label-name">{{ $brandName }}</div>
            <div class="bdcm-label-text">{{ $businessAddress }}</div>
            <div class="bdcm-label-text">{{ $businessPhone }}</div>
        </div>
        <div class="bdcm-label-party bdcm-label-party-receiver">
            <div class="bdcm-label-badge">RECEIVER</div>
            <div class="bdcm-label-name">{{ $data['customer_name'] ?? '' }}</div>
            @if($customerAddress !== '')
                <div class="bdcm-label-text">{{ $customerAddress }}</div>
            @endif
            @if(! empty($data['customer_phone'] ?? ''))
                <div class="bdcm-label-text">{{ $data['customer_phone'] ?? '' }}</div>
            @endif
        </div>
    </section>

    <section class="bdcm-label-scan-grid">
        <div class="bdcm-label-qr">{!! $data['qr_code_image'] ?? '' !!}</div>
        <div class="bdcm-label-info-stack{{ $showCourierSummary ? '' : ' bdcm-label-info-stack-basic' }}">
            @if($showCourierSummary)
                <div class="bdcm-label-info-item bdcm-label-info-shipping">
                    <div class="bdcm-label-info-label">Shipping Method</div>
                    <div class="bdcm-label-info-value">{{ $data['courier_name'] ?? 'Courier' }}</div>
                </div>
            @endif
            <div class="bdcm-label-info-item bdcm-label-info-order">
                <div class="bdcm-label-info-label">Order ID</div>
                <div class="bdcm-label-info-value">{{ $orderCode }}</div>
            </div>
            @if($showCourierSummary)
                <div class="bdcm-label-info-item bdcm-label-info-cod">
                    <div class="bdcm-label-info-label">COD Amount</div>
                    <div class="bdcm-label-info-value">{!! $codAmountText !!}</div>
                </div>
            @endif
            <div class="bdcm-label-info-item bdcm-label-info-date">
                <div class="bdcm-label-info-label">Order Date</div>
                <div class="bdcm-label-info-value">{{ $data['order_date'] ?? '' }}</div>
            </div>
        </div>
    </section>

    <section class="bdcm-label-barcode-section">
        <div class="bdcm-label-barcode">
            {!! $data['barcode_image'] ?? '' !!}
        </div>
        <div class="bdcm-label-tracking-id{{ $trackingClass }}" data-bdcm-tracking-value="{{ $trackingId }}">{{ $trackingId }}</div>
    </section>

    @if ($printTerms !== '')
        <section class="bdcm-label-terms">
            <div class="bdcm-label-terms-badge">{{ $termsHeading }}</div>
            <ul class="bdcm-label-terms-text">
                @foreach($termsLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
