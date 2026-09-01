@extends('core/base::layouts.master')

@section('content')

<!-- load css files -->
@include('plugins/steadfast::partial.css')

<!-- load the model -->
@include('plugins/steadfast::partial.modal')

<div class="bd-courier-manager-page bdcm-orders-page table-wrapper">

    <div class="card has-actions has-filter">
        <style>
            #bulk_action{
                background: #FFF;
                color: #28a745;
                border-color: #28a745;
            }
            #bulk_action:hover{
                background: #28a745;
                color: #fff;
                border-color: #28a745;
            }
            #bulk_action:focus, #bulk_action:active {
                background: #28a745;
                color: #fff;
                border-color: #28a745;
            }
            #steadfast_filter_button{
                background: #FFF;
                color: #28a745;
                border-color: #28a745;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            #steadfast_filter_button:hover,
            #steadfast_filter_button:focus,
            #steadfast_filter_button:active{
                background: #28a745;
                color: #fff;
                border-color: #28a745;
            }
            #steadfast_filter_button i{
                font-size: 12px;
            }
            .bdcm-order-toolbar {
                display: grid;
                gap: 12px;
                padding: 12px 12px 6px;
                background: #fff;
                border-bottom: 1px solid #edf2f7;
            }
            .bdcm-order-kpis {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 8px;
            }
            .bdcm-order-kpi {
                min-height: 58px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                padding: 9px 10px;
                display: grid;
                grid-template-columns: auto 1fr auto;
                gap: 8px;
                align-items: center;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
                color: inherit;
                text-decoration: none;
                transition: .15s ease;
            }
            .bdcm-order-kpi:hover {
                border-color: #206bc4;
                box-shadow: 0 10px 24px rgba(32, 107, 196, .10);
                text-decoration: none;
                transform: translateY(-1px);
            }
            .bdcm-order-kpi.is-active {
                border-color: #206bc4;
                background: #eff6ff;
                box-shadow: 0 8px 20px rgba(32, 107, 196, .12);
            }
            .bdcm-order-kpi-icon {
                width: 30px;
                height: 30px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
            }
            .bdcm-order-kpi-label {
                color: #52677a;
                font-size: 12px;
                line-height: 1.15;
                font-weight: 600;
            }
            .bdcm-order-kpi-value {
                color: #0f172a;
                font-size: 18px;
                line-height: 1;
                font-weight: 800;
            }
            .bdcm-order-kpi-trend {
                display: none;
            }
            .bdcm-order-kpi-trend strong { color: #16a34a; }
            .bdcm-kpi-amber .bdcm-order-kpi-icon { color: #d97706; background: #fef3c7; }
            .bdcm-kpi-blue .bdcm-order-kpi-icon { color: #2563eb; background: #dbeafe; }
            .bdcm-kpi-orange .bdcm-order-kpi-icon { color: #ea580c; background: #ffedd5; }
            .bdcm-kpi-green .bdcm-order-kpi-icon { color: #16a34a; background: #dcfce7; }
            .bdcm-kpi-red .bdcm-order-kpi-icon { color: #dc2626; background: #fee2e2; }
            .bdcm-kpi-purple .bdcm-order-kpi-icon { color: #7c3aed; background: #ede9fe; }
            .bdcm-kpi-cyan .bdcm-order-kpi-icon { color: #0891b2; background: #cffafe; }
            .bdcm-kpi-slate .bdcm-order-kpi-icon { color: #475569; background: #e2e8f0; }
            .bdcm-kpi-gray-red .bdcm-order-kpi-icon { color: #b91c1c; background: #f1f5f9; }
            .bdcm-status-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                min-width: 96px;
                padding: 7px 10px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 12px;
                line-height: 1;
                border: 1px solid transparent;
                white-space: nowrap;
            }
            .bdcm-status-badge i { font-size: 11px; }
            .bdcm-status-amber { color: #b45309; background: #fef3c7; border-color: #fde68a; }
            .bdcm-status-blue { color: #1d4ed8; background: #dbeafe; border-color: #bfdbfe; }
            .bdcm-status-purple { color: #6d28d9; background: #ede9fe; border-color: #ddd6fe; }
            .bdcm-status-slate { color: #334155; background: #e2e8f0; border-color: #cbd5e1; }
            .bdcm-status-cyan { color: #0e7490; background: #cffafe; border-color: #a5f3fc; }
            .bdcm-status-orange { color: #c2410c; background: #ffedd5; border-color: #fed7aa; }
            .bdcm-status-green { color: #15803d; background: #dcfce7; border-color: #bbf7d0; }
            .bdcm-status-red { color: #b91c1c; background: #fee2e2; border-color: #fecaca; }
            .bdcm-status-gray-red { color: #991b1b; background: #f8fafc; border-color: #e2e8f0; }
            .bdcm-date-filter {
                display: grid;
                grid-template-columns: 1fr auto;
                align-items: end;
                gap: 12px;
                padding: 12px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            }
            .bdcm-date-filter-fields {
                display: grid;
                grid-template-columns: minmax(140px, .8fr) minmax(140px, .8fr) minmax(145px, .9fr) minmax(145px, .9fr) minmax(190px, 1.2fr);
                align-items: end;
                gap: 10px;
                min-width: 0;
            }
            .bdcm-date-field {
                min-width: 0;
            }
            .bdcm-date-field label {
                display: flex;
                align-items: center;
                gap: 6px;
                margin-bottom: 5px;
                color: #475569;
                font-size: 12px;
                font-weight: 600;
            }
            .bdcm-date-field label i {
                color: #206bc4;
            }
            .bdcm-date-filter-actions {
                display: flex;
                align-items: center;
                gap: 8px;
                white-space: nowrap;
            }
            .bdcm-date-filter .btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                min-height: 38px;
            }
            .bdcm-courier-badge {
                display: inline-flex;
                align-items: center;
                min-width: 64px;
                min-height: 24px;
                padding: 3px 7px;
                border-radius: 6px;
                font-weight: 700;
                font-size: 11px;
                justify-content: center;
                white-space: nowrap;
            }
            .bdcm-courier-name {
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .bdcm-courier-steadfast { color: #dc2626; background: #fee2e2; }
            .bdcm-courier-pathao { color: #111827; background: #e5e7eb; }
            .bdcm-courier-redx { color: #dc2626; background: #fee2e2; }
            .bdcm-courier-carrybee { color: #b45309; background: #fef3c7; }
            .bdcm-courier-empty {
                display: inline-block;
                width: 52px;
                height: 14px;
                border-radius: 999px;
                background: #d4edda;
                border: 1px solid #c3e6cb;
            }
            .bdcm-courier-option {
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                padding: 10px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                background: #fff;
                width: 100%;
                min-height: 58px;
            }
            .bdcm-courier-option.is-disabled {
                opacity: .58;
                cursor: not-allowed;
            }
            .bdcm-send-courier-logo {
                display: inline-flex;
                width: 96px;
                height: 38px;
                align-items: center;
                justify-content: center;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                padding: 6px 8px;
            }
            .bdcm-send-courier-logo img {
                max-width: 78px;
                max-height: 24px;
                object-fit: contain;
            }
            .bdcm-send-courier-meta {
                display: flex;
                align-items: center;
                gap: 9px;
                min-width: 0;
            }
            .bdcm-send-courier-text {
                display: grid;
                gap: 2px;
                text-align: left;
            }
            .bdcm-send-courier-title {
                font-weight: 700;
                color: #0f172a;
            }
            .bdcm-send-courier-subtitle {
                font-size: 11px;
                color: #64748b;
            }
            .bdcm-order-quick-link {
                border: 0;
                background: transparent;
                color: #206bc4;
                font-weight: 600;
                padding: 0;
            }
            .bdcm-order-quick-link:hover {
                color: #1b5ca8;
                text-decoration: underline;
            }
            .bdcm-order-timeline-link {
                width: 24px;
                height: 24px;
                border: 1px solid #dbe3ef;
                border-radius: 6px;
                background: #fff;
                color: #206bc4;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0;
                transition: .15s ease;
            }
            .bdcm-order-timeline-link:hover {
                background: #eff6ff;
                border-color: #206bc4;
            }
            .bdcm-order-modal-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }
            .bdcm-order-modal-field {
                border: 1px solid #e5eaf2;
                border-radius: 8px;
                padding: 12px;
                background: #f8fafc;
            }
            .bdcm-order-modal-field.full {
                grid-column: 1 / -1;
            }
            .bdcm-order-modal-label {
                color: #64748b;
                font-size: 12px;
                margin-bottom: 4px;
            }
            .bdcm-order-modal-value {
                color: #0f172a;
                font-weight: 700;
                word-break: break-word;
            }
            .bdcm-order-modal-actions {
                display: flex;
                justify-content: flex-end;
                gap: 8px;
                padding-top: 14px;
            }
            .bdcm-order-modal-products {
                display: grid;
                gap: 10px;
                margin-top: 14px;
            }
            .bdcm-order-product {
                display: grid;
                grid-template-columns: 52px minmax(0, 1fr) auto;
                gap: 10px;
                align-items: center;
                padding: 10px;
                border: 1px solid #e5eaf2;
                border-radius: 8px;
                background: #fff;
            }
            .bdcm-order-product img {
                width: 52px;
                height: 52px;
                border-radius: 8px;
                object-fit: cover;
                border: 1px solid #edf1f7;
            }
            .bdcm-order-product-name {
                font-weight: 700;
                color: #0f172a;
            }
            .bdcm-order-product-meta {
                color: #64748b;
                font-size: 12px;
                margin-top: 3px;
            }
            .bdcm-order-total-box {
                text-align: right;
                white-space: nowrap;
            }
            .bdcm-order-loading {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 28px;
                color: #64748b;
            }
            .bdcm-timeline-summary {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                margin-bottom: 14px;
            }
            .bdcm-timeline-list {
                position: relative;
                display: grid;
                gap: 0;
                padding-left: 18px;
            }
            .bdcm-timeline-list:before {
                content: "";
                position: absolute;
                left: 17px;
                top: 8px;
                bottom: 8px;
                width: 2px;
                background: #e5eaf2;
            }
            .bdcm-timeline-item {
                position: relative;
                display: grid;
                grid-template-columns: 34px minmax(0, 1fr);
                gap: 10px;
                padding: 0 0 14px;
            }
            .bdcm-timeline-icon {
                position: relative;
                z-index: 1;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #eff6ff;
                color: #206bc4;
                border: 2px solid #fff;
                box-shadow: 0 0 0 1px #dbe3ef;
            }
            .bdcm-timeline-card {
                border: 1px solid #e5eaf2;
                border-radius: 8px;
                background: #fff;
                padding: 11px 12px;
            }
            .bdcm-timeline-head {
                display: flex;
                align-items: start;
                justify-content: space-between;
                gap: 12px;
            }
            .bdcm-timeline-title {
                font-weight: 800;
                color: #0f172a;
                margin-bottom: 3px;
            }
            .bdcm-timeline-time {
                color: #64748b;
                font-size: 12px;
                white-space: nowrap;
            }
            .bdcm-timeline-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 8px;
            }
            .bdcm-timeline-chip {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                border-radius: 999px;
                background: #f1f5f9;
                color: #475569;
                padding: 4px 8px;
                font-size: 11px;
                font-weight: 700;
            }
            .bdcm-timeline-description {
                color: #475569;
                margin-top: 4px;
            }
            .bdcm-timeline-payload {
                border: 0;
                background: transparent;
                color: #206bc4;
                padding: 0;
                font-size: 12px;
                font-weight: 700;
            }
            .bdcm-timeline-empty {
                border: 1px dashed #cbd5e1;
                border-radius: 8px;
                padding: 22px;
                color: #64748b;
                text-align: center;
                background: #f8fafc;
            }
            #bdcmTimelinePayloadPre {
                max-height: 420px;
                overflow: auto;
                background: #0f172a;
                color: #e2e8f0;
                border-radius: 8px;
                padding: 14px;
                white-space: pre-wrap;
                word-break: break-word;
            }
            .bdcm-balance-wrap {
                position: relative;
            }
            .bdcm-balance-dropdown {
                position: absolute;
                top: calc(100% + 8px);
                right: 0;
                z-index: 1050;
                width: min(380px, calc(100vw - 32px));
                display: none;
                background: #fff;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                box-shadow: 0 18px 45px rgba(15, 23, 42, .16);
                overflow: hidden;
            }
            .bdcm-balance-dropdown.is-open {
                display: block;
            }
            .bdcm-balance-head {
                display: flex;
                justify-content: space-between;
                gap: 12px;
                align-items: center;
                padding: 13px 14px;
                border-bottom: 1px solid #edf1f7;
                font-weight: 700;
            }
            .bdcm-balance-row {
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(118px, auto);
                gap: 18px;
                align-items: center;
                padding: 12px 14px;
                border-bottom: 1px solid #edf1f7;
            }
            .bdcm-balance-row:last-child {
                border-bottom: 0;
            }
            .bdcm-balance-logo {
                width: 38px;
                height: 38px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: #fff;
                padding: 5px;
                font-weight: 700;
            }
            .bdcm-balance-logo img {
                max-width: 30px;
                max-height: 24px;
                object-fit: contain;
            }
            .bdcm-balance-name {
                font-weight: 700;
                color: #0f172a;
            }
            .bdcm-balance-value {
                font-weight: 800;
                color: #047857;
                white-space: nowrap;
            }
            .bdcm-balance-muted {
                color: #64748b;
                font-weight: 700;
                white-space: normal;
                text-align: right;
                line-height: 1.25;
                max-width: 180px;
            }
            .bdcm-balance-note {
                color: #1d4ed8;
                font-weight: 700;
                white-space: normal;
                text-align: right;
                line-height: 1.25;
                max-width: 190px;
            }
            .bdcm-courier-filter-strip {
                display: flex;
                flex: 1 1 420px;
                align-items: center;
                justify-content: center;
                gap: 8px;
                min-width: 280px;
            }
            .bdcm-courier-filter-button {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                min-height: 38px;
                padding: 8px 13px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                color: #1f2d3d;
                font-size: 13px;
                font-weight: 700;
                line-height: 1;
                text-decoration: none;
                box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
                transition: .15s ease;
            }
            .bdcm-courier-filter-button:hover {
                border-color: #206bc4;
                color: #206bc4;
                text-decoration: none;
            }
            .bdcm-courier-filter-button.is-active {
                border-color: #206bc4;
                background: #206bc4;
                color: #fff;
                box-shadow: 0 8px 18px rgba(32, 107, 196, .18);
            }
            .bdcm-courier-filter-button.is-warning {
                border-color: #f59f00;
                color: #b45309;
            }
            .bdcm-courier-filter-button.is-warning:hover,
            .bdcm-courier-filter-button.is-warning.is-active {
                border-color: #f59f00;
                background: #f59f00;
                color: #fff;
                box-shadow: 0 8px 18px rgba(245, 159, 0, .18);
            }
            .bdcm-courier-filter-logo {
                width: 20px;
                height: 20px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                border-radius: 6px;
                background: #eff6ff;
                color: #206bc4;
                font-size: 11px;
                font-weight: 800;
                overflow: hidden;
            }
            .bdcm-courier-filter-button.is-active .bdcm-courier-filter-logo {
                background: rgba(255, 255, 255, .18);
                color: #fff;
            }
            .bdcm-courier-filter-logo img {
                max-width: 18px;
                max-height: 14px;
                object-fit: contain;
            }
            @media(max-width: 1200px) {
                .bdcm-order-kpis { grid-template-columns: repeat(4, minmax(0, 1fr)); }
                .bdcm-date-filter { grid-template-columns: 1fr; }
                .bdcm-date-filter-fields { grid-template-columns: repeat(3, minmax(0, 1fr)); }
                .bdcm-courier-filter-strip { order: 3; flex-basis: 100%; justify-content: flex-start; overflow-x: auto; padding-top: 6px; }
            }
            @media(max-width: 700px) {
                .bdcm-order-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .bdcm-date-filter-fields { grid-template-columns: 1fr; }
                .bdcm-date-filter-actions { width: 100%; }
                .bdcm-date-filter-actions .btn { flex: 1; justify-content: center; }
                .bdcm-order-modal-grid { grid-template-columns: 1fr; }
                .bdcm-courier-filter-strip {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    width: 100%;
                    overflow-x: visible;
                }
                .bdcm-courier-filter-button {
                    justify-content: center;
                    min-width: 0;
                    width: 100%;
                }
            }
        </style>
        <div class="card-header">
            <div class="w-100 justify-content-between d-flex flex-wrap align-items-center gap-1">
                <div class="d-flex flex-wrap flex-md-nowrap align-items-center gap-1">
                    <button class="d-none" id="bulkSendToSteadfast" type="button"></button>
                    <button class="d-none" id="bulkCourierCheck" type="button"></button>

                    <div class="table-search-input">
                        <label>
                            <input type="search" class="form-control input-sm" placeholder="Search..." style="min-width: 120px">
                            <button type="button" title="Search" class="search-icon"><i class="fa fa-search"></i></button>
                            <button type="button" title="Clear" class="search-reset-icon" style="display: none;"><i class="fa fa-x"></i></button>
                        </label>
                    </div>
                </div>
                <div class="bdcm-courier-filter-strip" aria-label="Courier filters">
                    @php
                        $courierFilterBaseQuery = request()->except(['page', 'courier_filter', 'delivery_status_filter', 'delivery_status_group']);
                        $allCourierQuery = array_filter($courierFilterBaseQuery, static fn ($value) => $value !== null && $value !== '');
                    @endphp
                    <a href="{{ route('steadfast.index', $allCourierQuery) }}" class="bdcm-courier-filter-button {{ empty($selectedCourier) ? 'is-active' : '' }}">
                        All
                    </a>
                    @php
                        $notSentCourierQuery = array_filter(array_merge($courierFilterBaseQuery, ['courier_filter' => 'not_sent']), static fn ($value) => $value !== null && $value !== '');
                    @endphp
                    <a href="{{ route('steadfast.index', $notSentCourierQuery) }}" class="bdcm-courier-filter-button is-warning {{ $selectedCourier === 'not_sent' ? 'is-active' : '' }}">
                        Not Sent
                    </a>
                    @foreach ($courierDrivers as $driver)
                        @php
                            $courierQuery = array_filter(array_merge($courierFilterBaseQuery, ['courier_filter' => $driver['code']]), static fn ($value) => $value !== null && $value !== '');
                        @endphp
                        <a href="{{ route('steadfast.index', $courierQuery) }}" class="bdcm-courier-filter-button {{ $selectedCourier === $driver['code'] ? 'is-active' : '' }}">
                            {{ $driver['name'] }}
                        </a>
                    @endforeach
                </div>
                <div class="d-flex align-items-center gap-1" id="flaxbody">




                        <div class="bdcm-balance-wrap">
                        <div class="balance-button" id="balanceButton" role="button" aria-expanded="false">
                        <span class="balance-text">Balance</span>
                        </div>
                        <div class="bdcm-balance-dropdown" id="bdcmBalanceDropdown">
                            <div class="bdcm-balance-head">
                                <span>Courier Balance</span>
                                <button class="btn btn-sm btn-outline-primary" id="bdcmRefreshBalances" type="button">
                                    <i class="fa fa-refresh"></i>
                                </button>
                            </div>
                            @foreach ($courierDrivers as $driver)
                                @php
                                    $driverCode = $driver['code'];
                                    $pathaoReady = (bool) ($config?->pathao_enabled ?? false)
                                        && filled($config?->pathao_client_id)
                                        && filled($config?->pathao_client_secret)
                                        && filled($config?->pathao_username)
                                        && filled($config?->pathao_password)
                                        && filled($config?->pathao_store_id);
                                    $redxReady = (bool) ($config?->redx_enabled ?? false)
                                        && filled($config?->redx_api_token ?? env('REDX_API_TOKEN'));
                                    $carrybeeReady = (bool) ($config?->carrybee_enabled ?? false)
                                        && filled($config?->carrybee_client_id ?? env('CARRYBEE_CLIENT_ID'))
                                        && filled($config?->carrybee_client_secret ?? env('CARRYBEE_CLIENT_SECRET'))
                                        && filled($config?->carrybee_client_context ?? env('CARRYBEE_CLIENT_CONTEXT'));

                                    $balanceLabel = match ($driverCode) {
                                        'steadfast' => 'Refresh',
                                        'pathao' => $pathaoReady ? 'Connected — No balance API' : 'Not configured',
                                        'redx' => $redxReady ? 'Connected — No balance API' : 'Not configured',
                                        'carrybee' => $carrybeeReady ? 'Connected — No balance API' : 'Not configured',
                                        default => 'Not configured',
                                    };
                                    $balanceClass = $driverCode === 'steadfast'
                                        ? 'bdcm-balance-value'
                                        : ($balanceLabel === 'Not configured' ? 'bdcm-balance-muted' : 'bdcm-balance-note');
                                @endphp
                                <div class="bdcm-balance-row" data-balance-driver="{{ $driverCode }}">
                                    <span class="bdcm-balance-name">{{ $driver['name'] }}</span>
                                    <span class="{{ $balanceClass }}" data-balance-value="{{ $driverCode }}">
                                        {{ $balanceLabel }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        </div>




                    <button class="btn action-item btn-primary" id="openModalBtn" type="button" >
                        <span >
                            <i class="fa fa-eye"></i> Fraud Check
                    </button>

                    <button class="btn" id="reLoadButton">
                        <i class="fa fa-refresh"></i> <span> Reload</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="bdcm-order-toolbar">
            <div class="bdcm-order-kpis">
                @foreach ($orderManageCards as $card)
                    @php
                        $kpiQuery = request()->except(['page', 'delivery_status_filter', 'delivery_status_group']);

                        if (! empty($card['group'])) {
                            $kpiQuery['delivery_status_group'] = $card['group'];
                        }

                        $kpiQuery = array_filter($kpiQuery, static fn ($value) => $value !== null && $value !== '');
                        $isActiveKpi = empty($card['group'])
                            ? empty($selectedDeliveryStatusGroup) && empty($selectedDeliveryStatus)
                            : $selectedDeliveryStatusGroup === $card['group'];
                    @endphp
                    <a href="{{ route('steadfast.index', $kpiQuery) }}" class="bdcm-order-kpi bdcm-kpi-{{ $card['tone'] }} {{ $isActiveKpi ? 'is-active' : '' }}">
                        <span class="bdcm-order-kpi-icon"><i class="{{ $card['icon'] }}"></i></span>
                        <div>
                            <div class="bdcm-order-kpi-label">{{ $card['label'] }}</div>
                        </div>
                        <div class="bdcm-order-kpi-value">{{ number_format($card['value']) }}</div>
                        <div class="bdcm-order-kpi-trend"><strong>Live</strong> total</div>
                    </a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('steadfast.index') }}" class="bdcm-date-filter">
                <div class="bdcm-date-filter-fields">
                    <div class="bdcm-date-field">
                        <label for="bdcm_date_from"><i class="fa fa-calendar-day"></i> From Date</label>
                        <input type="date" id="bdcm_date_from" name="date_from" value="{{ $selectedDateFrom }}" class="form-control">
                    </div>
                    <div class="bdcm-date-field">
                        <label for="bdcm_date_to"><i class="fa fa-calendar-check"></i> To Date</label>
                        <input type="date" id="bdcm_date_to" name="date_to" value="{{ $selectedDateTo }}" class="form-control">
                    </div>
                    <div class="bdcm-date-field">
                        <label for="bdcm_status_filter"><i class="fa fa-list-check"></i> Status</label>
                        <select id="bdcm_status_filter" name="status_filter" class="form-select">
                            <option value="">All</option>
                            @foreach ($statusChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bdcm-date-field">
                        <label for="bdcm_courier_filter"><i class="fa fa-truck-fast"></i> Courier</label>
                        <select id="bdcm_courier_filter" name="courier_filter" class="form-select">
                            <option value="">All</option>
                            @foreach ($courierChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedCourier === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bdcm-date-field">
                        <label for="bdcm_delivery_status_filter"><i class="fa fa-route"></i> Delivery Status</label>
                        <select id="bdcm_delivery_status_filter" name="delivery_status_filter" class="form-select">
                            <option value="">All</option>
                            @foreach ($deliveryStatusChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedDeliveryStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="bdcm-date-filter-actions">
                    @if (request()->filled('perPage'))
                        <input type="hidden" name="perPage" value="{{ request('perPage') }}">
                    @endif
                    @if (request()->filled('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-filter"></i> Apply Date
                    </button>
                    <a href="{{ route('steadfast.index', array_filter([
                        'perPage' => request('perPage'),
                        'search' => request('search'),
                    ])) }}" class="btn btn-light">
                        <i class="fa fa-refresh"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <style>
            @media(max-width: 600px){
                #reLoadButton span {
                    display:none;
                    
                }
                #flaxbody{
                    display: flex;
                    justify-content: space-between;
                    width: 100%;
                }
                
                 #reLoadButton {
                   padding:12px 15px;
                   background: #28a745;
                 }
                
                #reLoadButton i {
                    padding: 0;
                    margin: 0;
                    color: #fff;
                }
            }
        
            .btn-send-to-steadfast {
                background-color: #d4edda;  /* Light green background */
                color: #155724;             /* Dark green text */
                border: 1px solid #c3e6cb;  /* Border to match the background */
                
                border-radius: 5px;
                cursor: pointer;
            }

            /* Styling for the Success button (second image) */
            .btn-success-to-steadfast {
                background-color: #28a745;  /* Darker green background */
                color: #fff;                /* White text */
                border: 1px solid #28a745;  /* Same color as background */
                
                border-radius: 5px;
                cursor: not-allowed;        /* Disable click (optional, for visual effect) */
            }
            .text-white{
                color: #fff !important;
            }
            .bdcm-selected-actions {
                position: fixed;
                left: 50%;
                bottom: 22px;
                z-index: 1050;
                display: none;
                align-items: center;
                gap: 8px;
                padding: 10px;
                background: #fff;
                border: 1px solid #dbe3ef;
                border-radius: 10px;
                box-shadow: 0 14px 36px rgba(15, 23, 42, .18);
                transform: translateX(-50%);
            }
            .bdcm-selected-actions.is-visible {
                display: flex;
            }
            .bdcm-selected-count {
                min-width: 110px;
                padding: 8px 12px;
                color: #0f172a;
                font-weight: 700;
                white-space: nowrap;
            }
            .bdcm-selected-actions .btn {
                display: inline-flex;
                align-items: center;
                gap: 7px;
                white-space: nowrap;
            }
            .table-wrapper,
            .table-wrapper > .card {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                margin-left: 0;
                margin-right: 0;
                overflow-x: visible;
            }
            .table-wrapper > .card {
                border-radius: 6px;
            }
            .bdcm-orders-table-shell {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                overflow: hidden;
                border-top: 1px solid #e6edf5;
                border-bottom: 1px solid #e6edf5;
            }
            .table-has-actions.table-has-filter {
                display: block;
                width: 100%;
                max-width: 100%;
                overflow-x: auto;
                overflow-y: visible;
                padding-bottom: 12px;
                -webkit-overflow-scrolling: touch;
                scrollbar-gutter: stable both-edges;
            }
            .table-has-actions .table {
                table-layout: fixed;
                width: 100%;
                min-width: 1166px;
                margin-bottom: 0;
            }
            .table-has-actions col.bdcm-col-check { width: 34px; }
            .table-has-actions col.bdcm-col-order { width: 170px; }
            .table-has-actions col.bdcm-col-customer { width: 130px; }
            .table-has-actions col.bdcm-col-phone { width: 112px; }
            .table-has-actions col.bdcm-col-date { width: 95px; }
            .table-has-actions col.bdcm-col-fraud { width: 56px; }
            .table-has-actions col.bdcm-col-courier { width: 80px; }
            .table-has-actions col.bdcm-col-send { width: 56px; }
            .table-has-actions col.bdcm-col-print { width: 60px; }
            .table-has-actions col.bdcm-col-tracking { width: 140px; }
            .table-has-actions col.bdcm-col-delivery { width: 130px; }
            .table-has-actions col.bdcm-col-total { width: 95px; }
            .table-has-actions .table th,
            .table-has-actions .table td {
                padding: 7px 5px;
                font-size: 12px;
                vertical-align: middle;
            }
            .table-has-actions .table th {
                white-space: nowrap;
                font-size: 11px;
                font-weight: 700;
            }
            .table-has-actions .table td {
                white-space: nowrap;
                overflow: visible;
            }
            .table-has-actions .table th:nth-child(1),
            .table-has-actions .table td:nth-child(1) {
                width: 36px;
                min-width: 36px;
                padding-left: 4px;
                padding-right: 4px;
                text-align: center;
            }
            .table-has-actions .table th:nth-child(1) .form-check-input,
            .table-has-actions .table td:nth-child(1) .form-check-input {
                display: block !important;
                margin: 0 auto !important;
            }
            .table-has-actions .table th:nth-child(2),
            .table-has-actions .table td:nth-child(2) {
                padding-left: 8px;
                overflow: hidden;
            }
            .table-has-actions .table th:nth-child(3),
            .table-has-actions .table td:nth-child(3) { overflow: hidden; }
            .table-has-actions .table th:nth-child(4),
            .table-has-actions .table td:nth-child(4) { overflow: hidden; text-overflow: ellipsis; }
            .table-has-actions .table th:nth-child(5),
            .table-has-actions .table td:nth-child(5) { overflow: hidden; text-overflow: ellipsis; }
            .table-has-actions .table th:nth-child(6),
            .table-has-actions .table td:nth-child(6) { text-align: center; }
            .table-has-actions .table th:nth-child(7),
            .table-has-actions .table td:nth-child(7) { text-align: center; }
            .table-has-actions .table th:nth-child(8),
            .table-has-actions .table td:nth-child(8) { text-align: center; }
            .table-has-actions .table th:nth-child(9),
            .table-has-actions .table td:nth-child(9) { text-align: center; overflow: visible; }
            .table-has-actions .table th:nth-child(10),
            .table-has-actions .table td:nth-child(10) { text-align: center; overflow: hidden; }
            .table-has-actions .table th:nth-child(11),
            .table-has-actions .table td:nth-child(11) {
                padding-right: 2px;
                text-align: right;
            }
            .table-has-actions .table th:nth-child(12),
            .table-has-actions .table td:nth-child(12) {
                padding-left: 2px;
                text-align: right;
            }
            .table-has-actions .badge {
                max-width: 100%;
                padding: 4px 7px;
                font-size: 11px;
                line-height: 1.1;
                overflow: hidden;
                text-overflow: ellipsis;
                vertical-align: middle;
            }
            .table-has-actions .bdcm-status-badge {
                display: inline-flex;
                align-items: center;
                width: auto;
                max-width: none;
                min-width: max-content;
                padding: 5px 10px;
                border-radius: 6px;
                font-size: 11px;
                gap: 4px;
                line-height: 1.2;
                overflow: visible;
                text-overflow: clip;
                white-space: nowrap;
            }
            .table-has-actions .btn {
                padding: 5px 7px;
                font-size: 12px;
                max-width: 100%;
            }
            .table-has-actions .btn-send-to-steadfast {
                max-width: 100%;
                padding: 4px 6px !important;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .table-has-actions td:nth-child(10) .btn-send-to-steadfast {
                display: block;
            }
            .bdcm-tracking-value {
                display: block;
                max-width: 100%;
                padding: 4px 6px;
                background-color: #d4edda;
                border: 1px solid #c3e6cb;
                border-radius: 5px;
                color: #155724;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                line-height: 1.2;
            }
            .table-has-actions td:nth-child(11) .status-icon {
                display: inline-flex;
                align-items: center;
                justify-content: flex-end;
                gap: 4px;
                width: 100%;
                max-width: none;
            }
            .table-has-actions td:nth-child(11) .bdcm-status-badge {
                padding-left: 10px;
                padding-right: 10px;
            }
            .bdcm-icon-btn {
                width: 32px;
                min-width: 32px;
                height: 30px;
                padding: 0 !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                line-height: 1;
                vertical-align: middle;
            }
            .bdcm-icon-btn i {
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1;
            }
            .table-has-actions .dropdown-toggle {
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .table-has-actions .bdcm-order-quick-link,
            .table-has-actions .bdcm-order-timeline-link,
            .table-has-actions td a,
            .table-has-actions td button {
                flex-shrink: 0;
            }
            .bdcm-fraud-check-btn {
                width: 32px;
                min-width: 32px;
                height: 30px;
                padding: 0 !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                border-radius: 6px !important;
            }
            .table-has-actions .dropdown-menu {
                z-index: 1070;
            }
            .bdcm-print-dropdown .dropdown-menu {
                min-width: 118px !important;
                padding: 6px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                box-shadow: 0 12px 28px rgba(15, 23, 42, .16);
            }
            .bdcm-print-dropdown .dropdown-item {
                min-width: 0 !important;
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 8px 10px;
                border-radius: 6px;
                color: #0f172a;
                font-size: 12px;
                line-height: 1.2;
            }
            .bdcm-print-dropdown .dropdown-item i {
                color: #16a34a;
                width: 14px;
                text-align: center;
            }
            .bdcm-print-dropdown .dropdown-item:hover {
                background: var(--bb-gray-100, #f6f8fb);
                color: inherit;
            }
            .bdcm-th-text-optional {
                display: inline;
            }
            @media(min-width: 1100px) and (max-width: 1450px) {
                .bdcm-th-text-optional {
                    display: none;
                }
                .table-has-actions .table th { text-align: center; }
                .table-has-actions .table { min-width: 1166px; }
            }
            @media(max-width: 900px) {
                .bdcm-selected-actions {
                    right: 12px;
                    left: 12px;
                    bottom: 12px;
                    flex-wrap: wrap;
                    justify-content: center;
                    transform: none;
                }
                .bdcm-selected-count {
                    width: 100%;
                    text-align: center;
                }
            }

            @media(max-width: 767px) {
                .bdcm-orders-page,
                .bdcm-orders-page > .card,
                .bdcm-orders-table-shell {
                    width: 100%;
                    max-width: 100%;
                    min-width: 0;
                    overflow-x: hidden;
                }
                .bdcm-orders-page .card-header > .w-100,
                .bdcm-orders-page .card-header > .w-100 > div {
                    width: 100%;
                    min-width: 0;
                }
                .bdcm-orders-page .table-search-input,
                .bdcm-orders-page .table-search-input label {
                    display: block;
                    width: 100%;
                    max-width: 100%;
                }
                .bdcm-orders-page .table-search-input input {
                    width: 100% !important;
                    min-width: 0 !important;
                }
                #flaxbody {
                    display: grid !important;
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                    gap: 8px;
                    width: 100%;
                }
                #flaxbody .btn,
                #flaxbody .balance-button {
                    width: 100%;
                    min-width: 0;
                    white-space: normal;
                }
                .bdcm-order-kpis {
                    grid-template-columns: 1fr !important;
                }
                .bdcm-date-filter-actions {
                    display: grid;
                    grid-template-columns: 1fr;
                    gap: 8px;
                }
                .table-has-actions.table-has-filter {
                    overflow-x: visible;
                    padding: 0 8px 12px;
                }
                .table-has-actions .table {
                    width: 100% !important;
                    min-width: 0 !important;
                    table-layout: auto;
                    border-collapse: separate !important;
                    border-spacing: 0 12px !important;
                }
                .table-has-actions colgroup,
                .table-has-actions thead {
                    display: none !important;
                }
                .table-has-actions tbody,
                .table-has-actions tr,
                .table-has-actions td {
                    display: block !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
                .table-has-actions tr {
                    padding: 12px;
                    border: 1px solid #dbe3ef;
                    border-radius: 10px;
                    background: #fff;
                    box-shadow: 0 8px 20px rgba(15, 23, 42, .05);
                }
                .table-has-actions .table td {
                    border: 0 !important;
                    padding: 7px 0 !important;
                    text-align: left !important;
                    white-space: normal !important;
                    overflow: visible !important;
                    text-overflow: clip !important;
                }
                .table-has-actions td::before {
                    content: attr(data-label);
                    display: block;
                    margin-bottom: 3px;
                    color: #64748b;
                    font-size: 11px;
                    font-weight: 800;
                    text-transform: uppercase;
                }
                .table-has-actions td:nth-child(1)::before { content: "Select"; }
                .table-has-actions td:nth-child(2)::before { content: "Order"; }
                .table-has-actions td:nth-child(3)::before { content: "Customer"; }
                .table-has-actions td:nth-child(4)::before { content: "Phone"; }
                .table-has-actions td:nth-child(5)::before { content: "Date"; }
                .table-has-actions td:nth-child(6)::before { content: "Fraud"; }
                .table-has-actions td:nth-child(7)::before { content: "Courier"; }
                .table-has-actions td:nth-child(8)::before { content: "Send"; }
                .table-has-actions td:nth-child(9)::before { content: "Print"; }
                .table-has-actions td:nth-child(10)::before { content: "Tracking"; }
                .table-has-actions td:nth-child(11)::before { content: "Delivery Status"; }
                .table-has-actions td:nth-child(12)::before { content: "COD / Total"; }
                .table-has-actions td > div,
                .table-has-actions td span,
                .table-has-actions td button,
                .table-has-actions td a {
                    max-width: 100%;
                    white-space: normal !important;
                    overflow-wrap: anywhere;
                }
                .table-has-actions .bdcm-status-badge,
                .table-has-actions .bdcm-courier-badge,
                .bdcm-tracking-value {
                    display: inline-flex;
                    max-width: 100%;
                    white-space: normal !important;
                    overflow-wrap: anywhere;
                    text-align: left;
                }
                .table-has-actions .bdcm-icon-btn,
                .table-has-actions .bdcm-fraud-check-btn {
                    width: 38px;
                    min-width: 38px;
                }
                .table-has-actions td:nth-child(11) .status-icon {
                    justify-content: flex-start;
                }
                .bdcm-selected-actions {
                    max-height: 45vh;
                    overflow-y: auto;
                }
                .bdcm-selected-actions .btn {
                    width: calc(50% - 4px);
                    justify-content: center;
                    white-space: normal;
                }
                .bdcm-orders-page .table-has-actions.table-has-filter {
                    overflow-x: auto !important;
                    overflow-y: visible !important;
                    padding: 0 0 12px !important;
                    -webkit-overflow-scrolling: touch;
                }
                .bdcm-orders-page .table-has-actions .table {
                    width: 100% !important;
                    min-width: 1166px !important;
                    table-layout: fixed !important;
                    border-collapse: collapse !important;
                    border-spacing: 0 !important;
                }
                .bdcm-orders-page .table-has-actions colgroup {
                    display: table-column-group !important;
                }
                .bdcm-orders-page .table-has-actions thead {
                    display: table-header-group !important;
                }
                .bdcm-orders-page .table-has-actions tbody {
                    display: table-row-group !important;
                }
                .bdcm-orders-page .table-has-actions tr {
                    display: table-row !important;
                    width: auto !important;
                    max-width: none !important;
                    padding: 0 !important;
                    border: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }
                .bdcm-orders-page .table-has-actions th,
                .bdcm-orders-page .table-has-actions td {
                    display: table-cell !important;
                    width: auto !important;
                    max-width: none !important;
                    padding: 7px 5px !important;
                    border-bottom: 1px solid #edf2f7 !important;
                    vertical-align: middle !important;
                    white-space: nowrap !important;
                }
                .bdcm-orders-page .table-has-actions td::before {
                    content: none !important;
                    display: none !important;
                }
                .bdcm-orders-page .table-has-actions td > div,
                .bdcm-orders-page .table-has-actions td span,
                .bdcm-orders-page .table-has-actions td button,
                .bdcm-orders-page .table-has-actions td a {
                    white-space: nowrap !important;
                }
                .bdcm-orders-page .table-has-actions .bdcm-icon-btn,
                .bdcm-orders-page .table-has-actions .bdcm-fraud-check-btn {
                    width: 38px;
                    min-width: 38px;
                    height: 36px;
                }
                .bdcm-orders-page .bdcm-print-dropdown .dropdown-menu {
                    max-width: 220px;
                    white-space: normal;
                }
            }


        </style>

        <div class="card-table bdcm-orders-table-shell">
            <div class="table-responsive table-has-actions table-has-filter">
                <table class="table card-table table-vcenter table-striped table-hover dataTable no-footer dtr-inline">
                    <colgroup>
                        <col class="bdcm-col-check">
                        <col class="bdcm-col-order">
                        <col class="bdcm-col-customer">
                        <col class="bdcm-col-phone">
                        <col class="bdcm-col-date">
                        <col class="bdcm-col-fraud">
                        <col class="bdcm-col-courier">
                        <col class="bdcm-col-send">
                        <col class="bdcm-col-print">
                        <col class="bdcm-col-tracking">
                        <col class="bdcm-col-delivery">
                        <col class="bdcm-col-total">
                    </colgroup>
                    <thead>
                        <tr>
                            <th><input class="form-check-input m-0 align-middle table-check-all" style="display:block" name="all_checkboxes" type="checkbox"></th>
                            <th style="min-width:200px;"><i class="fa fa-receipt text-muted me-1"></i><span class="bdcm-th-text-optional">Order</span></th>
                            <th><i class="fa fa-user text-muted me-1"></i><span class="bdcm-th-text-optional">Customer</span></th>
                            <th><i class="fa fa-phone text-muted me-1"></i><span class="bdcm-th-text-optional">Phone</span></th>
                            <th><i class="fa fa-calendar text-muted me-1"></i><span class="bdcm-th-text-optional">Date</span></th>
                            <th><i class="fa fa-shield-alt text-muted me-1"></i><span class="bdcm-th-text-optional">Fraud</span></th>
                            <th><i class="fa fa-truck text-muted me-1"></i><span class="bdcm-th-text-optional">Courier</span></th>
                            <th><i class="fa fa-paper-plane text-muted me-1"></i><span class="bdcm-th-text-optional">Send</span></th>
                            <th><i class="fa fa-print text-muted me-1"></i><span class="bdcm-th-text-optional">Print</span></th>
                            <th><i class="fa fa-barcode text-muted me-1"></i><span class="bdcm-th-text-optional">Tracking</span></th>
                            <th><i class="fa fa-route text-muted me-1"></i><span class="bdcm-th-text-optional">Delivery Status</span></th>
                            <th><i class="fa fa-money-bill text-muted me-1"></i><span class="bdcm-th-text-optional">Total</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data as $item)
                            <tr>

                                <td  class="w-1 text-start no-column-visibility dtr-control">
                                    <input class="form-check-input m-0 align-middle checkboxes" style="display:block" type="checkbox" name="id[]" data-phone="{{ optional($item->shippingAddress)->phone ? optional($item->shippingAddress)->phone : '' }}" data-order-code="{{ $item->code }}" data-is-sent="{{ $item->steadfast_is_sent ? 1 : 0 }}" data-consignment-id="{{ $item->steadfast_consignment_id ?: '' }}" value="{{ $item->id }}">
                                    <input type="hidden" id="amount_{{ $item->id }}" value="{{ isset($item->steadfast_amount) && !empty($item->steadfast_amount) ? number_format($item->steadfast_amount, 2) : number_format($item->amount, 2) }}">
                                </td>
                                @php
                                    $quickCustomerName = optional($item->shippingAddress)->name ?: optional($item->billingAddress)->name ?: optional($item->user)->name ?: 'Guest';
                                    $quickPhone = optional($item->shippingAddress)->phone ?: optional($item->billingAddress)->phone ?: optional($item->user)->phone ?: '-';
                                    $quickAddress = trim(collect([
                                        optional($item->shippingAddress)->address,
                                        optional($item->shippingAddress)->city,
                                        optional($item->shippingAddress)->state,
                                        optional($item->shippingAddress)->country,
                                    ])->filter()->implode(', ')) ?: '-';
                                    $quickCourierDriver = \Khairulkabir\Steadfast\Support\CourierDisplay::code($item->courier_driver ?: ($item->steadfast_is_sent ? 'steadfast' : null));
                                    $quickCourierName = $quickCourierDriver ? \Khairulkabir\Steadfast\Support\CourierDisplay::name($quickCourierDriver) : '-';
                                    $quickTrackingId = $item->tracking_code ?: $item->steadfast_consignment_id ?: '-';
                                @endphp
                                <td>
                                    <div class="d-flex align-items-center gap-2 flex-nowrap">
                                        <button
                                            type="button"
                                            class="bdcm-order-quick-link"
                                            title="{{ $item->code }}"
                                            style="flex:0 1 auto;min-width:0;max-width:60px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#bdcmOrderQuickViewModal"
                                            data-quick-url="{{ route('steadfast.orders.quick-view', $item->id) }}"
                                            data-order-code="{{ e($item->code) }}"
                                            data-order-url="{{ route('orders.edit', $item->id) }}"
                                            data-customer="{{ e($quickCustomerName) }}"
                                            data-phone="{{ e($quickPhone) }}"
                                            data-address="{{ e($quickAddress) }}"
                                            data-date="{{ e(\Carbon\Carbon::parse($item->created_at)->format('M d, Y H:i')) }}"
                                            data-status="{{ e($item->status) }}"
                                            data-total="{{ e(number_format($item->amount, 2)) }}"
                                            data-courier="{{ e($quickCourierName) }}"
                                            data-consignment="{{ e($quickTrackingId) }}"
                                            data-delivery="{{ e($item->steadfast_is_sent ? ($item->courier_status ?: $item->stdf_delivery_status ?: '-') : ($item->status ?: '-')) }}"
                                        >{{ $item->code }}</button>
                                        <a href="{{ route('orders.edit', $item->id) }}" title="Open full order page">
                                            <i class="fa fa-external-link-alt"></i>
                                        </a>
                                        <button
                                            type="button"
                                            class="bdcm-order-timeline-link"
                                            title="View courier timeline"
                                            data-bs-toggle="modal"
                                            data-bs-target="#bdcmTimelineModal"
                                            data-timeline-url="{{ route('steadfast.orders.timeline', $item->id) }}"
                                            data-order-code="{{ e($item->code) }}"
                                        >
                                            <i class="fa fa-history"></i>
                                        </button>
                                        @php
                                            // getRawOriginal(), not firstWhere() -- see the cancelHistory comment
                                            // above for why (broken legacy Enum cast on this column).
                                            $lastDiscountHistory = $item->histories->first(fn ($h) => $h->getRawOriginal('action') === 'discount_adjusted');
                                            $discountAdjustedBy = $lastDiscountHistory ? (optional($lastDiscountHistory->user)->name ?: 'System') : '';
                                            $discountAdjustedAt = $lastDiscountHistory ? $lastDiscountHistory->created_at->format('d M Y, h:i A') : '';
                                        @endphp
                                        <button
                                            type="button"
                                            class="bdcm-order-timeline-link bdcm-discount-btn"
                                            title="ডিসকাউন্ট সেট করুন"
                                            data-order-id="{{ $item->id }}"
                                            data-sub-total="{{ $item->sub_total }}"
                                            data-shipping="{{ $item->shipping_amount }}"
                                            data-discount="{{ $item->discount_amount }}"
                                            data-is-sent="{{ $item->steadfast_is_sent ? 1 : 0 }}"
                                            data-can-override="{{ ($canOverrideLockedEdit ?? false) ? 1 : 0 }}"
                                            data-adjust-url="{{ route('steadfast.orders.adjust-discount', $item->id) }}"
                                            data-adjusted-by="{{ e($discountAdjustedBy) }}"
                                            data-adjusted-at="{{ e($discountAdjustedAt) }}"
                                        >
                                            <i class="fa fa-tags"></i>
                                        </button>
                                        <button type="button"
                                                class="bdcm-order-action-btn"
                                                data-order-id="{{ $item->id }}"
                                                data-order-code="{{ e($item->code) }}"
                                                data-order-status="{{ e((string) $item->status) }}"
                                                data-payment-status="{{ e((string) optional($item->payment)->status) }}"
                                                data-customer="{{ e(optional($item->shippingAddress)->name ?: optional($item->billingAddress)->name ?: optional($item->user)->name ?: 'Guest') }}"
                                                data-phone="{{ e(optional($item->shippingAddress)->phone ?: optional($item->billingAddress)->phone ?: optional($item->user)->phone ?: '-') }}"
                                                data-is-sent="{{ $item->steadfast_is_sent ? '1' : '0' }}"
                                                data-confirm-url="{{ route('orders.confirm') }}"
                                                data-confirm-payment-url="{{ route('orders.confirm-payment', $item->id) }}"
                                                data-cancel-url="{{ route('orders.cancel', $item->id) }}"
                                                title="অর্ডার অ্যাকশন"
                                                style="width:24px;height:24px;border:1px solid #d1d5db;border-radius:6px;background:#f9fafb;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;padding:0;">
                                            <x-core::icon name="ti ti-settings-2" style="font-size:14px;" />
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <div title="{{ optional($item->shippingAddress)->name ?: optional($item->billingAddress)->name ?: optional($item->user)->name ?: 'Guest' }}" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ optional($item->shippingAddress)->name ?: optional($item->billingAddress)->name ?: optional($item->user)->name ?: 'Guest' }}
                                    </div>
                                </td>
                                <td>
                                    <div style="white-space: nowrap;">
                                        {{ optional($item->shippingAddress)->phone ?: optional($item->billingAddress)->phone ?: optional($item->user)->phone ?: '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div style="white-space: nowrap;">
                                    @php
                                        $createdAt = \Carbon\Carbon::parse($item->created_at);
                                        $now = \Carbon\Carbon::now();

                                        if ($createdAt->isToday()) {
                                            // Display as 'Today' with time (e.g., 'Today 12:00')
                                            $displayDate = 'Today ' . $createdAt->format('H:i');
                                        } elseif ($createdAt->isTomorrow()) {
                                            // Display as 'Tomorrow'
                                            $displayDate = 'Tomorrow';
                                        } else {
                                            // Display as full date (e.g., 'Aug 19, 2024')
                                            $displayDate = $createdAt->format('M d, Y');
                                        }
                                    @endphp

                                    {{ $displayDate }}
                                    </div>
                                    
                                </td>
                              <td>


                              @if (optional($item->shippingAddress)->phone)
                                    <span class="status-icon" style="white-space: nowrap;">
                                     <div class="btn btn-secondary btn-success-to-steadfast bdcm-fraud-check-btn"
                                            style="border: solid 1px lightcyan; cursor: pointer;"
                                            onclick="courierCheck('{{ optional($item->shippingAddress)->phone }}')">
                                            <i class="fa fa-eye p-0 m-0"></i>
                                        </div>
                                    </span>
                                @endif

                               
                                
                               
                              </td>

                                <td class="text-center">
                                    @php
                                        $courierDriver = \Khairulkabir\Steadfast\Support\CourierDisplay::code($item->courier_driver ?: ($item->steadfast_is_sent ? 'steadfast' : null));
                                        $courierMeta = [
                                            'steadfast' => ['short' => 'S'],
                                            'pathao' => ['short' => 'P'],
                                            'redx' => ['short' => 'R'],
                                            'carrybee' => ['short' => 'C'],
                                        ][$courierDriver] ?? null;
                                        if ($courierMeta) {
                                            $courierMeta['label'] = \Khairulkabir\Steadfast\Support\CourierDisplay::name($courierDriver);
                                        }
                                    @endphp
                                    @if ($courierMeta)
                                        <span class="bdcm-courier-badge bdcm-courier-{{ $courierDriver }}" title="{{ $courierMeta['label'] }}">
                                            <span class="bdcm-courier-name">{{ $courierMeta['label'] }}</span>
                                        </span>
                                    @else
                                        <span class="bdcm-courier-empty"></span>
                                    @endif
                                </td>

                                <td class="text-center" >
                                    @if (!$item->steadfast_is_sent)
                                    <button onclick="openCourierSendModal({{ $item->id }}, this)" class="btn btn-primary bdcm-icon-btn" title="Send courier" aria-label="Send courier"><i class="fa fa-paper-plane"></i></button>
                                    @else
                                        <div class="btn btn-success-to-steadfast bdcm-icon-btn" type="button" disabled title="Sent successfully" aria-label="Sent successfully"><i class="fa fa-check"></i></div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    
<style>
    .custom-warning {
        background-color: #fff3cd; /* Light yellow background for warning */
        color: #856404; /* Dark color for text */
        border: 1px solid #ffeeba; /* Border with a slightly darker yellow */
        border-radius: 5px; /* Rounded corners */
        padding: 8px 12px; /* Padding for better spacing inside the warning box */
        /* Removed margin to fit inside the container smoothly */
    }
    .padding-right-5{
        padding-right: 8px;
    }
    .dropdown-menu {
        min-width: auto !important;
    } 
    .dropdown-item {
          min-width: auto !important;
    }
    
    td .dropdown button{
        background: #FFF;
        color: #28a745;
        border-color: #28a745;
        
    }
    
    .bdcm-print-dropdown .dropdown-menu .dropdown-item:hover {
        background-color: var(--bb-gray-100, #f6f8fb);
    }
    
    td .btn-check:checked+.btn, .btn.active, .btn.show, .btn:first-child:active, :not(.btn-check)+.btn:active, td .dropdown button:hover
    {
        background-color: #28a745;
        border-color: #28a745;
        color: #fff;
    }
    
</style>

@if($item->steadfast_is_sent)
<div class="dropdown d-inline-block bdcm-print-dropdown">
    <button class="btn dropdown-toggle bdcm-icon-btn" type="button" data-bs-toggle="dropdown" data-bs-display="static" data-bs-boundary="viewport" title="Print" aria-label="Print">
        <i class="fa fa-print"></i>
    </button>
    <div class="dropdown-menu">
        @if($item->steadfast_is_sent)
            <!-- Print Invoice Option -->
            <a class="dropdown-item bdcm-coupon-print-link" target="_blank" href="{{ route('steadfast.print-invoice', $item->id) }}" data-order-id="{{ $item->id }}" data-print-context="invoice">
                <i class="fa fa-file-invoice"></i> Invoice
            </a>
        @else
			<div style="padding: 5px;">
              
            <!-- Custom Warning Message for Invoice -->
            <div class="dropdown-item custom-warning">
                Please send first to print invoice
            </div>
      </div>
        @endif

        @if($item->steadfast_is_sent)
            <!-- Print Label Option -->
            <a class="dropdown-item bdcm-coupon-print-link" target="_blank" href="{{ route('steadfast.print-invoice', ['id' => $item->id, 'type' => 'label']) }}" data-order-id="{{ $item->id }}" data-print-context="label">
                <i class="fa fa-tag"></i> Label
            </a>
        @else
      <div style="padding: 5px;">
            <!-- Custom Warning Message for Label -->
            <div class="dropdown-item custom-warning">
                Please send first to print label
            </div>
      </div>
        @endif
    </div>
</div>
@else 
<div class=" text-center btn-send-to-steadfast py-2 px-2"></div>
@endif



                                    
                                    
                                    
                               

                                   
                                </td>
                                <td class="text-center" ><span class="bdcm-tracking-value" title="{{ $quickTrackingId }}">{{ $quickTrackingId }}</span></td>
                                <td class="text-center bdcm-order-status-cell" data-order-id="{{ $item->id }}" data-is-sent="{{ $item->steadfast_is_sent ? '1' : '0' }}" style="white-space:normal;min-width:120px;" >
                                    @php
                                        $rawDeliveryStatus = (string) ($item->raw_courier_status ?: $item->stdf_delivery_status ?: '');
                                        $rawDeliveryKey = strtolower(str_replace([' ', '-'], '_', trim($rawDeliveryStatus)));
                                        $rawDeliveryKey = $rawDeliveryKey === '' ? '__empty__' : $rawDeliveryKey;
                                        $orderStatusKey = strtolower(str_replace([' ', '-'], '_', trim((string) $item->status)));
                                        $normalizedOrderStatus = $orderStatusKey === 'processing' ? 'confirmed' : $orderStatusKey;
                                        $normalizedDeliveryStatus = $item->steadfast_is_sent
                                            ? ((string) ($item->courier_status ?: '') ?: ($normalizedStatusByRaw[$rawDeliveryKey] ?? 'sent_to_courier'))
                                            : ($normalizedOrderStatus === 'confirmed' || $normalizedOrderStatus === 'pending' ? $normalizedOrderStatus : null);
                                        $deliveryMeta = $normalizedDeliveryStatus ? ($courierStatusMeta[$normalizedDeliveryStatus] ?? null) : null;
                                        $isCancelled = strtolower((string) $item->status) === 'canceled';
                                        // getRawOriginal(), not firstWhere()/->action -- ec_order_histories.action
                                        // casts through Botble's legacy Enum, which reads back as an object with
                                        // value=null for any action string not in its predefined constant list
                                        // (discount_adjusted isn't one). getRawOriginal() reads the true DB value,
                                        // bypassing that cast. histories now carries both cancel_order and
                                        // discount_adjusted rows (see Steadfast::orderList()), so this must filter
                                        // explicitly rather than assume ->first() is always the cancellation.
                                        $cancelHistory = $isCancelled
                                            ? $item->histories->first(fn ($h) => $h->getRawOriginal('action') === 'cancel_order')
                                            : null;
                                        $cancelledBy = $cancelHistory ? (optional(optional($cancelHistory)->user)->name ?? 'Admin') : null;
                                        $cancelReason = $isCancelled ? ($item->cancellation_reason_message ?? 'Cancelled') : null;
                                    @endphp
                                    @if ($isCancelled)
                                    <div class="text-center">
                                        <span class="badge bg-danger-lt text-danger bdcm-cancel-badge"
                                              style="cursor:pointer;"
                                              title="ক্লিক করুন বিস্তারিত দেখতে">
                                            <x-core::icon name="ti ti-x" style="font-size:11px;" />
                                            বাতিল
                                        </span>
                                        <div class="bdcm-cancel-detail mt-1" style="display:none; white-space:normal; max-width:140px;">
                                            @if ($cancelReason)
                                                <div style="font-size:11px; color:#dc2626;">{{ $cancelReason }}</div>
                                            @endif
                                            @if ($cancelledBy)
                                                <div style="font-size:10px; color:#6b7280;">by {{ $cancelledBy }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @else
                                    <span class="status-icon">
                                        @if (in_array($normalizedDeliveryStatus, ['failed'], true) || in_array($rawDeliveryKey, ['error', 'failed'], true))
                                            @if ($deliveryMeta)
                                                <span class="bdcm-status-badge bdcm-status-{{ $deliveryMeta['tone'] }}" title="Raw courier status: {{ $rawDeliveryStatus ?: 'empty' }}">
                                                    <i class="{{ $deliveryMeta['icon'] }}"></i> {{ $deliveryMeta['label'] }}
                                                </span>
                                            @endif
                                            <button onclick="showError({{ $item->id }}, this)" class="btn btn-light" style="    border-color: red;color: black;background-color: lightcoral;">
                                                <i class="fa fa-exclamation-circle"></i> Show Error
                                            </button>
                                        @elseif ($deliveryMeta)
                                            <span class="status-text bdcm-status-badge bdcm-status-{{ $deliveryMeta['tone'] }}" id="status-text-{{ $item->id }}" title="{{ $item->steadfast_is_sent ? 'Raw courier status: ' . ($rawDeliveryStatus ?: 'empty') : 'Botble order status' }}">
                                                <i class="{{ $deliveryMeta['icon'] }}"></i> {{ $deliveryMeta['label'] }}
                                            </span>
                                        @else
                                            <span class="status-text">-</span>

                                        @endif
                                    </span>
                                    @endif
                                </td>


                                <td class="text-end" style="white-space: nowrap;" >{{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="bdcm-selected-actions" id="bdcmSelectedActions" aria-live="polite">
                    <div class="bdcm-selected-count"><span id="bdcmSelectedCount">0</span> Selected</div>
                    <button class="btn btn-primary" type="button" id="bdcmBulkSendCourier">
                        <i class="fa fa-shipping-fast"></i> Send Courier
                    </button>
                    <button class="btn btn-info text-white" type="button" id="bdcmBulkFraudCheck">
                        <i class="fa fa-eye"></i> Fraud Check
                    </button>
                    <button class="btn btn-success" type="button" id="bdcmBulkPrintLabel">
                        <i class="fa fa-print"></i> Print Label
                    </button>
                    <button class="btn btn-success" type="button" id="bdcmBulkPrintInvoice">
                        <i class="fa fa-print"></i> Print Invoice
                    </button>
                </div>

                <div class="card-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                    <div class="dataTables_length">
                        <form id="perPageForm" method="GET" action="{{ route('steadfast.index') }}">
                            @if (request()->filled('status_filter'))
                                <input type="hidden" name="status_filter" value="{{ request('status_filter') }}">
                            @endif
                            @if (request()->filled('delivery_status_filter'))
                                <input type="hidden" name="delivery_status_filter" value="{{ request('delivery_status_filter') }}">
                            @endif
                            @if (request()->filled('courier_filter'))
                                <input type="hidden" name="courier_filter" value="{{ request('courier_filter') }}">
                            @endif
                            @if (request()->filled('date_from'))
                                <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                            @endif
                            @if (request()->filled('date_to'))
                                <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                            @endif
                            @if (request()->filled('search'))
                                <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            <label>
                                <select name="perPage"  class="form-select form-select-sm" onchange="document.getElementById('perPageForm').submit()">
                                    <option value="10" {{ request('perPage') == 10 ? 'selected' : '' }}>10</option>
                                    <option value="30" {{ request('perPage') == 30 ? 'selected' : '' }}>30</option>
                                    <option value="50" {{ request('perPage') == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ request('perPage') == 100 ? 'selected' : '' }}>100</option>
                                    <option value="500" {{ request('perPage') == 500 ? 'selected' : '' }}>500</option>
                                    <option value="-1" {{ request('perPage') == -1 ? 'selected' : '' }}>All</option>
                                </select>
                            </label>
                        </form>
                    </div>

                        <div class="m-0 text-muted">
                            <div class="dataTables_info" role="status" aria-live="polite">
                                <span class="dt-length-records">
                                    <i class="icon svg-icon-ti-ti-world"></i>
                                    Showing 1 to {{ $data->count() }} of {{ $data->total() }} records
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-center">
                        {{ $data->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bdcmTimelineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Courier Timeline <span id="bdcmTimelineOrderCode"></span></h5>
                    <div class="text-muted small">Normalized courier activity, sync, webhook, and SMS history</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="bdcmTimelineLoading" class="bdcm-order-loading">
                    <i class="fa fa-spinner fa-spin"></i>
                    Loading courier timeline...
                </div>
                <div id="bdcmTimelineContent" style="display: none;">
                    <div class="bdcm-timeline-summary">
                        <div class="bdcm-order-modal-field">
                            <div class="bdcm-order-modal-label">Customer</div>
                            <div class="bdcm-order-modal-value" id="bdcmTimelineCustomer"></div>
                        </div>
                        <div class="bdcm-order-modal-field">
                            <div class="bdcm-order-modal-label">Phone</div>
                            <div class="bdcm-order-modal-value" id="bdcmTimelinePhone"></div>
                        </div>
                        <div class="bdcm-order-modal-field">
                            <div class="bdcm-order-modal-label">Courier</div>
                            <div class="bdcm-order-modal-value" id="bdcmTimelineCourier"></div>
                        </div>
                        <div class="bdcm-order-modal-field">
                            <div class="bdcm-order-modal-label">Tracking ID</div>
                            <div class="bdcm-order-modal-value" id="bdcmTimelineTracking"></div>
                        </div>
                    </div>
                    <div id="bdcmTimelineList" class="bdcm-timeline-list"></div>
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-primary" id="bdcmTimelineFullOrderLink" href="#">
                    <x-core::icon name="ti ti-external-link" />
                    Open Full Order
                </a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bdcmTimelinePayloadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Timeline Payload</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <pre id="bdcmTimelinePayloadPre"></pre>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bdcmOrderQuickViewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Order Details <span id="bdcmQuickOrderCode"></span></h5>
                    <div class="text-muted small">Quick preview from courier order manage page</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="bdcmQuickLoading" class="bdcm-order-loading">
                    <i class="fa fa-spinner fa-spin"></i>
                    Loading full order details...
                </div>
                <div id="bdcmQuickContent" style="display: none;">
                <div class="bdcm-order-modal-grid">
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Customer</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickCustomer"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Phone</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickPhone"></div>
                    </div>
                    <div class="bdcm-order-modal-field full">
                        <div class="bdcm-order-modal-label">Shipping Address</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickAddress"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Date</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickDate"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Order Status</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickStatus"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Courier</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickCourier"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Delivery Status</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickDelivery"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Consignment ID</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickConsignment"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Total</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickTotal"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Payment</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickPayment"></div>
                    </div>
                    <div class="bdcm-order-modal-field">
                        <div class="bdcm-order-modal-label">Shipping</div>
                        <div class="bdcm-order-modal-value" id="bdcmQuickShipping"></div>
                    </div>
                </div>
                <div class="mt-3">
                    <h5 class="mb-2">Products</h5>
                    <div class="bdcm-order-modal-products" id="bdcmQuickProducts"></div>
                </div>
                <div class="bdcm-order-modal-actions">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a class="btn btn-primary" id="bdcmQuickFullOrderLink" href="#">
                        <x-core::icon name="ti ti-external-link" />
                        Open Full Order
                    </a>
                </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bdcmSendCourierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Courier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="bdcmSendCourierOrderId">
                <div class="d-grid gap-2">
                    @foreach ($courierDrivers as $driver)
                        <button
                            type="button"
                            class="bdcm-courier-option {{ $driver['enabled'] ? '' : 'is-disabled' }}"
                            data-courier="{{ $driver['code'] }}"
                            @disabled(! $driver['enabled'])
                        >
                            <span class="bdcm-send-courier-meta">
                                <span class="bdcm-send-courier-logo">
                                    @if (! empty($driver['logo']))
                                        <img src="{{ $driver['logo'] }}" alt="{{ $driver['name'] }}">
                                    @else
                                        <span class="bdcm-courier-badge bdcm-courier-{{ $driver['code'] }}">
                                            <span class="bdcm-courier-name">{{ $driver['name'] }}</span>
                                        </span>
                                    @endif
                                </span>
                                <span class="bdcm-send-courier-text">
                                    <span class="bdcm-send-courier-title">{{ $driver['name'] }}</span>
                                    <span class="bdcm-send-courier-subtitle">{{ $driver['enabled'] ? 'Ready to send' : 'Not configured' }}</span>
                                </span>
                            </span>
                            @if ($driver['enabled'])
                                <i class="fa fa-check text-success"></i>
                            @else
                                <span class="text-muted">Disabled</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bdcmDiscountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ডিসকাউন্ট সেট করুন</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="বন্ধ করুন"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="bdcmDiscountOrderId">

                {{-- Courier-lock override banner. Hidden unless the order is
                     already dispatched (steadfast_is_sent). Mirrors the native
                     order-edit discount panel (orders/discount-panel.blade.php):
                     a user WITHOUT steadfast.orders.override-locked-edit never
                     reaches this modal for a sent order at all (the trigger
                     shows only the block toast); a user WITH the permission
                     sees this banner + "Unlock editing" button, which arms an
                     override_lock=1 flag after an explicit confirm(). The real
                     gate stays server-side in OrderDiscountController::adjust().

                     Layout is kept structurally identical to that native panel:
                     warning message on its own full-width line, then the button
                     on its own full-width row directly below, in matching
                     warning-role styling so it reads as part of the alert. The
                     single `.w-100` wrapper forces one full-width flex child so
                     the admin theme's `.alert{display:flex}` can't squeeze the
                     two into cramped side-by-side columns; inside it everything
                     is normal block flow. Stays a plain block (no `d-flex`
                     class) so the `d-none` show/hide toggle in
                     partial/script.blade.php keeps working unchanged. --}}
                <div class="alert alert-warning py-2 px-3 mb-3 d-none" id="bdcmDiscountLockNotice" role="alert">
                    <div class="w-100">
                        <div>
                            <i class="fa fa-exclamation-triangle me-1"></i>
                            এই অর্ডারটি ইতিমধ্যে কুরিয়ারে পাঠানো হয়েছে। ডিসকাউন্ট পরিবর্তন করা যাবে না।
                        </div>
                        <div class="small text-muted mt-1">নিচের বাটনে ক্লিক করলে সম্পাদনা চালু হবে -- প্রতিটি পরিবর্তন অডিট লগে রেকর্ড হবে।</div>
                        <button type="button" class="btn btn-warning btn-sm w-100 mt-2" id="bdcmDiscountUnlockBtn">
                            <i class="fa fa-unlock me-1"></i>Unlock editing
                        </button>
                    </div>
                </div>

                <div class="small text-muted mb-2 d-none" id="bdcmDiscountLastAdjusted"></div>
                <div class="p-2 mb-3 rounded" style="background: rgba(0,0,0,0.04)">
                    <div class="d-flex justify-content-between small mb-1"><span>সাব-টোটাল</span><span id="bdcmDiscountSubTotal">৳ 0.00</span></div>
                    <div class="d-flex justify-content-between small mb-1"><span>শিপিং</span><span id="bdcmDiscountShipping">৳ 0.00</span></div>
                    <div class="d-flex justify-content-between small mb-1"><span>ডিসকাউন্ট</span><span id="bdcmDiscountCurrent" style="color: #dc3545">− ৳ 0.00</span></div>
                    <div class="border-top my-1"></div>
                    <div class="d-flex justify-content-between small fw-semibold"><span>মোট</span><span id="bdcmDiscountNewTotal">৳ 0.00</span></div>
                </div>
                <label class="form-label small mb-1" for="bdcmDiscountAmount">ডিসকাউন্ট (TK)</label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm mb-2" id="bdcmDiscountAmount" placeholder="0">
                <label class="form-label small mb-1" for="bdcmDesiredTotal">অথবা, মোট কত টাকা নিতে চান (TK)</label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm mb-3" id="bdcmDesiredTotal" placeholder="0">
                <label class="form-label small mb-1" for="bdcmShippingAmount">শিপিং চার্জ (TK)</label>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm mb-3" id="bdcmShippingAmount" placeholder="0">
                <div class="text-danger small mt-1 d-none" id="bdcmDiscountError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary w-100 btn-sm" id="bdcmDiscountSubmit">আপডেট করুন</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="steadfastFilterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('core/table::table.filters') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="GET" action="{{ route('steadfast.index') }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="status_filter" class="form-label">{{ trans('core/base::tables.status') }}</label>
                        <select id="status_filter" name="status_filter" class="form-select">
                            <option value="">{{ trans('core/table::table.select_field') }}</option>
                            @foreach ($statusChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-0">
                        <label for="courier_filter" class="form-label">Courier</label>
                        <select id="courier_filter" name="courier_filter" class="form-select">
                            <option value="">{{ trans('core/table::table.select_field') }}</option>
                            @foreach ($courierChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedCourier === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-3 mb-0">
                        <label for="delivery_status_filter" class="form-label">Delivery Status</label>
                        <select id="delivery_status_filter" name="delivery_status_filter" class="form-select">
                            <option value="">{{ trans('core/table::table.select_field') }}</option>
                            @foreach ($deliveryStatusChoices as $value => $label)
                                <option value="{{ $value }}" @selected($selectedDeliveryStatus === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if (request()->filled('perPage'))
                        <input type="hidden" name="perPage" value="{{ request('perPage') }}">
                    @endif
                    @if (request()->filled('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}">
                    @endif
                    @if (request()->filled('date_from'))
                        <input type="hidden" name="date_from" value="{{ request('date_from') }}">
                    @endif
                    @if (request()->filled('date_to'))
                        <input type="hidden" name="date_to" value="{{ request('date_to') }}">
                    @endif
                </div>
                <div class="modal-footer">
                    <a href="{{ route('steadfast.index', array_filter([
                        'perPage' => request('perPage'),
                        'date_from' => request('date_from'),
                        'date_to' => request('date_to'),
                    ])) }}" class="btn btn-light">
                        {{ trans('core/table::table.reset') }}
                    </a>
                    <button type="submit" class="btn btn-primary">{{ trans('core/table::table.apply') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="bdcmOrderActionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-semibold mb-0">
                        <x-core::icon name="ti ti-settings-2" class="me-2 text-primary" />
                        অর্ডার অ্যাকশন
                    </h5>
                    <div class="text-muted mt-1" style="font-size:12px;">
                        অর্ডার: <strong id="bdcm-action-order-code"></strong> &nbsp;|&nbsp;
                        <span id="bdcm-action-customer"></span> &nbsp;|&nbsp;
                        <span id="bdcm-action-phone"></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body pt-3">

                {{-- Status info --}}
                <div class="d-flex gap-2 mb-3">
                    <div class="flex-1">
                        <div style="font-size:11px;" class="text-muted">অর্ডার স্ট্যাটাস</div>
                        <span id="bdcm-action-order-status" class="badge"></span>
                    </div>
                    <div class="flex-1">
                        <div style="font-size:11px;" class="text-muted">পেমেন্ট স্ট্যাটাস</div>
                        <span id="bdcm-action-payment-status" class="badge"></span>
                    </div>
                </div>

                {{-- Action buttons --}}
                <div class="d-grid gap-2">
                    <button type="button" id="bdcm-btn-confirm-order"
                            class="btn btn-success d-flex align-items-center justify-content-center gap-2">
                        <x-core::icon name="ti ti-circle-check" />
                        অর্ডার কনফার্ম করুন
                    </button>
                    <button type="button" id="bdcm-btn-confirm-payment"
                            class="btn btn-primary d-flex align-items-center justify-content-center gap-2">
                        <x-core::icon name="ti ti-cash" />
                        পেমেন্ট কনফার্ম করুন
                    </button>
                    <button type="button" id="bdcm-btn-cancel-toggle"
                            class="btn btn-outline-danger d-flex align-items-center justify-content-center gap-2">
                        <x-core::icon name="ti ti-x" />
                        অর্ডার বাতিল করুন
                    </button>
                </div>

                {{-- Cancel form (hidden by default) --}}
                <div id="bdcm-cancel-form" class="mt-3 p-3 rounded border border-danger" style="display:none;background:#fff5f5;">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-danger" style="font-size:13px;">
                            <x-core::icon name="ti ti-alert-triangle" class="me-1" />
                            বাতিলের কারণ
                        </label>
                        @php
                            $steadfastCancelConfig = \Khairulkabir\Steadfast\Models\SteadfastsConfig::query()->first();
                            $customCancelReasons = collect(
                                array_filter(
                                    array_map('trim',
                                        explode("\n", (string) ($steadfastCancelConfig->custom_cancel_reasons ?? ''))
                                    )
                                )
                            )->values();
                        @endphp
                        <select id="bdcm-cancel-reason" class="form-select form-select-sm">
                            <option value="">-- কারণ বেছে নিন --</option>
                            {{-- Custom reasons (submitted as 'other' with description) --}}
                            @foreach($customCancelReasons as $customReason)
                                <option value="custom:{{ $loop->index }}" data-custom="{{ $customReason }}">{{ $customReason }}</option>
                            @endforeach
                            <option value="other">অন্যান্য (বিস্তারিত লিখুন)</option>
                        </select>
                    </div>
                    <div id="bdcm-cancel-desc-wrap" class="mb-3" style="display:none;">
                        <label class="form-label" style="font-size:13px;">বিস্তারিত লিখুন</label>
                        <textarea id="bdcm-cancel-desc" class="form-control form-control-sm"
                                  rows="2" placeholder="বাতিলের কারণ বিস্তারিত লিখুন..."></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="bdcm-btn-cancel-confirm"
                                class="btn btn-danger btn-sm flex-fill">
                            <x-core::icon name="ti ti-trash" class="me-1" />
                            নিশ্চিত করুন
                        </button>
                        <button type="button" id="bdcm-btn-cancel-abort"
                                class="btn btn-outline-secondary btn-sm">
                            বাদ দিন
                        </button>
                    </div>
                    <div class="mt-2 p-2 rounded" style="background:#fff3cd;border:1px solid #ffc107;font-size:12px;">
                        <x-core::icon name="ti ti-alert-triangle" class="text-warning me-1" />
                        <strong>প্রতারক বায়ার?</strong>
                        কারণে "Other" সিলেক্ট করে বিস্তারিতে লিখুন।
                        Fraud Check এ phone number দিয়ে চেক করুন।
                    </div>
                </div>

                {{-- Result message --}}
                <div id="bdcm-action-result" class="mt-3" style="display:none;"></div>

            </div>
        </div>
    </div>
</div>

{{ $dataTable->scripts() }}
@include('plugins/steadfast::coupons.partials.print-modal')
<!-- load the script -->
@include('plugins/steadfast::partial.script')


@endsection
