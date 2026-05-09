@extends('core/base::layouts.master')

@php
    $cardItems = [
        ['label' => 'Total Orders', 'value' => $cards['total_orders'], 'hint' => 'Finished orders', 'tone' => 'purple', 'icon' => 'ti ti-package'],
        ['label' => 'Sent to Courier', 'value' => $cards['sent_to_courier'], 'hint' => 'Dispatched parcels', 'tone' => 'blue', 'icon' => 'ti ti-send'],
        ['label' => 'Out for Delivery', 'value' => $cards['out_for_delivery'], 'hint' => 'Moving now', 'tone' => 'amber', 'icon' => 'ti ti-truck-delivery'],
        ['label' => 'Delivered', 'value' => $cards['delivered'], 'hint' => $deliveryRate . '% success rate', 'tone' => 'green', 'icon' => 'ti ti-check'],
        ['label' => 'Returned', 'value' => $cards['returned'], 'hint' => 'Return/cancelled', 'tone' => 'rose', 'icon' => 'ti ti-rotate'],
        ['label' => 'Failed', 'value' => $cards['failed'], 'hint' => 'Courier errors', 'tone' => 'red', 'icon' => 'ti ti-x'],
    ];

    $statusItems = [
        ['label' => 'Pending', 'value' => (int) ($statusCounts['pending'] ?? 0), 'tone' => 'amber'],
        ['label' => 'Processing', 'value' => (int) ($statusCounts['processing'] ?? 0), 'tone' => 'blue'],
        ['label' => 'Completed', 'value' => (int) ($statusCounts['completed'] ?? 0), 'tone' => 'green'],
        ['label' => 'Cancelled', 'value' => (int) (($statusCounts['canceled'] ?? 0) + ($statusCounts['cancelled'] ?? 0)), 'tone' => 'red'],
    ];

    $totalSms = max(1, array_sum([$cards['sms_sent'], $cards['sms_failed'], (int) ($smsCounts['pending'] ?? 0)]));

    $smsItems = [
        ['label' => 'Queued/Sent', 'value' => $cards['sms_sent'], 'tone' => 'blue'],
        ['label' => 'Failed', 'value' => $cards['sms_failed'], 'tone' => 'red'],
        ['label' => 'Pending', 'value' => (int) ($smsCounts['pending'] ?? 0), 'tone' => 'amber'],
    ];
@endphp

