@extends('core/base::layouts.master')

@php
    $statusLabels = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'completed' => 'Completed',
        'canceled' => 'Cancelled',
        'cancelled' => 'Cancelled',
    ];
@endphp

@section('content')
    <style>
        .bdcm-page { display: grid; gap: 18px; }
        .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bdcm-subtitle { margin-top: 6px; color: #64748b; }
        .bdcm-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bdcm-card-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #edf2f7; }
        .bdcm-card-title { margin: 0; font-size: 16px; font-weight: 700; color: #0f172a; }
        .bdcm-card-body { padding: 18px; }
        .bdcm-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .bdcm-kpi { padding: 16px; border: 1px solid #dbe3ef; border-radius: 8px; background: #f8fafc; }
        .bdcm-kpi-label { color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        .bdcm-kpi-value { margin-top: 8px; color: #0f172a; font-size: 28px; font-weight: 800; }
        .bdcm-status-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
        .bdcm-status { display: flex; justify-content: space-between; align-items: center; min-height: 46px; padding: 10px 12px; border: 1px solid #dbe3ef; border-radius: 8px; background: #fff; }
        .bdcm-status span { color: #475569; }
        .bdcm-status strong { color: #0f172a; }
        .bdcm-grid { display: grid; grid-template-columns: 1.4fr .9fr; gap: 16px; }
        .bdcm-table { width: 100%; border-collapse: collapse; }
        .bdcm-table th, .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .bdcm-table th { color: #475569; font-size: 12px; text-transform: uppercase; background: #f8fafc; }
        .bdcm-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
        .bdcm-pill-green { background: #dcfce7; color: #15803d; }
        .bdcm-pill-red { background: #fee2e2; color: #b91c1c; }
        .bdcm-pill-yellow { background: #fef3c7; color: #92400e; }
        @media (max-width: 1200px) { .bdcm-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bdcm-status-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } .bdcm-grid { grid-template-columns: 1fr; } }
        @media (max-width: 680px) { .bdcm-header { display: grid; } .bdcm-kpis, .bdcm-status-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">BD Courier Manager</h1>
                <div class="bdcm-subtitle">Order movement, courier dispatch, fraud review, and SMS health in one place.</div>
            </div>
            <div class="bdcm-actions">
                <a class="btn btn-primary" href="{{ route('steadfast.index') }}">Orders Manage</a>
                <a class="btn btn-info" href="{{ route('steadfast.sms.index') }}">SMS Automation</a>
                <a class="btn btn-secondary" href="{{ route('steadfast.logs.courier') }}">Courier Logs</a>
            </div>
        </div>

        <div class="bdcm-kpis">
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Today Orders</div><div class="bdcm-kpi-value">{{ number_format($cards['today_orders']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Sent to Courier</div><div class="bdcm-kpi-value">{{ number_format($cards['sent_to_courier']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Delivered</div><div class="bdcm-kpi-value">{{ number_format($cards['delivered']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Returned</div><div class="bdcm-kpi-value">{{ number_format($cards['returned']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Total Orders</div><div class="bdcm-kpi-value">{{ number_format($cards['total_orders']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">SMS Queued/Sent</div><div class="bdcm-kpi-value">{{ number_format($cards['sms_sent']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">SMS Failed</div><div class="bdcm-kpi-value">{{ number_format($cards['sms_failed']) }}</div></div>
            <div class="bdcm-kpi"><div class="bdcm-kpi-label">Pending Review</div><div class="bdcm-kpi-value">{{ number_format((int) ($statusCounts['pending'] ?? 0)) }}</div></div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-header">
                <h2 class="bdcm-card-title">Order Status Overview</h2>
                <a href="{{ route('steadfast.index') }}">View all orders</a>
            </div>
            <div class="bdcm-card-body">
                <div class="bdcm-status-grid">
                    @foreach (['pending', 'confirmed', 'processing', 'completed', 'canceled', 'cancelled'] as $status)
                        <div class="bdcm-status">
                            <span>{{ $statusLabels[$status] ?? ucfirst($status) }}</span>
                            <strong>{{ number_format((int) ($statusCounts[$status] ?? 0)) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="bdcm-grid">
            <div class="bdcm-card">
                <div class="bdcm-card-header">
                    <h2 class="bdcm-card-title">Recent Orders Ready for Courier</h2>
                    <a href="{{ route('steadfast.index') }}">Manage</a>
                </div>
                <div class="bdcm-card-body">
                    <table class="bdcm-table">
                        <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Status</th><th>Total</th></tr></thead>
                        <tbody>
                            @forelse ($recentOrders as $order)
                                <tr>
                                    <td><a href="{{ route('orders.edit', $order->getKey()) }}">{{ $order->code }}</a></td>
                                    <td>{{ \Khairulkabir\Steadfast\Support\OrderContact::name($order) ?: 'Guest' }}</td>
                                    <td>{{ \Khairulkabir\Steadfast\Support\OrderContact::phone($order) ?: '-' }}</td>
                                    <td><span class="bdcm-pill bdcm-pill-yellow">{{ $order->status }}</span></td>
                                    <td>{{ format_price($order->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No finished orders found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-header">
                    <h2 class="bdcm-card-title">Recent Courier SMS</h2>
                    <a href="{{ route('steadfast.logs.sms') }}">Logs</a>
                </div>
                <div class="bdcm-card-body">
                    <table class="bdcm-table">
                        <thead><tr><th>Order</th><th>Status</th><th>Result</th></tr></thead>
                        <tbody>
                            @forelse ($recentSmsLogs as $log)
                                <tr>
                                    <td>{{ $log->order?->code ?: '-' }}<br><small>{{ $log->phone }}</small></td>
                                    <td>{{ $log->status_key ?: '-' }}</td>
                                    <td>
                                        <span class="bdcm-pill {{ $log->status === 'failed' ? 'bdcm-pill-red' : 'bdcm-pill-green' }}">{{ $log->status }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3">No SMS logs yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
