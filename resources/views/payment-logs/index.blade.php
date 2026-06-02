@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bd-courier-manager-page.bdcm-page { display: grid; gap: 18px; }
        .bd-courier-manager-page .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bd-courier-manager-page .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bd-courier-manager-page .bdcm-subtitle { margin-top: 6px; color: #64748b; }
        .bd-courier-manager-page .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bd-courier-manager-page .bdcm-card-body { padding: 18px; }
        .bd-courier-manager-page .bdcm-filter { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; align-items: end; }
        .bd-courier-manager-page .bdcm-input { width: 100%; min-height: 40px; border: 1px solid #dbe3ef; border-radius: 6px; padding: 8px 12px; }
        .bd-courier-manager-page .bdcm-table { width: 100%; border-collapse: collapse; }
        .bd-courier-manager-page .bdcm-table th, .bd-courier-manager-page .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .bd-courier-manager-page .bdcm-table th { color: #475569; font-size: 12px; text-transform: uppercase; background: #f8fafc; }
        .bd-courier-manager-page .bdcm-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
        .bd-courier-manager-page .bdcm-pill-green { background: #dcfce7; color: #15803d; }
        .bd-courier-manager-page .bdcm-pill-red { background: #fee2e2; color: #b91c1c; }
        .bd-courier-manager-page .bdcm-muted { color: #64748b; }
        .bd-courier-manager-page .bdcm-details { max-width: 320px; white-space: pre-wrap; word-break: break-word; }
        @media (max-width: 1100px) { .bd-courier-manager-page .bdcm-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); } .bd-courier-manager-page .bdcm-card-body { overflow-x: auto; } }
        @media (max-width: 767px) { .bd-courier-manager-page .bdcm-header, .bd-courier-manager-page .bdcm-filter { display: grid; grid-template-columns: 1fr; } .bd-courier-manager-page .btn { width: 100%; } .bd-courier-manager-page .bdcm-table { min-width: 980px; } }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">Payment Logs</h1>
                <div class="bdcm-subtitle">Auto payment confirmation success, skipped, and failed actions.</div>
            </div>
            <a class="btn btn-primary" href="{{ route('steadfast.payment-automation.index') }}">Payment Automation</a>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <form class="bdcm-filter" method="GET" action="{{ route('steadfast.payment-logs.index') }}">
                    <div><label class="form-label">Search</label><input class="bdcm-input" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Order, tracking, consignment"></div>
                    <div><label class="form-label">Date From</label><input class="bdcm-input" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></div>
                    <div><label class="form-label">Date To</label><input class="bdcm-input" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></div>
                    <div>
                        <label class="form-label">Action</label>
                        <select class="bdcm-input" name="action">
                            <option value="">All</option>
                            @foreach(['auto_confirm', 'skipped', 'failed'] as $action)
                                <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ str_replace('_', ' ', ucfirst($action)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Reason</label>
                        <select class="bdcm-input" name="reason">
                            <option value="">All</option>
                            @foreach(['auto_confirm_success', 'setting_disabled', 'not_new_status_update', 'not_delivered', 'not_cod', 'already_paid', 'order_cancelled', 'order_returned', 'partial_delivered_not_allowed', 'dry_run', 'botble_confirm_failed'] as $reason)
                                <option value="{{ $reason }}" @selected(($filters['reason'] ?? '') === $reason)>{{ str_replace('_', ' ', $reason) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="form-label">Courier</label><input class="bdcm-input" name="courier" value="{{ $filters['courier'] ?? '' }}" placeholder="steadfast"></div>
                    <div>
                        <label class="form-label">Trigger Source</label>
                        <select class="bdcm-input" name="trigger_source">
                            <option value="">All</option>
                            @foreach(['webhook', 'manual_sync', 'bulk_sync', 'system'] as $source)
                                <option value="{{ $source }}" @selected(($filters['trigger_source'] ?? '') === $source)>{{ str_replace('_', ' ', ucfirst($source)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-secondary" href="{{ route('steadfast.payment-logs.index') }}">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <table class="bdcm-table">
                    <thead>
                        <tr>
                            <th>Date/Time</th>
                            <th>Order</th>
                            <th>Courier</th>
                            <th>Tracking/Consignment</th>
                            <th>Courier Status</th>
                            <th>Payment</th>
                            <th>Action</th>
                            <th>Reason</th>
                            <th>Source</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                            <td>{{ $log->order_code ?: ($log->order_id ? '#' . $log->order_id : '-') }}</td>
                            <td>{{ $log->courier ?: '-' }}</td>
                            <td>{{ $log->tracking_code ?: $log->consignment_id ?: '-' }}</td>
                            <td>{{ $log->courier_status ?: '-' }}</td>
                            <td>{{ $log->old_payment_status ?: '-' }} -> {{ $log->new_payment_status ?: '-' }}</td>
                            <td><span class="bdcm-pill {{ $log->action === 'auto_confirm' ? 'bdcm-pill-green' : ($log->action === 'failed' ? 'bdcm-pill-red' : '') }}">{{ str_replace('_', ' ', $log->action) }}</span></td>
                            <td>{{ $log->reason ?: '-' }}</td>
                            <td>{{ $log->trigger_source ?: '-' }}</td>
                            <td><div class="bdcm-details">{{ $log->metadata ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '-' }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="10">No payment logs found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <div class="mt-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
@endsection
