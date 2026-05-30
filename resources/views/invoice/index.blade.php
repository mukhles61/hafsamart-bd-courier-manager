<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $courier_name ?? 'Courier' }} Invoice</title>

</head>

<body class="steadfast-invoice">
<style>
        

        @import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;700&family=Noto+Sans+Bengali:wght@400;500;700&display=swap");

        .steadfast-invoice,
        .steadfast-invoice * {
            box-sizing: border-box;
        }
        
        .steadfast-invoice table th {
            background-color: transparent !important;
        }
        
        .steadfast-invoice table tbody td {
            background-color: transparent !important;
        }
        
        .steadfast-invoice table tbody tr:nth-child(2n) td, fieldset, fieldset legend {
            background-color: transparent !important;
        }
        
        .steadfast-invoice .stdf-courier-logo {
            width: 16% !important;
        }
        
        .steadfast-invoice {
            color: #666;
            font-family: "Inter", "Noto Sans Bengali", "Hind Siliguri", "SolaimanLipi", Arial, sans-serif;
            font-size: 14px;
            font-weight: 400;
            line-height: 1.6em;
            overflow-x: hidden;
            background-color: #f5f6fa;
        }
        
        .steadfast-invoice table {
            width: 100%;
            caption-side: bottom;
            border-collapse: collapse;
            border: none;
        }
        
        .steadfast-invoice table td {
            border: none;
        }
        
        /**
         * 1. Add the correct box sizing in Firefox.
         * 2. Show the overflow in Edge and IE.
         */
        .steadfast-invoice .hr hr {
            -webkit-box-sizing: content-box;
            box-sizing: content-box; /* 1 */
            height: 0; /* 1 */
            overflow: visible; /* 2 */
        }
        
        .steadfast-invoice table tr td {
            padding: 10px 15px;
            line-height: 1.55em;
        }
        
        .steadfast-invoice table thead tr th {
            padding: 6px 8px;
            border: none !important;
            text-align: left;
        }
        
        .steadfast-invoice table thead tr th:last-child {
            text-align: right;
        }
        
        .steadfast-invoice .tm_table .std-payment-info {
            padding-bottom: 10px;
        }
        
        .steadfast-invoice .std-payment-info table tbody tr td {
            padding-bottom: 0;
        }
        
        /*--------------------------------------------------------------
        2. Typography
        ----------------------------------------------------------------*/
        
        .steadfast-invoice .std-consignment {
            margin-bottom: 15px !important;
        }
        
        .steadfast-invoice .std-consignment h5 {
            margin-top: 15px;
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        /*--------------------------------------------------------------
        3. Invoice General Style
        ----------------------------------------------------------------*/
        .steadfast-invoice .tm_f16 {
            font-size: 16px;
        }
        
        .steadfast-invoice .tm_f30 {
            font-size: 30px;
        }
        
        .steadfast-invoice .tm_semi_bold {
            font-weight: 600;
        }
        
        .steadfast-invoice .tm_bold {
            font-weight: 700;
        }
        
        .steadfast-invoice .tm_m0 {
            margin: 0;
        }
        
        .steadfast-invoice .tm_pt0 {
            padding-top: 0;
        }
        
        .steadfast-invoice .tm_width_1 {
            width: 8.33333333%;
        }
        
        .steadfast-invoice .tm_width_2 {
            width: 16.66666667%;
        }
        
        .steadfast-invoice .tm_width_3 {
            width: 25% !important;
        }
        
        .steadfast-invoice .tm_width_4 {
            width: 33.33333333% !important;
        }
        
        .steadfast-invoice .tm_border {
            border: 1px solid #dbdfea;
        }
        
        .steadfast-invoice .tm_border_bottom {
            border-bottom: 1px solid #dbdfea;
        }
        
        .steadfast-invoice .tm_border_top {
            border-top: 1px solid #dbdfea;
        }
        
        .steadfast-invoice .tm_round_border {
            border: 1px solid #dbdfea;
            overflow: hidden;
            border-radius: 6px;
            max-width: 100%;
        }
        
        .steadfast-invoice .tm_primary_color {
            color: #111;
        }
        
        .steadfast-invoice .tm_ternary_color {
            color: #b5b5b5;
        }
        
        .steadfast-invoice .tm_gray_bg {
            background: #f5f6fa;
        }
        
        .steadfast-invoice .tm_invoice_in {
            position: relative;
            z-index: 100;
        }
        
        .steadfast-invoice .tm_container {
            max-width: 900px;
            padding: 30px 15px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
        }
        
        .steadfast-invoice .tm_text_uppercase {
            text-transform: uppercase;
        }
        
        .steadfast-invoice .tm_text_right {
            text-align: right;
        }
        
        .steadfast-invoice .tm_align_center {
            -webkit-box-align: center;
            -ms-flex-align: center;
            /*align-items: center;*/
        }
        
        .steadfast-invoice .tm_border_top_0 {
            border-top: 0;
        }
        
        .steadfast-invoice .tm_border_none {
            border: none !important;
        }
        
        .steadfast-invoice .tm_table_responsive {
            overflow-x: auto;
        }
        
        .steadfast-invoice .tm_table_responsive > table {
            min-width: 600px;
        }
        
        .steadfast-invoice hr {
            background: #dbdfea;
            height: 1px;
            border: none;
            margin: 0;
        }
        
        .steadfast-invoice .tm_invoice {
            background: #fff;
            border-radius: 10px;
            padding: 50px;
            max-width: 100%;
            overflow: hidden;
        }
        
        .steadfast-invoice .tm_invoice_footer {
            display: -webkit-box;
            display: -ms-flexbox;
            display: flex;
        }
        
        .steadfast-invoice .tm_invoice_footer table {
            margin-top: -1px;
        }
        
        .steadfast-invoice .tm_invoice_footer .tm_left_footer {
            width: 58%;
            padding: 10px 15px;
            -webkit-box-flex: 0;
            -ms-flex: none;
            flex: none;
        }
        
        .steadfast-invoice .tm_invoice_footer .tm_right_footer {
            width: 42%;
        }
        
        .steadfast-invoice .tm_note {
            margin-top: 30px;
            font-style: italic;
        }
        
        .steadfast-invoice .tm_invoice_right {
            -webkit-box-flex: 0;
            -ms-flex: none;
            flex: none;
            width: auto;
        }
        
        .steadfast-invoice .tm_invoice_head {
            display: -webkit-box;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-pack: justify;
            -ms-flex-pack: justify;
            justify-content: space-between;
        }
        
        .steadfast-invoice .tm_invoice_head .tm_invoice_right div {
            line-height: 1em;
        }
        
        .steadfast-invoice .tm_invoice_info {
            display: -webkit-box;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-align: center;
            -ms-flex-align: center;
            align-items: center;
            -webkit-box-pack: justify;
            -ms-flex-pack: justify;
            justify-content: space-between;
        }
        
        .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_seperator {
            min-height: 2px;
            border-radius: 1.6em;
            -webkit-box-flex: 1;
            -ms-flex: 1;
            flex: 1;
            margin-right: 20px;
            background-color: black;
        }
        
        .steadfast-invoice .invoice_img img {
            height: 25px;
        }
        
        .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_info_list {
            display: -webkit-box;
            display: -ms-flexbox;
            display: flex;
        }
        
        .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_info_list > *:not(:last-child) {
            margin-right: 20px;
        }
        
        .steadfast-invoice .tm_invoice.tm_style1 .tm_logo img {
            max-height: 50px;
            max-width: 190px;
            object-fit: contain;
        }

        .steadfast-invoice .bdcm-logo-fallback {
            display: inline-flex;
            align-items: center;
            min-height: 42px;
            color: #111;
            font-size: 18px;
            font-weight: 800;
        }

        .steadfast-invoice .bdcm-courier-parcel-grid {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) 88px minmax(210px, 1fr);
            gap: 20px;
            align-items: center;
            max-width: 100%;
        }

        .steadfast-invoice .bdcm-courier-parcel-id,
        .steadfast-invoice .bdcm-courier-cod {
            min-width: 0;
        }

        .steadfast-invoice .bdcm-courier-cod {
            text-align: right;
        }

        .steadfast-invoice .bdcm-courier-cod h5 {
            font-size: 20px;
            line-height: 1.25;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .steadfast-invoice .bdcm-courier-parcel-id h5 {
            font-size: 18px;
            line-height: 1.25;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .steadfast-invoice .bdcm-courier-qr {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
        }

        .steadfast-invoice .bdcm-courier-qr svg,
        .steadfast-invoice .bdcm-courier-qr img {
            width: 72px;
            height: 72px;
            max-width: 72px;
            object-fit: contain;
        }

        .steadfast-invoice .bdcm-courier-barcode {
            display: flex;
            justify-content: center;
            align-items: center;
            max-width: 100%;
            margin-top: 12px;
            overflow: hidden;
        }

        .steadfast-invoice .bdcm-courier-barcode svg,
        .steadfast-invoice .bdcm-courier-barcode img {
            width: min(100%, 460px);
            max-width: 100%;
            height: 48px;
            object-fit: contain;
            display: block;
        }

        .steadfast-invoice .bdcm-product-name {
            font-family: "Inter", "Noto Sans Bengali", "Hind Siliguri", "SolaimanLipi", Arial, sans-serif;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        
        .steadfast-invoice .tm_invoice_wrap {
            position: relative;
        }
        
        .steadfast-invoice .tm_note_list li:not(:last-child) {
            margin-bottom: 5px;
        }
        
        .steadfast-invoice .tm_list.tm_style1 {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .steadfast-invoice .tm_list.tm_style1 svg {
            width: 16px;
            height: initial;
        }
        
        .steadfast-invoice .tm_list.tm_style1 li {
            padding-left: 25px;
            position: relative;
        }
        
        .steadfast-invoice .tm_list.tm_style1 li:not(:last-child) {
            margin-bottom: 5px;
        }
        
        .steadfast-invoice .tm_list.tm_style1.tm_text_right li {
            padding-left: 0;
            padding-right: 25px;
        }
        
        .steadfast-invoice .tm_padd_15_20 {
            padding: 15px 20px;
        }
        
        
        .steadfast-invoice .tm_padd_15 {
            padding: 15px;
        }

        .qr-code-container svg {
            width: 70px;
            height: 70px;
            padding: 0;
            margin: 0;
        }
        .qr-code-container {
            display: flex;
            align-content: center;
            justify-content: center;
            align-items: center;
            flex-wrap: nowrap;
            flex-direction: column;
            gap: 10px;
        }

        .steadfast-invoice .bdcm-print-coupon {
            margin-top: 16px;
            padding: 12px 14px;
            border: 1px solid #111;
            border-radius: 4px;
            color: #111;
            font-family: "Noto Sans Bengali", "Hind Siliguri", "SolaimanLipi", "Inter", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            overflow-wrap: anywhere;
            background: #fff;
        }

        .steadfast-invoice .bdcm-print-coupon-title {
            font-weight: 800;
            font-size: 15px;
            margin-bottom: 6px;
        }

        .steadfast-invoice .bdcm-print-coupon-code {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .steadfast-invoice .bdcm-print-coupon-meta {
            font-weight: 700;
            margin-bottom: 6px;
        }

        .steadfast-invoice .bdcm-print-terms {
            margin-top: 10px;
            padding: 12px 14px;
            border: 1px solid #111;
            border-radius: 4px;
            color: #111;
            font-family: "Noto Sans Bengali", "Hind Siliguri", "SolaimanLipi", "Inter", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.45;
            overflow-wrap: anywhere;
            background: #fff;
        }

        .steadfast-invoice .bdcm-print-terms-title {
            font-weight: 800;
            margin-bottom: 5px;
        }
           
        
        
        @media (max-width: 767px) {
            .steadfast-invoice .tm_invoice {
                padding: 30px 20px;
            }

            .steadfast-invoice .bdcm-courier-parcel-grid {
                grid-template-columns: 1fr;
                text-align: left;
            }

            .steadfast-invoice .bdcm-courier-cod {
                text-align: left;
            }
        
            .steadfast-invoice .tm_invoice .tm_right_footer {
                width: 100%;
            }
        
            .steadfast-invoice .tm_invoice_footer {
                -webkit-box-orient: vertical;
                -webkit-box-direction: reverse;
                -ms-flex-direction: column-reverse;
                flex-direction: column-reverse;
            }
        
            .steadfast-invoice .tm_invoice_footer .tm_left_footer {
                width: 100%;
                border-top: 1px solid #dbdfea;
                margin-top: -1px;
                padding: 15px 0;
            }
        
            .steadfast-invoice .tm_invoice_footer.tm_type1 {
                -webkit-box-orient: vertical;
                -webkit-box-direction: normal;
                -ms-flex-direction: column;
                flex-direction: column;
            }
        
            .steadfast-invoice .tm_invoice.tm_style2 .tm_invoice_info > * {
                width: 100%;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 {
                padding: 30px 20px;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_invoice_head {
                height: initial;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_invoice_info {
                -webkit-box-orient: vertical;
                -webkit-box-direction: normal;
                -ms-flex-direction: column;
                flex-direction: column;
                -webkit-box-align: start;
                -ms-flex-align: start;
                align-items: flex-start;
                padding-left: 15px;
                padding-right: 15px;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_invoice_seperator {
                width: 100%;
                -webkit-transform: initial;
                transform: initial;
                right: 0;
                top: 0;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_logo img {
                max-height: 60px;
            }
        
            .steadfast-invoice .tm_border_none_md {
                border: none !important;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_invoice_seperator,
            .tm_invoice.tm_style1.tm_type1 .tm_invoice_seperator img {
                -webkit-transform: initial;
                transform: initial;
            }
        
            .steadfast-invoice .tm_shape_2.tm_type1 {
                display: none;
            }
        }
        
        @media (max-width: 500px) {
            .steadfast-invoice .tm_border_none_sm {
                border: none !important;
            }
        
            .steadfast-invoice .tm_m0_sm {
                margin-bottom: 0;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_logo {
                margin-bottom: 10px;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_head {
                -webkit-box-orient: vertical;
                -webkit-box-direction: normal;
                -ms-flex-direction: column;
                flex-direction: column;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_head .tm_invoice_left,
            .tm_invoice.tm_style1 .tm_invoice_head .tm_invoice_right {
                width: 100%;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_head .tm_invoice_right {
                text-align: left;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_left {
                max-width: 100%;
            }
        
            .steadfast-invoice .tm_f50 {
                font-size: 30px;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_info {
                -webkit-box-orient: vertical;
                -webkit-box-direction: reverse;
                -ms-flex-direction: column-reverse;
                flex-direction: column-reverse;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_seperator {
                -webkit-box-flex: 0;
                -ms-flex: none;
                flex: none;
                width: 100%;
                margin-right: 0;
                min-height: 5px;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_info_list {
                width: 100%;
                -ms-flex-wrap: wrap;
                flex-wrap: wrap;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1 .tm_invoice_seperator + .tm_invoice_info_list {
                margin-bottom: 5px;
            }
        
            .steadfast-invoice .tm_f30 {
                font-size: 22px;
            }
        }
        
        /*--------------------------------------------------------------
          Will apply only print window
        ----------------------------------------------------------------*/

         /* Page Break for Printing */
         .page-break {
       
       page-break-after: always;  /* Forces a page break after the element */
       page-break-inside: avoid;  /* Prevents page breaks inside the element */
   }
        @media print {
        
            @page {
                size: auto;
                margin: 0;
            }

             /* Page Break for Printing */
        .page-break {
       
       page-break-after: always;  /* Forces a page break after the element */
       page-break-inside: avoid;  /* Prevents page breaks inside the element */
   }
        
            .steadfast-invoice .tm_gray_bg {
                background-color: #f5f6fa !important;
                -webkit-print-color-adjust: exact;
        
            }
        
            .steadfast-invoice .tm_ternary_color {
                color: #b5b5b5 !important;
                -webkit-print-color-adjust: exact;
            }
        
            .steadfast-invoice .tm_hide_print {
                display: none !important;
            }
        
            .steadfast-invoice .hr hr {
                background: #dbdfea !important;
                -webkit-print-color-adjust: exact;
            }
        
            .steadfast-invoice .tm_invoice.tm_style1.tm_type1 .tm_invoice_seperator {
                top: initial;
                margin-right: 0;
                border-radius: 0;
                -webkit-transform: skewX(35deg);
                transform: skewX(35deg);
                position: absolute;
                height: 100%;
                width: 57.5%;
                right: -60px;
                overflow: hidden;
                border: none;
            }
        }
        
            </style>
<div class="tm_container">
    <div class="tm_invoice_wrap">
        <div class="tm_invoice tm_style1" id="tm_download_section">
            <div class="tm_invoice_in">
                @php
                    $companyLogoUrl = ! empty($company_logo) ? asset('public/storage/' . ltrim((string) $company_logo, '/')) : null;
                    $businessName = $company_name ?: 'Hafsa Mart Official';
                @endphp
                <div class="tm_invoice_head tm_align_center tm_mb20">
                    <div class="tm_invoice_left">
                        <div class="tm_logo bdcm-invoice-logo">
                            @if ($companyLogoUrl)
                                <img src="{{ $companyLogoUrl }}" alt="{{ $businessName }} Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                <span class="bdcm-logo-fallback" style="display:none;">{{ $businessName }}</span>
                            @else
                                <span class="bdcm-logo-fallback">{{ $businessName }}</span>
                            @endif
                        </div>
                        
                    </div>
                    <div class="tm_invoice_right tm_text_right">
                        <div class="tm_primary_color tm_f30 tm_text_uppercase">Invoice</div>
                    </div>
                </div>
                <div class="tm_invoice_info tm_mb20">
                    <div class="tm_invoice_seperator"></div>
                    <div class="tm_invoice_info_list">
                        <p class="tm_invoice_number tm_m0">Invoice No: <b class="tm_primary_color">{{ $order_code }}</b></p>
                        <p class="tm_invoice_date tm_m0">Date: <b class="tm_primary_color">{{ $order_date }}</b></p>
                    </div>
                </div>
                <div class="tm_invoice_head tm_mb10">
                    <div class="tm_invoice_left">
                        <p class="tm_mb2"><b class="tm_primary_color">Invoice To:</b></p>
                        <p>
                            {{ $customer_name }}
                            <br>
                            {{ $customer_address }}, {{ $customer_city }}, {{ $customer_state }}
                            <br>
                            {{ $customer_country }}, {{ $customer_zip_code }}
                            <br>
                            {{ $customer_email }}
                            <br>
                            {{ $customer_phone }}
                        </p>
                    </div>
                    <div class="tm_invoice_right tm_text_right">
                        <p class="tm_mb2"><b class="tm_primary_color">Pay To:</b></p>
                        <p>
                            {{ $company_name }}
                            <br>
                            {{ $company_address }}
                            <br>
                            {{ $company_phone }}
                        </p>
                    </div>
                </div>
                <div class="std-consignment">
                    <div class="tm_padd_15_20 tm_round_border">
                        <div class="tm_mb10 tm_invoice_head tm_align_center">
                            <div class="tm_invoice_left">
                                <p class="tm_mb3"><b class="tm_primary_color">Courier Information</b></p>
                            </div>
                            <div class="tm_invoice_right tm_text_right invoice_img stdf-courier-logo">
                                @if (! empty($courier_logo_url))
                                    <img src="{{ $courier_logo_url }}" alt="{{ $courier_name ?? 'Courier' }} Logo">
                                @else
                                    <strong class="bdcm-logo-fallback">{{ $courier_name ?? 'Courier' }}</strong>
                                @endif
                            </div>
                        </div>
                        <hr class="hr">
                        <div class="bdcm-courier-parcel-grid tm_mb10">
                            <div class="bdcm-courier-parcel-id">
                                <h5 class="tm_mb2"><b class="tm_primary_color">Parcel ID: #{{ $courier_consignment_id ?? $steadfast_consignment_id }}</b></h5>
                                <p class="tm_mb0"><b class="tm_primary_color">Shipping Method:</b> {{ $courier_name ?? 'Courier' }}</p>
                            </div>

                            <div class="bdcm-courier-qr">
                                {!! $qr_code_image !!}
                            </div>

                            <div class="bdcm-courier-cod">
                                <h5 class="tm_mb2">
                                    <b class="tm_primary_color">
                                        COD Amount: &#2547;
                                        {{ !empty($courier_amount ?? $steadfast_amount) ? ($courier_amount ?? $steadfast_amount) : $total_amount }}
                                    </b>
                                </h5>
                            </div>
                        </div>
                        <div class="bdcm-courier-barcode">
                            {!! $barcode_image !!}
                        </div>
                    </div>
                </div>
                <div class="tm_table tm_style1 tm_mb30">
                    <div class="tm_round_border">
                        <div class="tm_table_responsive">
                            <table>
                                <thead>
                                <tr>
                                    <th class="tm_width_3 tm_semi_bold tm_primary_color tm_gray_bg">Item</th>
                                    <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Price</th>
                                    <th class="tm_width_1 tm_semi_bold tm_primary_color tm_gray_bg">Qty</th>
                                    <th class="tm_width_2 tm_semi_bold tm_primary_color tm_gray_bg">Total</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($order_products as $product)
                                <tr>
                                    <td class="tm_width_3 bdcm-product-name">{{ $product->product_name }}</td>
                                    <td class="tm_width_2">&#2547;{{ $product->price }}</td>
                                    <td class="tm_width_1">{{ $product->qty }}</td>
                                    <td class="tm_width_2 tm_text_right">&#2547;{{ $product->qty * $product->price }}</td>
                                </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tm_invoice_footer std-payment-info">
                        <div class="tm_left_footer">
                            <p class="tm_mb2"><b class="tm_primary_color">Payment info:</b></p>
                            <p class="tm_m0">{{ $order_payment_method }}</p>
                        </div>
                        <div class="tm_right_footer">
                            <table>
                                <tbody>
                                <tr>
                                    <td class="tm_width_3 tm_primary_color tm_border_none tm_bold">Subtotal</td>
                                    <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none tm_bold">&#2547;{{ $sub_total }}</td>
                                </tr>
                                <tr>
                                    <td class="tm_width_3 tm_primary_color tm_border_none tm_pt0">Shipping cost</td>
                                    <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none tm_pt0">&#2547;{{ $shipping_amount }}</td>
                                </tr>
                                <tr>
                                    <td class="tm_width_3 tm_primary_color tm_border_none tm_pt0">Tax <span class="tm_ternary_color">(0%)</span></td>
                                    <td class="tm_width_3 tm_primary_color tm_text_right tm_border_none tm_pt0">&#2547;{{ $tax_amount }}</td>
                                </tr>
                                <tr class="tm_border_top tm_border_bottom">
                                    <td class="tm_width_3 tm_border_top_0 tm_border_bottom tm_bold tm_f16 tm_primary_color">Grand Total</td>
                                    <td class="tm_width_3 tm_border_top_0 tm_border_bottom tm_bold tm_f16 tm_primary_color tm_text_right">&#2547;{{ $total_amount }}</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                {!! $coupon_block ?? '' !!}
                @if (! empty($print_terms))
                    <div class="bdcm-print-terms">
                        <div class="bdcm-print-terms-title">শর্তাবলী:</div>
                        <div>{!! nl2br(e($print_terms)) !!}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>


</div>
</body>
</html>
