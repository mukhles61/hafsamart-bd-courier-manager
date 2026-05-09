@extends('core/base::layouts.master')

@section('content')

<!-- load css files -->
@include('plugins/steadfast::partial.css')

<!-- load the model -->
@include('plugins/steadfast::partial.modal')

<div class="table-wrapper">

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
            .dropdown-menu .dropdown-item:hover{
                background-color: #d4edda;
            }
            .bdcm-order-toolbar {
                display: grid;
                gap: 12px;
                padding: 14px 16px 6px;
                background: #fff;
                border-bottom: 1px solid #edf2f7;
            }
            .bdcm-courier-buttons {
                display: grid;
                grid-template-columns: repeat(4, minmax(130px, 1fr));
                gap: 12px;
            }
            .bdcm-courier-btn {
                min-height: 42px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                color: #0f172a;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 9px;
                box-shadow: 0 6px 18px rgba(15, 23, 42, .03);
            }
            .bdcm-courier-btn:hover {
                border-color: #2563eb;
                color: #1d4ed8;
            }
            .bdcm-courier-logo {
                width: 24px;
                height: 24px;
                border-radius: 999px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #fff;
                font-size: 12px;
                font-weight: 800;
            }
            .bdcm-courier-logo.steadfast { background: #ef4444; }
            .bdcm-courier-logo.pathao { background: #111827; }
            .bdcm-courier-logo.redx { background: #dc2626; border-radius: 6px; }
            .bdcm-courier-logo.ecourier { background: #f59e0b; }
            .bdcm-order-kpis {
                display: grid;
                grid-template-columns: repeat(7, minmax(120px, 1fr));
                gap: 10px;
            }
            .bdcm-order-kpi {
                min-height: 74px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                padding: 12px;
                display: grid;
                grid-template-columns: auto 1fr;
                column-gap: 10px;
                align-items: start;
                box-shadow: 0 6px 18px rgba(15, 23, 42, .03);
            }
            .bdcm-order-kpi-icon {
                width: 34px;
                height: 34px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
            }
            .bdcm-order-kpi-label {
                color: #64748b;
                font-size: 12px;
                line-height: 1.1;
            }
            .bdcm-order-kpi-value {
                margin-top: 4px;
                color: #0f172a;
                font-size: 22px;
                line-height: 1;
                font-weight: 800;
            }
            .bdcm-order-kpi-trend {
                grid-column: 2;
                margin-top: 6px;
                font-size: 11px;
                color: #64748b;
            }
            .bdcm-order-kpi-trend strong { color: #16a34a; }
            .bdcm-kpi-amber .bdcm-order-kpi-icon { color: #d97706; background: #fef3c7; }
            .bdcm-kpi-blue .bdcm-order-kpi-icon { color: #2563eb; background: #dbeafe; }
            .bdcm-kpi-orange .bdcm-order-kpi-icon { color: #ea580c; background: #ffedd5; }
            .bdcm-kpi-green .bdcm-order-kpi-icon { color: #16a34a; background: #dcfce7; }
            .bdcm-kpi-red .bdcm-order-kpi-icon { color: #dc2626; background: #fee2e2; }
            @media(max-width: 1200px) {
                .bdcm-order-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            }
            @media(max-width: 700px) {
                .bdcm-courier-buttons,
                .bdcm-order-kpis { grid-template-columns: 1fr; }
            }
            .bdcm-filter-row {
                display: grid;
                grid-template-columns: minmax(220px, 1.3fr) repeat(6, minmax(120px, .8fr)) auto auto;
                gap: 10px;
                align-items: end;
                padding: 8px 16px 16px;
                background: #fff;
                border-bottom: 1px solid #edf2f7;
            }
            .bdcm-filter-field {
                display: grid;
                gap: 5px;
            }
            .bdcm-filter-field label {
                margin: 0;
                color: #64748b;
                font-size: 12px;
                font-weight: 700;
            }
            .bdcm-filter-control {
                min-height: 40px;
                border: 1px solid #dbe3ef;
                border-radius: 8px;
                background: #fff;
                color: #0f172a;
                padding: 8px 11px;
                width: 100%;
            }
            .bdcm-filter-date {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 6px;
            }
            .bdcm-filter-action {
                min-height: 40px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                gap: 7px;
                white-space: nowrap;
            }
            @media(max-width: 1500px) {
                .bdcm-filter-row { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            }
            @media(max-width: 800px) {
                .bdcm-filter-row { grid-template-columns: 1fr; }
                .bdcm-filter-date { grid-template-columns: 1fr; }
            }
        </style>
        <div class="card-header">
            <div class="w-100 justify-content-between d-flex flex-wrap align-items-center gap-1">
                <div class="d-flex flex-wrap flex-md-nowrap align-items-center gap-1">
                    <div class="dropdown d-inline-block">
                        <button class="btn dropdown-toggle" id="bulk_action" type="button" data-bs-toggle="dropdown">
                            Bulk Actions
                        </button>
                        <div class="dropdown-menu">
                            <button class="dropdown-item" id="bulkSendToSteadfast" type="button">
                            <i class="pe-2 fas fa-shipping-fast"></i>  Send to Steadfast
                            </button>
                            <button class="dropdown-item" id="bulkCourierCheck" type="button">
                             <i class="pe-2 fa fa-eye"></i>  Fraud Check
                            </button>


                            <div class="dropdown-submenu">
                                <button class="dropdown-item justify-content-between">
                                    <div class="d-flex align-items-center" >
                                        <i class="pe-2 pt-0 pb-0 mt-0 mb-0 fa fa-print"></i>
                                        Bulk print
                                    </div>
                                    <i class="fa-solid fa-chevron-right pe-2"></i>
        
                                </button>
                                <div class="dropdown-menu">
                                    <button class="dropdown-item" id="bulkprint" onclick="bulkprint(this)" type="button">
                                        <i class="pe-2 fa fa-print"></i>Invoice
                                    </button>
                                    <button class="dropdown-item" id="bulkprint" onclick="bulkprint(this)" data-type="label" type="button">
                                        <i class="pe-2 fa fa-print"></i> Label
                                    </button>
                                        
                                </div>
                            </div>


                            
                            
                        </div>
                    </div>

                    <button class="btn" id="steadfast_filter_button" type="button" data-bs-toggle="modal" data-bs-target="#steadfastFilterModal">
                        <i class="fa fa-filter"></i> Filters
                    </button>

                    <div class="table-search-input">
                        <label>
                            <input type="search" class="form-control input-sm" placeholder="Search..." style="min-width: 120px">
                            <button type="button" title="Search" class="search-icon"><i class="fa fa-search"></i></button>
                            <button type="button" title="Clear" class="search-reset-icon" style="display: none;"><i class="fa fa-x"></i></button>
                        </label>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-1" id="flaxbody">




                        <div class="balance-button" id="balanceButton">
                        <span class="balance-icon">৳</span>
                        <span class="balance-text">Check Balance</span>
                        <div class="balance-amount" ><span class="symbole" > ৳ </span><div id="balanceAmount">0</div> </div>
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

        <form class="bdcm-filter-row" method="GET" action="{{ route('steadfast.index') }}">
            <input type="hidden" name="perPage" value="{{ request('perPage', 10) }}">

            <div class="bdcm-filter-field">
                <label>Date Range</label>
                <div class="bdcm-filter-date">
                    <input class="bdcm-filter-control" type="date" name="date_from" value="{{ $selectedDateFrom }}">
                    <input class="bdcm-filter-control" type="date" name="date_to" value="{{ $selectedDateTo }}">
                </div>
            </div>

            <div class="bdcm-filter-field">
                <label>Order Status</label>
                <select class="bdcm-filter-control" name="status_filter">
                    <option value="">All</option>
                    @foreach ($statusChoices as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bdcm-filter-field">
                <label>Courier</label>
                <select class="bdcm-filter-control" name="courier_filter">
                    <option value="">All</option>
                    <option value="steadfast" @selected(request('courier_filter') === 'steadfast')>SteadFast</option>
                    <option value="pathao" disabled>Pathao</option>
                    <option value="redx" disabled>RedX</option>
                    <option value="ecourier" disabled>eCourier</option>
                </select>
            </div>

            <div class="bdcm-filter-field">
                <label>Courier Status</label>
                <select class="bdcm-filter-control" name="delivery_status_filter">
                    <option value="">All</option>
                    @foreach ($deliveryStatusChoices as $value => $label)
                        <option value="{{ $value }}" @selected($selectedDeliveryStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bdcm-filter-field">
                <label>Fraud Risk</label>
                <select class="bdcm-filter-control" name="fraud_risk">
                    <option value="">All</option>
                    <option value="low" disabled>Low Risk</option>
                    <option value="medium" disabled>Medium Risk</option>
                    <option value="high" disabled>High Risk</option>
                </select>
            </div>

            <div class="bdcm-filter-field">
                <label>SMS Status</label>
                <select class="bdcm-filter-control" name="sms_status">
                    <option value="">All</option>
                    <option value="sent" disabled>Sent</option>
                    <option value="queued" disabled>Queued</option>
                    <option value="failed" disabled>Failed</option>
                    <option value="not_sent" disabled>Not Sent</option>
                </select>
            </div>

            <div class="bdcm-filter-field">
                <label>District</label>
                <select class="bdcm-filter-control" name="district">
                    <option value="">All</option>
                </select>
            </div>

            <button class="btn btn-primary bdcm-filter-action" type="submit">
                <i class="fa fa-filter"></i> Filter
            </button>
            <a class="btn btn-light bdcm-filter-action" href="{{ route('steadfast.index') }}">
                <i class="fa fa-refresh"></i> Reset
            </a>
        </form>

        <div class="bdcm-order-toolbar">
            <div class="bdcm-courier-buttons">
                @foreach ($courierQuickButtons as $courier)
                    <button class="bdcm-courier-btn" type="button" data-courier="{{ strtolower($courier['name']) }}">
                        <span class="bdcm-courier-logo {{ $courier['class'] }}">{{ $courier['icon'] }}</span>
                        <span>{{ $courier['name'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="bdcm-order-kpis">
                @foreach ($orderManageCards as $card)
                    <div class="bdcm-order-kpi bdcm-kpi-{{ $card['tone'] }}">
                        <span class="bdcm-order-kpi-icon"><i class="{{ $card['icon'] }}"></i></span>
                        <div>
                            <div class="bdcm-order-kpi-label">{{ $card['label'] }}</div>
                            <div class="bdcm-order-kpi-value">{{ number_format($card['value']) }}</div>
                        </div>
                        <div class="bdcm-order-kpi-trend"><strong>Live</strong> total</div>
                    </div>
                @endforeach
            </div>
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


        </style>

        <div class="card-table">
            <div class="table-responsive table-has-actions table-has-filter">
                <table class="table card-table table-vcenter table-striped table-hover dataTable no-footer dtr-inline">
                    <thead>
                        <tr>
                            <th><input class="form-check-input m-0 align-middle table-check-all" style="display:block" name="all_checkboxes" type="checkbox"></th>
                            <th>Orders</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Fraud Check</th>
                            <th>Amount</th>
                            <th>Send to Stead Fast</th>
                            <th>Print</th>
                            <th>Consignment ID</th>
                            <th>Delivery Status</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data as $item)
                            <tr>

                                <td  class="w-1 text-start no-column-visibility dtr-control">
                                    <input class="form-check-input m-0 align-middle checkboxes" style="display:block" type="checkbox" name="id[]" data-phone="{{ optional($item->shippingAddress)->phone ? optional($item->shippingAddress)->phone : '' }}" data-order-code="{{ $item->code }}" data-is-sent="{{ $item->steadfast_is_sent ? 1 : 0 }}" data-consignment-id="{{ $item->steadfast_consignment_id ?: '' }}" value="{{ $item->id }}">
                                </td>
                                <td> <a class="d-flex" href="{{route('orders.edit', $item->id)}}" > {{ $item->code }}<i style="padding-left: 10px;" class="pl-2 fa fa-external-link-alt"></i></a> </td>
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
                                <td  class="text-center column-key-4">
                                    @php
                                        $badgeClass = '';
                                        switch ($item->status) {
                                            case 'canceled':
                                                $badgeClass = 'badge bg-danger text-white';
                                                break;
                                            case 'pending':
                                                $badgeClass = 'badge bg-warning text-warning-fg text-white';
                                                break;
                                            case 'completed':
                                                $badgeClass = 'badge bg-success text-success-fg text-white';
                                                break;
                                            case 'processing':
                                                $badgeClass = 'badge bg-info text-success-fg text-white';
                                                break;                                                
                                            default:
                                                $badgeClass = 'bg-light text-dark'; // Default case if no status matches
                                                break;
                                        }
                                    @endphp

                                    <span class="badge {{ $badgeClass }}">
                                        {{ $item->status }}
                                    </span>
                                </td>

                              <td>


                              @if (optional($item->shippingAddress)->phone)
                                    <span class="status-icon" style="white-space: nowrap;">
                                     <div class="btn btn-secondary btn-success-to-steadfast" 
                                            style="border-radius: 10px;  border: solid 2px lightcyan; padding:8px 10px; display: inline-block; cursor: pointer;" 
                                            onclick="courierCheck('{{ optional($item->shippingAddress)->phone }}')">
                                            <i class="fa fa-eye p-0 m-0"></i>
                                        </div>
                                        <span class="status-text" id="status-text-50 " style="display: inline-block;">
                                            {{ optional($item->shippingAddress)->phone }}
                                        </span>
                                        
                                    </span>
                                @endif

                               
                                
                               
                              </td>

                                <td class="text-center"  style="min-width: min-content;width: 100%;"> 
                                    <input type="text" style="min-width: 100px;width: inherit;text-align: -webkit-center;" id="amount_{{ $item->id }}" class="form-control" style="wight" value="{{ isset($item->steadfast_amount) && !empty($item->steadfast_amount) ? number_format($item->steadfast_amount, 2) : number_format($item->amount, 2) }}">
                                </td>
                                <td class="text-center" >
                                    @if (!$item->steadfast_is_sent)
                                    <button onclick="sendAmount({{ $item->id }}, this)" class="btn btn-primary"> Send</button>
                                    @else
                                        <div class="btn btn-success-to-steadfast" type="button" disabled>Success</div>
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
    
    td .dropdown-menu .dropdown-item:hover {
        background-color: #d4edda;
     
    }
    
    td .btn-check:checked+.btn, .btn.active, .btn.show, .btn:first-child:active, :not(.btn-check)+.btn:active, td .dropdown button:hover
    {
        background-color: #28a745;
        border-color: #28a745;
        color: #fff;
    }
    
</style>

@if($item->steadfast_is_sent)
<div class="dropdown d-inline-block">
    <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown">
        <i class="fa fa-print"></i> Print
    </button>
    <div class="dropdown-menu">
        @if($item->steadfast_is_sent)
            <!-- Print Invoice Option -->
            <a class="dropdown-item" target="_blank" href="{{ route('steadfast.print-invoice', $item->id) }}">
                <i class="fa fa-print padding-right-5"></i> Invoice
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
            <a class="dropdown-item" target="_blank" href="{{ route('steadfast.print-invoice', ['id' => $item->id, 'type' => 'label']) }}">
                <i class="fa fa-print padding-right-5"></i> Label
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
                                <td class="text-center" ><div class=" text-center btn-send-to-steadfast py-2 px-2" >{{ $item->steadfast_consignment_id ?: '' }}</div></td>
                                <td class="text-center" style="white-space: nowrap;" >
                                    <span class="status-icon">
                                        @if ($item->stdf_delivery_status == 'error')
                                            <button onclick="showError({{ $item->id }}, this)" class="btn btn-light" style="    border-color: red;color: black;background-color: lightcoral;">
                                                <i class="fa fa-exclamation-circle"></i> Show Error
                                            </button>
                                        @elseif ($item->steadfast_is_sent )
                                        <div class="btn" 
                                            style="border-radius: 10px; background: lightblue; border: solid 2px lightcyan;" 
                                            onclick="updateDeliveryStatus('{{ $item->id }}', this)">
                                            <i class="fa fa-refresh icon-loading p-0 m-0" style="cursor: pointer;"></i>
                                        </div>
                                        <span class="status-text" id="status-text-{{ $item->id }}">
                                            {{ $item->stdf_delivery_status ?: 'Unknown' }}
                                        </span>
                                        @else
                                            <span class="status-text">-</span>

                                        @endif
                                    </span>
                                </td>


                                <td class="text-center" style="white-space: nowrap;" >{{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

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
                </div>
                <div class="modal-footer">
                    <a href="{{ route('steadfast.index', array_filter(['perPage' => request('perPage')])) }}" class="btn btn-light">
                        {{ trans('core/table::table.reset') }}
                    </a>
                    <button type="submit" class="btn btn-primary">{{ trans('core/table::table.apply') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>


{{ $dataTable->scripts() }}
<!-- load the script -->
@include('plugins/steadfast::partial.script')


@endsection
