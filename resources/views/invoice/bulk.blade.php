<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Invoice</title>
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Noto+Sans+Bengali:wght@400;600;700;800&display=swap");

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #fff;
            color: #000;
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Bangla", "Hind Siliguri", "Inter", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.3;
        }

        .bdcm-invoice-page {
            width: 900px;
            max-width: calc(100% - 24px);
            margin: 12px auto;
            padding: 24px 34px 12px;
            border: 2px solid #111;
            background: #fff;
            page-break-after: always;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-invoice-page:last-child {
            page-break-after: auto;
        }

        .bdcm-invoice-header {
            display: grid;
            grid-template-columns: 1fr 270px;
            gap: 24px;
            padding-bottom: 14px;
            border-bottom: 2px solid #111;
        }

        .bdcm-brand-name {
            margin: 0 0 8px;
            font-size: 40px;
            line-height: 1.05;
            font-weight: 800;
        }

        .bdcm-header-meta,
        .bdcm-address-block,
        .bdcm-payment-text,
        .bdcm-total-row {
            font-size: 16px;
        }

        .bdcm-invoice-title {
            margin: 0 0 12px;
            font-size: 44px;
            line-height: 1;
            font-weight: 800;
            text-align: right;
            letter-spacing: 0;
        }

        .bdcm-invoice-meta {
            text-align: right;
            font-size: 17px;
        }

        .bdcm-address-grid {
            display: grid;
            grid-template-columns: 1fr 1px 1fr;
            gap: 34px;
            padding: 17px 0 15px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-address-divider {
            background: #111;
        }

        .bdcm-section-title {
            margin: 0 0 12px;
            font-size: 20px;
            font-weight: 800;
        }

        .bdcm-address-block div {
            margin-bottom: 6px;
        }

        .bdcm-parcel-box {
            display: grid;
            grid-template-columns: 1fr 120px 1fr;
            gap: 18px;
            align-items: center;
            padding: 14px 20px 16px;
            border: 1.5px solid #111;
            border-radius: 6px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-parcel-left,
        .bdcm-parcel-right {
            font-size: 19px;
            font-weight: 800;
        }

        .bdcm-parcel-left div + div {
            margin-top: 14px;
        }

        .bdcm-parcel-right {
            text-align: right;
        }

        .bdcm-qr {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .bdcm-qr svg,
        .bdcm-qr img {
            width: 66px;
            height: 66px;
            object-fit: contain;
        }

        .bdcm-barcode {
            grid-column: 1 / -1;
            display: flex;
            justify-content: center;
            overflow: hidden;
            padding-top: 6px;
        }

        .bdcm-barcode svg,
        .bdcm-barcode img {
            display: block;
            width: min(600px, 100%);
            height: 58px;
            object-fit: contain;
        }

        .bdcm-items {
            width: 100%;
            margin-top: 14px;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: auto;
        }

        .bdcm-items th,
        .bdcm-items td {
            border: 1.5px solid #111;
            padding: 8px 16px;
            vertical-align: middle;
            color: #000;
        }

        .bdcm-items th {
            font-size: 17px;
            font-weight: 800;
            text-align: left;
        }

        .bdcm-items tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-items th:not(:first-child),
        .bdcm-items td:not(:first-child) {
            text-align: center;
        }

        .bdcm-items th:last-child,
        .bdcm-items td:last-child {
            text-align: right;
        }

        .bdcm-item-name {
            width: 46%;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .bdcm-summary {
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 44px;
            margin: 18px 18px 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-payment-title {
            margin-bottom: 12px;
            font-size: 18px;
            font-weight: 800;
        }

        .bdcm-total-row {
            display: grid;
            grid-template-columns: 1fr 150px;
            gap: 18px;
            margin-bottom: 8px;
        }

        .bdcm-total-row div:last-child {
            text-align: right;
        }

        .bdcm-grand-total {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1.5px solid #111;
            font-size: 19px;
            font-weight: 800;
        }

        .bdcm-bottom-block {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-print-coupon {
            display: grid;
            grid-template-columns: 145px 1fr;
            gap: 28px;
            align-items: center;
            margin-top: 14px;
            padding: 12px 26px 12px 22px;
            border: 1.5px dashed #111;
            border-radius: 8px;
            color: #000;
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Bangla", "Hind Siliguri", "Inter", Arial, sans-serif;
            font-size: 16px;
            line-height: 1.36;
            overflow-wrap: anywhere;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-print-coupon::before {
            content: "";
            width: 70px;
            height: 70px;
            justify-self: center;
            border-right: 1px solid #111;
            padding-right: 50px;
            background: center / 62px 62px no-repeat url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='%23000' d='M8 26h48v10H8zM12 38h18v20H12zm22 0h18v20H34zM29 22H15c-6 0-8-5-6-9 2-5 8-5 13 1l7 8zm6 0h14c6 0 8-5 6-9-2-5-8-5-13 1l-7 8zM30 26h4v32h-4z'/%3E%3C/svg%3E");
        }

        .bdcm-print-coupon-text::first-line {
            font-size: 25px;
            font-weight: 800;
        }

        .bdcm-print-terms {
            display: grid;
            grid-template-columns: 130px 1fr;
            gap: 24px;
            margin-top: 12px;
            padding: 12px 22px 12px 18px;
            border: 1.5px solid #111;
            border-radius: 6px;
            color: #000;
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Bangla", "Hind Siliguri", "Inter", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.34;
            overflow-wrap: anywhere;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .bdcm-print-terms::before {
            content: "";
            width: 66px;
            height: 66px;
            justify-self: center;
            border-right: 1px solid #111;
            padding-right: 46px;
            background: center / 58px 58px no-repeat url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='none' stroke='%23000' stroke-width='4' stroke-linecap='round' stroke-linejoin='round' d='M20 10h24v8H20zM16 14H8v44h48V14h-8M20 32l4 4 8-9M20 45l4 4 8-9M38 33h10M38 46h10'/%3E%3C/svg%3E");
        }

        .bdcm-print-terms-title {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .bdcm-footer-note {
            margin-top: 10px;
            text-align: center;
            font-family: "Noto Sans Bengali", "SolaimanLipi", "Bangla", "Hind Siliguri", "Inter", Arial, sans-serif;
            font-size: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        @media print {
            @page {
                margin: 0;
                size: A4 portrait;
            }

            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .bdcm-invoice-page {
                width: auto;
                max-width: none;
                min-height: auto;
                margin: 4px;
                padding: 8px 18px 6px;
            }

            .bdcm-invoice-header {
                padding-bottom: 8px;
            }

            .bdcm-brand-name {
                font-size: 32px;
                margin-bottom: 4px;
            }

            .bdcm-invoice-title {
                font-size: 36px;
                margin-bottom: 6px;
            }

            .bdcm-header-meta,
            .bdcm-invoice-meta,
            .bdcm-address-block,
            .bdcm-payment-text,
            .bdcm-total-row {
                font-size: 13px;
            }

            .bdcm-address-grid {
                padding: 10px 0;
            }

            .bdcm-section-title {
                font-size: 17px;
                margin-bottom: 7px;
            }

            .bdcm-address-block div {
                margin-bottom: 3px;
            }

            .bdcm-parcel-box {
                padding: 8px 16px 9px;
            }

            .bdcm-parcel-left,
            .bdcm-parcel-right {
                font-size: 16px;
            }

            .bdcm-parcel-left div + div {
                margin-top: 8px;
            }

            .bdcm-qr svg,
            .bdcm-qr img {
                width: 50px;
                height: 50px;
            }

            .bdcm-barcode svg,
            .bdcm-barcode img {
                height: 42px;
            }

            .bdcm-items {
                margin-top: 10px;
            }

            .bdcm-items th,
            .bdcm-items td {
                padding: 5px 10px;
                font-size: 12px;
            }

            .bdcm-items th {
                font-size: 14px;
            }

            .bdcm-summary {
                margin: 10px 14px 8px;
            }

            .bdcm-payment-title {
                font-size: 15px;
                margin-bottom: 6px;
            }

            .bdcm-grand-total {
                font-size: 16px;
                margin-top: 5px;
                padding-top: 5px;
            }

            .bdcm-print-coupon {
                grid-template-columns: 104px 1fr;
                gap: 18px;
                margin-top: 8px;
                padding: 8px 18px 8px 14px;
                font-size: 13px;
                line-height: 1.28;
            }

            .bdcm-print-coupon::before {
                width: 52px;
                height: 52px;
                padding-right: 38px;
                background-size: 48px 48px;
            }

            .bdcm-print-coupon-text::first-line {
                font-size: 20px;
            }

            .bdcm-print-terms {
                grid-template-columns: 96px 1fr;
                gap: 16px;
                margin-top: 8px;
                padding: 8px 16px 8px 12px;
                font-size: 12px;
                line-height: 1.25;
            }

            .bdcm-print-terms::before {
                width: 50px;
                height: 50px;
                padding-right: 34px;
                background-size: 46px 46px;
            }

            .bdcm-print-terms-title {
                font-size: 14px;
                margin-bottom: 2px;
            }

            .bdcm-footer-note {
                margin-top: 6px;
                font-size: 12px;
            }
        }

        @media print {
            body.bdcm-paper-a5 {
                font-size: 11px;
                line-height: 1.22;
            }

            body.bdcm-paper-a5 .bdcm-invoice-page {
                margin: 3px;
                padding: 6px 10px 5px;
                border-width: 1.5px;
            }

            body.bdcm-paper-a5 .bdcm-invoice-header {
                grid-template-columns: 1fr 150px;
                gap: 12px;
                padding-bottom: 6px;
                border-bottom-width: 1.5px;
            }

            body.bdcm-paper-a5 .bdcm-brand-name {
                font-size: 24px;
                margin-bottom: 3px;
            }

            body.bdcm-paper-a5 .bdcm-invoice-title {
                font-size: 27px;
                margin-bottom: 4px;
            }

            body.bdcm-paper-a5 .bdcm-header-meta,
            body.bdcm-paper-a5 .bdcm-invoice-meta,
            body.bdcm-paper-a5 .bdcm-address-block,
            body.bdcm-paper-a5 .bdcm-payment-text,
            body.bdcm-paper-a5 .bdcm-total-row {
                font-size: 10px;
            }

            body.bdcm-paper-a5 .bdcm-address-grid {
                grid-template-columns: 1fr 1px 1fr;
                gap: 14px;
                padding: 7px 0;
            }

            body.bdcm-paper-a5 .bdcm-section-title {
                font-size: 13px;
                margin-bottom: 4px;
            }

            body.bdcm-paper-a5 .bdcm-address-block div {
                margin-bottom: 2px;
            }

            body.bdcm-paper-a5 .bdcm-parcel-box {
                grid-template-columns: 1fr 54px 1fr;
                gap: 8px;
                padding: 6px 9px 7px;
                border-width: 1px;
                border-radius: 4px;
            }

            body.bdcm-paper-a5 .bdcm-parcel-left,
            body.bdcm-paper-a5 .bdcm-parcel-right {
                font-size: 12px;
            }

            body.bdcm-paper-a5 .bdcm-parcel-left div + div {
                margin-top: 5px;
            }

            body.bdcm-paper-a5 .bdcm-qr svg,
            body.bdcm-paper-a5 .bdcm-qr img {
                width: 36px;
                height: 36px;
            }

            body.bdcm-paper-a5 .bdcm-barcode {
                padding-top: 3px;
            }

            body.bdcm-paper-a5 .bdcm-barcode svg,
            body.bdcm-paper-a5 .bdcm-barcode img {
                height: 30px;
                width: min(360px, 100%);
            }

            body.bdcm-paper-a5 .bdcm-items {
                margin-top: 7px;
            }

            body.bdcm-paper-a5 .bdcm-items th,
            body.bdcm-paper-a5 .bdcm-items td {
                padding: 4px 6px;
                font-size: 9px;
                border-width: 1px;
            }

            body.bdcm-paper-a5 .bdcm-items th {
                font-size: 10px;
            }

            body.bdcm-paper-a5 .bdcm-summary {
                grid-template-columns: 1fr 190px;
                gap: 16px;
                margin: 7px 8px 6px;
            }

            body.bdcm-paper-a5 .bdcm-payment-title {
                font-size: 11px;
                margin-bottom: 3px;
            }

            body.bdcm-paper-a5 .bdcm-total-row {
                grid-template-columns: 1fr 82px;
                gap: 8px;
                margin-bottom: 3px;
            }

            body.bdcm-paper-a5 .bdcm-grand-total {
                font-size: 12px;
                margin-top: 3px;
                padding-top: 3px;
                border-top-width: 1px;
            }

            body.bdcm-paper-a5 .bdcm-print-coupon {
                grid-template-columns: 54px 1fr;
                gap: 10px;
                margin-top: 6px;
                padding: 6px 10px 6px 8px;
                border-width: 1px;
                border-radius: 5px;
                font-size: 10px;
                line-height: 1.22;
            }

            body.bdcm-paper-a5 .bdcm-print-coupon::before {
                width: 32px;
                height: 32px;
                padding-right: 18px;
                background-size: 28px 28px;
            }

            body.bdcm-paper-a5 .bdcm-print-coupon-text::first-line {
                font-size: 15px;
            }

            body.bdcm-paper-a5 .bdcm-print-terms {
                grid-template-columns: 50px 1fr;
                gap: 9px;
                margin-top: 6px;
                padding: 6px 10px 6px 8px;
                border-width: 1px;
                border-radius: 4px;
                font-size: 9px;
                line-height: 1.2;
            }

            body.bdcm-paper-a5 .bdcm-print-terms::before {
                width: 30px;
                height: 30px;
                padding-right: 16px;
                background-size: 27px 27px;
            }

            body.bdcm-paper-a5 .bdcm-print-terms-title {
                font-size: 10px;
                margin-bottom: 1px;
            }

            body.bdcm-paper-a5 .bdcm-footer-note {
                margin-top: 4px;
                font-size: 9px;
            }
        }
    </style>
    @php
        $paperSize = ($pdfData[0]['invoice_paper_size'] ?? 'a4') === 'a5' ? 'a5' : 'a4';
    @endphp
    @if ($paperSize === 'a5')
        <style>
            @media print {
                @page {
                    margin: 0;
                    size: A5 portrait;
                }
            }
        </style>
    @endif
</head>
<body class="bdcm-paper-{{ $paperSize }}">
@php
    $moneyValue = function ($value): float {
        return (float) preg_replace('/[^\d.-]/', '', (string) $value);
    };
    $money = function ($value) use ($moneyValue): string {
        return '&#2547;' . number_format($moneyValue($value), 2);
    };
@endphp
@foreach($pdfData as $data)
    @php
        $businessName = 'hafsamart.com';
        $businessAddress = ($data['company_address'] ?? null) ?: 'Jamalpur Sadar, Jamalpur';
        $businessPhone = ($data['company_phone'] ?? null) ?: '01707931900';
        $websiteUrl = 'hafsamart.com';
        $customerAddressLines = array_filter([
            $data['customer_address'] ?? null,
            trim(implode(', ', array_filter([$data['customer_city'] ?? null, $data['customer_state'] ?? null]))),
            trim(implode(', ', array_filter([$data['customer_country'] ?? null, $data['customer_zip_code'] ?? null]))),
        ]);
        $codAmount = ! empty($data['courier_amount'] ?? $data['steadfast_amount']) ? ($data['courier_amount'] ?? $data['steadfast_amount']) : ($data['total_amount'] ?? 0);
        $invoiceNumber = trim((string) $data['order_code']);
        $invoiceNumber = str_starts_with($invoiceNumber, '#') ? $invoiceNumber : '#' . $invoiceNumber;
    @endphp
    <div class="bdcm-invoice-page">
        <header class="bdcm-invoice-header">
            <div>
                <h1 class="bdcm-brand-name">{{ $businessName }}</h1>
                <div class="bdcm-header-meta">{{ $businessAddress }}</div>
                <div class="bdcm-header-meta">{{ $businessPhone }} | {{ $websiteUrl }}</div>
            </div>
            <div>
                <h2 class="bdcm-invoice-title">INVOICE</h2>
                <div class="bdcm-invoice-meta">Invoice No: {{ $invoiceNumber }}</div>
                <div class="bdcm-invoice-meta">Date: {{ $data['order_date'] }}</div>
            </div>
        </header>

        <section class="bdcm-address-grid">
            <div>
                <h3 class="bdcm-section-title">Invoice To:</h3>
                <div class="bdcm-address-block">
                    <div>{{ $data['customer_name'] }}</div>
                    @foreach($customerAddressLines as $line)
                        <div>{{ $line }}</div>
                    @endforeach
                    <div>{{ $data['customer_phone'] }}</div>
                </div>
            </div>
            <div class="bdcm-address-divider"></div>
            <div>
                <h3 class="bdcm-section-title">Pay To:</h3>
                <div class="bdcm-address-block">
                    <div>{{ $businessName }}</div>
                    <div>{{ $businessAddress }}</div>
                    <div>{{ $businessPhone }}</div>
                </div>
            </div>
        </section>

        <section class="bdcm-parcel-box">
            <div class="bdcm-parcel-left">
                <div>Shipping Method: <span>{{ $data['courier_name'] ?? 'Courier' }}</span></div>
                <div>Parcel ID: <span>#{{ $data['courier_consignment_id'] ?? $data['steadfast_consignment_id'] }}</span></div>
            </div>
            <div class="bdcm-qr">{!! $data['qr_code_image'] !!}</div>
            <div class="bdcm-parcel-right">COD Amount: {!! $money($codAmount) !!}</div>
            <div class="bdcm-barcode">{!! $data['barcode_image'] !!}</div>
        </section>

        <table class="bdcm-items">
            <thead>
            <tr>
                <th class="bdcm-item-name">Item</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Total</th>
            </tr>
            </thead>
            <tbody>
            @foreach($data['order_products'] as $product)
                @php
                    $qty = (int) ($product->qty ?? 0);
                    $price = $moneyValue($product->price ?? 0);
                @endphp
                <tr>
                    <td class="bdcm-item-name">{{ $product->product_name }}</td>
                    <td>{!! $money($price) !!}</td>
                    <td>{{ $qty }}</td>
                    <td>{!! $money($qty * $price) !!}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <section class="bdcm-summary">
            <div>
                <div class="bdcm-payment-title">Payment info:</div>
                <div class="bdcm-payment-text">Cash on Delivery (COD)</div>
            </div>
            <div>
                <div class="bdcm-total-row">
                    <div><strong>Subtotal</strong></div>
                    <div>{!! $money($data['sub_total']) !!}</div>
                </div>
                <div class="bdcm-total-row">
                    <div>Delivery Charge</div>
                    <div>{!! $money($data['shipping_amount']) !!}</div>
                </div>
                <div class="bdcm-total-row bdcm-grand-total">
                    <div>Grand Total</div>
                    <div>{!! $money($data['total_amount']) !!}</div>
                </div>
            </div>
        </section>

        <div class="bdcm-bottom-block">
            {!! $data['coupon_block'] ?? '' !!}

            @if (! empty($data['print_terms']))
                <div class="bdcm-print-terms">
                    <div>
                        <div class="bdcm-print-terms-title">শর্তাবলী:</div>
                        <div>{!! nl2br(e($data['print_terms'])) !!}</div>
                    </div>
                </div>
            @endif
            <div class="bdcm-footer-note">ধন্যবাদ! আবার শপিং করুন <strong>hafsamart.com</strong>-এ</div>
        </div>
    </div>
@endforeach
</body>
</html>
