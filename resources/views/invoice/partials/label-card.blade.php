@php
    $brandName = trim((string) ($data['print_brand_name'] ?? $data['company_name'] ?? 'Hafsa Mart Official'));
    $businessAddress = trim((string) ($data['print_address'] ?? $data['company_address'] ?? 'Sardarpara, Jamalpur Sadar'));
    $businessPhone = trim((string) ($data['print_phone'] ?? $data['company_phone'] ?? '01707931900'));
    $trackingId = $data['courier_consignment_id'] ?? $data['steadfast_consignment_id'] ?? 'N/A';
    $trackingLength = strlen((string) $trackingId);
    $trackingClass = $trackingLength > 28
        ? ' bdcm-label-tracking-extreme'
        : ($trackingLength > 16
            ? ' bdcm-label-tracking-long'
            : ($trackingLength > 12 ? ' bdcm-label-tracking-medium' : ''));
    $labelPaperSizeValue = $data['label_paper_size'] ?? '100x150';
    $labelPaperSize = in_array($labelPaperSizeValue, ['100x150', 'a6', '80x120'], true)
        ? $labelPaperSizeValue
        : '100x150';
    $codAmount = ! empty($data['courier_amount'] ?? $data['steadfast_amount']) && ($data['courier_amount'] ?? $data['steadfast_amount']) !== 'N/A'
        ? ($data['courier_amount'] ?? $data['steadfast_amount'])
        : ($data['total_amount'] ?? 0);
    $codAmountText = trim((string) $codAmount);
    $codAmountText = $codAmountText === '' || $codAmountText === 'N/A'
        ? $codAmountText
        : (str_starts_with($codAmountText, '৳') ? $codAmountText : '৳' . $codAmountText);
    $orderCode = ltrim(trim((string) ($data['order_code'] ?? '')), '#');
    $orderCode = $orderCode === '' ? '' : '#' . $orderCode;
    $customerAddress = trim(implode(', ', array_filter([
        $data['customer_address'] ?? null,
        $data['customer_city'] ?? null,
        $data['customer_state'] ?? null,
        $data['customer_country'] ?? null,
        $data['customer_zip_code'] ?? null,
    ])));
    $couponBlock = trim((string) ($data['coupon_block'] ?? ''));
    $printTerms = trim((string) ($data['print_terms'] ?? ''));
    $hasBottomBlock = $couponBlock !== '' || $printTerms !== '';
    $showCourierSummary = filter_var($data['show_label_courier_summary'] ?? true, FILTER_VALIDATE_BOOLEAN);
@endphp
<div class="label-container bdcm-label-size-{{ $labelPaperSize }}{{ $hasBottomBlock ? ' bdcm-label-has-bottom' : '' }}">
    <section class="bdcm-label-section">
        <div class="bdcm-label-iconbox">
            @include('plugins/steadfast::invoice.partials.icons.store')
        </div>
        <div>
            <div class="bdcm-label-title">Sender</div>
            <div class="bdcm-label-line">{{ $brandName }}</div>
            <div class="bdcm-label-line">{{ $businessAddress }}</div>
            <div class="bdcm-label-line">{{ $businessPhone }}</div>
        </div>
    </section>

    <section class="bdcm-label-section">
        <div class="bdcm-label-person-icon">@include('plugins/steadfast::invoice.partials.icons.label-user')</div>
        <div>
            <div class="bdcm-label-title">Receiver</div>
            <div class="bdcm-label-line">{{ $data['customer_name'] ?? '' }}</div>
            <div class="bdcm-label-line">{{ $customerAddress }}</div>
            <div class="bdcm-label-line">{{ $data['customer_phone'] ?? '' }}</div>
        </div>
    </section>

    <section class="bdcm-label-info{{ $showCourierSummary ? '' : ' bdcm-label-info-basic' }}">
        <div class="bdcm-label-info-left">
            <div class="bdcm-label-info-row">@include('plugins/steadfast::invoice.partials.icons.clipboard')<div><div class="bdcm-label-info-label">Order ID</div><div class="bdcm-label-info-value">{{ $orderCode }}</div></div></div>
            <div class="bdcm-label-info-row">@include('plugins/steadfast::invoice.partials.icons.calendar')<div><div class="bdcm-label-info-label">Order Date</div><div class="bdcm-label-info-value">{{ $data['order_date'] ?? '' }}</div></div></div>
        </div>
        @if($showCourierSummary)
            <div class="bdcm-label-vline"></div>
            <div class="bdcm-label-info-right">
                <div class="bdcm-label-info-row">@include('plugins/steadfast::invoice.partials.icons.truck')<div><div class="bdcm-label-info-label">Shipping Method</div><div class="bdcm-label-info-value">{{ $data['courier_name'] ?? 'Courier' }}</div></div></div>
                <div class="bdcm-label-info-row">@include('plugins/steadfast::invoice.partials.icons.money')<div><div class="bdcm-label-info-label">COD Amount</div><div class="bdcm-label-info-value">{{ $codAmountText }}</div></div></div>
            </div>
        @endif
    </section>

    <section class="bdcm-label-qr-barcode">
        <div class="bdcm-label-qr">{!! $data['qr_code_image'] ?? '' !!}</div>
        <div class="bdcm-label-vline"></div>
        <div class="bdcm-label-barcode">
            {!! $data['barcode_image'] ?? '' !!}
            <div class="bdcm-label-tracking{{ $trackingClass }}">{{ $trackingId }}</div>
        </div>
    </section>

    @if ($hasBottomBlock)
        <section class="bdcm-label-bottom">
            {!! $couponBlock !!}

            @if ($printTerms !== '')
                <div class="bdcm-print-terms">
                    <div class="bdcm-print-terms-title">শর্তাবলী:</div>
                    <div class="bdcm-print-terms-text">{!! nl2br(e($printTerms)) !!}</div>
                </div>
            @endif
        </section>
    @endif
</div>