@section('content')
    <style>
        .bdcm-dash { display: grid; gap: 18px; color: #0f172a; }
        .bdcm-dash-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bdcm-title { margin: 0; font-size: 24px; font-weight: 800; letter-spacing: 0; }
        .bdcm-subtitle { margin-top: 5px; color: #64748b; }
        .bdcm-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .bdcm-btn-soft { border: 1px solid #dbe3ef; background: #fff; color: #0f172a; }
        .bdcm-kpi-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
        .bdcm-kpi { position: relative; min-height: 112px; padding: 16px; border: 1px solid #dbe3ef; border-radius: 8px; background: #fff; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); overflow: hidden; }
        .bdcm-kpi-top { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; }
        .bdcm-kpi-label { color: #64748b; font-size: 12px; font-weight: 700; }
        .bdcm-kpi-value { margin-top: 9px; font-size: 27px; font-weight: 850; color: #0f172a; line-height: 1; }
        .bdcm-kpi-hint { margin-top: 10px; color: #64748b; font-size: 12px; }
        .bdcm-icon { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 8px; font-size: 22px; }
        .tone-purple .bdcm-icon { background: #f3e8ff; color: #7e22ce; }
        .tone-blue .bdcm-icon { background: #dbeafe; color: #2563eb; }
        .tone-amber .bdcm-icon { background: #fef3c7; color: #d97706; }
        .tone-green .bdcm-icon { background: #dcfce7; color: #16a34a; }
        .tone-rose .bdcm-icon { background: #ffe4e6; color: #e11d48; }
        .tone-red .bdcm-icon { background: #fee2e2; color: #dc2626; }
        .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bdcm-card-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 15px 17px; border-bottom: 1px solid #edf2f7; }
        .bdcm-card-title { margin: 0; font-size: 16px; font-weight: 800; }
        .bdcm-card-body { padding: 16px; }
        .bdcm-balance-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
        .bdcm-balance { border: 1px solid #dbe3ef; border-radius: 8px; padding: 14px; background: #fbfdff; }
        .bdcm-balance.green { border-color: #bbf7d0; }
        .bdcm-balance.blue { border-color: #bfdbfe; }
        .bdcm-balance.red { border-color: #fecaca; }
        .bdcm-balance.teal { border-color: #99f6e4; }
        .bdcm-balance-total { background: linear-gradient(135deg, #eff6ff, #fff); }
        .bdcm-balance-name { display: flex; justify-content: space-between; gap: 8px; font-weight: 800; }
        .bdcm-balance-main { margin: 12px 0; font-size: 20px; font-weight: 850; }
        .bdcm-mini-row { display: flex; justify-content: space-between; gap: 8px; color: #64748b; font-size: 12px; padding-top: 6px; }
        .bdcm-mini-row strong { color: #0f172a; }
        .bdcm-main-grid { display: grid; grid-template-columns: 1.3fr .8fr; gap: 16px; }
        .bdcm-three-grid { display: grid; grid-template-columns: .9fr .9fr 1fr; gap: 16px; }
        .bdcm-table-wrap { overflow-x: auto; }
        .bdcm-table { width: 100%; border-collapse: collapse; min-width: 760px; }
        .bdcm-table th, .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: middle; }
        .bdcm-table th { background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; font-weight: 800; }
        .bdcm-pill { display: inline-flex; min-height: 24px; align-items: center; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; background: #e0f2fe; color: #0369a1; }
        .bdcm-pill.green { background: #dcfce7; color: #15803d; }
        .bdcm-pill.red { background: #fee2e2; color: #b91c1c; }
        .bdcm-pill.amber { background: #fef3c7; color: #92400e; }
        .bdcm-pill.blue { background: #dbeafe; color: #1d4ed8; }
        .bdcm-status-list { display: grid; gap: 10px; }
        .bdcm-status-row { display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; padding: 11px 12px; border: 1px solid #edf2f7; border-radius: 8px; background: #fbfdff; }
        .bdcm-progress { grid-column: 1 / -1; height: 7px; border-radius: 999px; background: #e5e7eb; overflow: hidden; }
        .bdcm-progress span { display: block; height: 100%; border-radius: inherit; background: #2563eb; }
        .bdcm-progress.green span { background: #16a34a; }
        .bdcm-progress.red span { background: #dc2626; }
        .bdcm-progress.amber span { background: #d97706; }
        .bdcm-attention { display: grid; gap: 10px; }
        .bdcm-attention a { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px; border: 1px solid #edf2f7; border-radius: 8px; color: #0f172a; text-decoration: none; background: #fbfdff; }
        .bdcm-attention a:hover { border-color: #2563eb; }
        .bdcm-muted { color: #64748b; }
        @media (max-width: 1400px) { .bdcm-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } .bdcm-balance-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bdcm-three-grid, .bdcm-main-grid { grid-template-columns: 1fr; } }
        @media (max-width: 720px) { .bdcm-dash-header { display: grid; } .bdcm-kpi-grid, .bdcm-balance-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="bdcm-dash">
        <div class="bdcm-dash-header">
            <div>
                <h1 class="bdcm-title">Dashboard</h1>
                <div class="bdcm-subtitle">Welcome back. Courier operations, SMS delivery, and risk attention in one view.</div>
            </div>
            <div class="bdcm-actions">
                <a class="btn bdcm-btn-soft" href="{{ route('steadfast.logs.sms') }}"><i class="ti ti-list-details"></i> SMS Logs</a>
                <a class="btn bdcm-btn-soft" href="{{ route('steadfast.logs.courier') }}"><i class="ti ti-history"></i> Courier Logs</a>
                <a class="btn btn-primary" href="{{ route('steadfast.index') }}"><i class="ti ti-truck-delivery"></i> Manage Orders</a>
            </div>
        </div>

        <div class="bdcm-kpi-grid">
            @foreach ($cardItems as $card)
                <div class="bdcm-kpi tone-{{ $card['tone'] }}">
                    <div class="bdcm-kpi-top">
                        <div>
                            <div class="bdcm-kpi-label">{{ $card['label'] }}</div>
                            <div class="bdcm-kpi-value">{{ number_format($card['value']) }}</div>
                            <div class="bdcm-kpi-hint">{{ $card['hint'] }}</div>
                        </div>
                        <span class="bdcm-icon"><i class="{{ $card['icon'] }}"></i></span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-header">
                <h2 class="bdcm-card-title">Courier Balance Overview</h2>
                <a href="{{ route('steadfast.steadfasts_configs') }}">Manage settings</a>
            </div>
            <div class="bdcm-card-body">
                <div class="bdcm-balance-grid">
                    @foreach ($courierBalances as $courier)
                        <div class="bdcm-balance {{ $courier['accent'] }}">
                            <div class="bdcm-balance-name">
                                <span>{{ $courier['name'] }}</span>
                                <span class="bdcm-pill {{ $courier['accent'] === 'green' ? 'green' : 'blue' }}">{{ $courier['status'] }}</span>
                            </div>
                            <div class="bdcm-balance-main">{{ $courier['balance'] ? format_price($courier['balance']) : 'Not synced' }}</div>
                            <div class="bdcm-mini-row"><span>On Hold</span><strong>{{ format_price($courier['on_hold']) }}</strong></div>
                            <div class="bdcm-mini-row"><span>Available</span><strong>{{ $courier['available'] ? format_price($courier['available']) : '-' }}</strong></div>
                            <div class="bdcm-mini-row"><span>Used MTD</span><strong>{{ format_price($courier['used_mtd']) }}</strong></div>
                        </div>
                    @endforeach
                    <div class="bdcm-balance bdcm-balance-total">
                        <div class="bdcm-balance-name"><span>All Couriers Total</span><span class="bdcm-pill blue">Overview</span></div>
                        <div class="bdcm-balance-main">{{ format_price(collect($courierBalances)->sum('used_mtd')) }}</div>
                        <div class="bdcm-mini-row"><span>On Hold</span><strong>{{ format_price(collect($courierBalances)->sum('on_hold')) }}</strong></div>
                        <div class="bdcm-mini-row"><span>SMS Queued/Sent</span><strong>{{ number_format($cards['sms_sent']) }}</strong></div>
                        <div class="bdcm-mini-row"><span>SMS Failed</span><strong>{{ number_format($cards['sms_failed']) }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-three-grid">
            <div class="bdcm-card">
                <div class="bdcm-card-header"><h2 class="bdcm-card-title">Order Status</h2><a href="{{ route('steadfast.index') }}">View</a></div>
                <div class="bdcm-card-body">
                    <div class="bdcm-status-list">
                        @foreach ($statusItems as $item)
                            @php($percent = $cards['total_orders'] ? min(100, round(($item['value'] / $cards['total_orders']) * 100)) : 0)
                            <div class="bdcm-status-row">
                                <span>{{ $item['label'] }}</span><strong>{{ number_format($item['value']) }}</strong>
                                <div class="bdcm-progress {{ $item['tone'] }}"><span style="width: {{ $percent }}%"></span></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-header"><h2 class="bdcm-card-title">SMS Summary</h2><a href="{{ route('steadfast.logs.sms') }}">Logs</a></div>
                <div class="bdcm-card-body">
                    <div class="bdcm-status-list">
                        @foreach ($smsItems as $item)
                            @php($percent = min(100, round(($item['value'] / $totalSms) * 100)))
                            <div class="bdcm-status-row">
                                <span>{{ $item['label'] }}</span><strong>{{ number_format($item['value']) }}</strong>
                                <div class="bdcm-progress {{ $item['tone'] }}"><span style="width: {{ $percent }}%"></span></div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-header"><h2 class="bdcm-card-title">Attention Required</h2><span class="bdcm-muted">Today</span></div>
                <div class="bdcm-card-body">
                    <div class="bdcm-attention">
                        @foreach ($attentionRequired as $item)
                            <a href="{{ $item['url'] }}">
                                <span>{{ $item['label'] }}</span>
                                <span class="bdcm-pill {{ $item['tone'] }}">{{ number_format($item['count']) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-main-grid">
            <div class="bdcm-card">
                <div class="bdcm-card-header">
                    <h2 class="bdcm-card-title">Recent Orders</h2>
                    <a href="{{ route('steadfast.index') }}">Manage</a>
                </div>
                <div class="bdcm-card-body bdcm-table-wrap">
                    <table class="bdcm-table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Status</th><th>Amount</th><th>Action</th></tr></thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td><a href="{{ route('orders.edit', $order->getKey()) }}">{{ $order->code }}</a><br><span class="bdcm-muted">{{ $order->created_at?->format('d M, h:i A') }}</span></td>
                                    <td>{{ \Khairulkabir\Steadfast\Support\OrderContact::name($order) ?: 'Guest' }}</td>
                                    <td>{{ \Khairulkabir\Steadfast\Support\OrderContact::phone($order) ?: '-' }}</td>
                                    <td><span class="bdcm-pill amber">{{ $order->status }}</span></td>
                                    <td>{{ format_price($order->amount) }}</td>
                                    <td><a href="{{ route('orders.edit', $order->getKey()) }}">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No finished orders found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-header">
                    <h2 class="bdcm-card-title">Recent Activities</h2>
                    <a href="{{ route('steadfast.logs.courier') }}">View all</a>
                </div>
                <div class="bdcm-card-body">
                    <div class="bdcm-status-list">
                        @forelse ($recentCourierOrders as $parcel)
                            <div class="bdcm-status-row">
                                <span>
                                    Order {{ $parcel->order?->code ?: '#' . $parcel->order_id }} {{ $parcel->stdf_delivery_status ?: 'pending' }}
                                    <br><span class="bdcm-muted">{{ $parcel->steadfast_consignment_id ?: $parcel->tracking_code ?: 'No tracking yet' }}</span>
                                </span>
                                <span class="bdcm-pill {{ in_array($parcel->stdf_delivery_status, ['error', 'failed', 'cancelled', 'returned'], true) ? 'red' : 'green' }}">{{ $parcel->stdf_delivery_status ?: 'pending' }}</span>
                            </div>
                        @empty
                            <div class="bdcm-muted">No courier activity yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-header">
                <h2 class="bdcm-card-title">Recent Courier SMS</h2>
                <a href="{{ route('steadfast.logs.sms') }}">View SMS logs</a>
            </div>
            <div class="bdcm-card-body bdcm-table-wrap">
                <table class="bdcm-table">
                    <thead><tr><th>Order</th><th>Phone</th><th>Status</th><th>Template</th><th>Result</th><th>Time</th></tr></thead>
                    <tbody>
                        @forelse ($recentSmsLogs as $log)
                            <tr>
                                <td>{{ $log->order?->code ?: '-' }}</td>
                                <td>{{ $log->phone ?: '-' }}</td>
                                <td>{{ $log->status_key ?: '-' }}</td>
                                <td>{{ $log->template?->title ?: '-' }}</td>
                                <td><span class="bdcm-pill {{ $log->status === 'failed' ? 'red' : 'green' }}">{{ $log->status }}</span></td>
                                <td>{{ $log->created_at?->format('d M, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No courier SMS logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
