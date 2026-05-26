@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bdcm-page { display: grid; gap: 18px; }
        .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bdcm-title { margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; }
        .bdcm-subtitle { margin-top: 6px; color: #64748b; }
        .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bdcm-card-body { padding: 18px; }
        .bdcm-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
        .bdcm-stat { padding: 16px; border: 1px solid #dbe3ef; border-radius: 8px; background: #fff; }
        .bdcm-stat span { color: #64748b; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .bdcm-stat strong { display: block; margin-top: 8px; font-size: 26px; color: #0f172a; }
        .bdcm-filter { display: grid; grid-template-columns: 1fr 150px 170px 170px auto auto; gap: 10px; align-items: end; }
        .bdcm-input { width: 100%; min-height: 40px; border: 1px solid #dbe3ef; border-radius: 6px; padding: 8px 12px; background: #fff; }
        .bdcm-table-wrap { overflow-x: auto; }
        .bdcm-table { width: 100%; border-collapse: collapse; min-width: 1120px; }
        .bdcm-table th, .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .bdcm-table th { color: #475569; font-size: 12px; text-transform: uppercase; background: #f8fafc; }
        .bdcm-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 800; background: #e0f2fe; color: #0369a1; }
        .bdcm-pill-green { background: #dcfce7; color: #15803d; }
        .bdcm-pill-red { background: #fee2e2; color: #b91c1c; }
        .bdcm-pill-orange { background: #ffedd5; color: #c2410c; }
        .bdcm-muted { color: #64748b; }
        .bdcm-payload { display: none; margin-top: 10px; padding: 12px; border-radius: 8px; background: #0f172a; color: #e5e7eb; max-height: 320px; overflow: auto; white-space: pre-wrap; }
        .bdcm-courier-stats { display: flex; gap: 10px; flex-wrap: wrap; }
        .bdcm-courier-chip { border: 1px solid #dbe3ef; border-radius: 8px; padding: 8px 12px; background: #f8fafc; font-weight: 700; }
        @media (max-width: 1100px) { .bdcm-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bdcm-filter { grid-template-columns: 1fr; } .bdcm-header { display: grid; } }
        @media (max-width: 767px) {
            .bdcm-page { max-width: 100%; overflow-x: hidden; }
            .bdcm-header, .bdcm-filter { grid-template-columns: 1fr; }
            .bdcm-header .btn, .bdcm-filter .btn { width: 100%; }
            .bdcm-stats { grid-template-columns: 1fr; }
            .bdcm-card-body { padding: 14px; }
            .bdcm-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .bdcm-table { min-width: 0; }
        }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">Webhook Logs</h1>
                <div class="bdcm-subtitle">Webhook callbacks from SteadFast, Pathao, RedX, and CarryBee, with status changes and processing results.</div>
            </div>
            <a class="btn btn-primary" href="{{ route('steadfast.couriers.index') }}">Courier Settings</a>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif
        @if (session('error_msg'))
            <div class="alert alert-danger">{{ session('error_msg') }}</div>
        @endif

        <div class="bdcm-stats">
            <div class="bdcm-stat"><span>Total Received</span><strong>{{ number_format($stats['total']) }}</strong></div>
            <div class="bdcm-stat"><span>Processed</span><strong>{{ number_format($stats['processed']) }}</strong></div>
            <div class="bdcm-stat"><span>Failed</span><strong>{{ number_format($stats['failed']) }}</strong></div>
            <div class="bdcm-stat"><span>SMS Triggered</span><strong>{{ number_format($stats['sms']) }}</strong></div>
            <div class="bdcm-stat"><span>Last Webhook</span><strong style="font-size: 16px;">{{ $stats['last'] ? \Carbon\Carbon::parse($stats['last'])->format('d M, h:i A') : '-' }}</strong></div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <div class="bdcm-courier-stats">
                    @forelse ($courierStats as $stat)
                        <span class="bdcm-courier-chip">{{ ucfirst($stat->courier) }}: {{ number_format($stat->processed_total) }}/{{ number_format($stat->total) }} processed</span>
                    @empty
                        <span class="bdcm-muted">No courier webhook data yet.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <form class="bdcm-filter" method="GET" action="{{ route('steadfast.logs.webhooks') }}">
                    <input class="bdcm-input" name="search" value="{{ $search }}" placeholder="Search consignment, order, message...">
                    <select class="bdcm-input" name="courier">
                        <option value="">All Couriers</option>
                        @foreach (['steadfast' => 'SteadFast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'carrybee' => 'CarryBee'] as $value => $label)
                            <option value="{{ $value }}" @selected($selectedCourier === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input class="bdcm-input" name="event" value="{{ $selectedEvent }}" placeholder="Event">
                    <select class="bdcm-input" name="status">
                        <option value="">All Status</option>
                        @foreach (['processed', 'failed_webhook', 'sms', 'sent_to_courier', 'picked', 'in_transit', 'out_for_delivery', 'delivered', 'partial_delivered', 'returned', 'failed', 'on_hold', 'unknown'] as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-secondary" href="{{ route('steadfast.logs.webhooks') }}">Reset</a>
                </form>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body bdcm-table-wrap">
                    <table class="bdcm-table bdcm-mobile-card-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Courier</th>
                            <th>Event</th>
                            <th>Order</th>
                            <th>Consignment</th>
                            <th>Status Change</th>
                            <th>SMS</th>
                            <th>Result</th>
                            <th>Payload</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td data-label="Time">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                                <td data-label="Courier"><span class="bdcm-pill">{{ ucfirst($log->courier) }}</span></td>
                                <td data-label="Event">{{ $log->event ?: '-' }}</td>
                                <td data-label="Order">{{ $log->order?->code ?: ($log->merchant_order_id ?: '-') }}</td>
                                <td data-label="Consignment">{{ $log->consignment_id ?: '-' }}</td>
                                <td data-label="Status Change">
                                    <div>{{ $log->old_status ?: '-' }} -> <strong>{{ $log->new_status ?: '-' }}</strong></div>
                                    @if ($log->tracking_message)
                                        <div class="bdcm-muted">{{ \Illuminate\Support\Str::limit($log->tracking_message, 90) }}</div>
                                    @endif
                                </td>
                                <td data-label="SMS"><span class="bdcm-pill {{ $log->sms_sent ? 'bdcm-pill-green' : 'bdcm-pill-orange' }}">{{ $log->sms_sent ? 'Sent' : 'No SMS' }}</span></td>
                                <td data-label="Result">
                                    <span class="bdcm-pill {{ $log->processed ? 'bdcm-pill-green' : 'bdcm-pill-red' }}">{{ $log->processed ? 'Success' : 'Failed' }}</span>
                                    @if ($log->error_message)
                                        <div class="bdcm-muted">{{ \Illuminate\Support\Str::limit($log->error_message, 100) }}</div>
                                    @elseif ($log->sms_result)
                                        <div class="bdcm-muted">{{ $log->sms_result }}</div>
                                    @endif
                                </td>
                                <td data-label="Payload">
                                    <button class="btn btn-sm btn-outline-primary bdcm-payload-toggle" type="button">View</button>
                                    <pre class="bdcm-payload">{{ json_encode(json_decode($log->payload_json ?: '{}', true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </td>
                                <td data-label="Action">
                                    @if (! $log->processed)
                                        <form method="POST" action="{{ route('steadfast.logs.webhooks.retry', $log) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-primary" type="submit">Retry</button>
                                        </form>
                                    @else
                                        <span class="bdcm-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10">No webhook logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.bdcm-payload-toggle').forEach((button) => {
            button.addEventListener('click', () => {
                const payload = button.parentElement.querySelector('.bdcm-payload');
                payload.style.display = payload.style.display === 'block' ? 'none' : 'block';
            });
        });
    </script>
@endsection
