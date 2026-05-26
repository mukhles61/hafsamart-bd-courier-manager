@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bdcm-page { display: grid; gap: 18px; }
        .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bdcm-subtitle { margin-top: 6px; color: #64748b; }
        .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bdcm-card-body { padding: 18px; }
        .bdcm-filter { display: grid; grid-template-columns: 1fr 180px auto auto; gap: 10px; align-items: center; }
        .bdcm-input { width: 100%; min-height: 40px; border: 1px solid #dbe3ef; border-radius: 6px; padding: 8px 12px; }
        .bdcm-table { width: 100%; border-collapse: collapse; }
        .bdcm-table th, .bdcm-table td { padding: 12px 10px; border-bottom: 1px solid #edf2f7; vertical-align: top; }
        .bdcm-table th { color: #475569; font-size: 12px; text-transform: uppercase; background: #f8fafc; }
        .bdcm-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
        .bdcm-pill-green { background: #dcfce7; color: #15803d; }
        .bdcm-pill-red { background: #fee2e2; color: #b91c1c; }
        .bdcm-muted { color: #64748b; }
        .bdcm-message { max-width: 520px; white-space: normal; }
        @media (max-width: 900px) { .bdcm-filter { grid-template-columns: 1fr; } .bdcm-header { display: grid; } .bdcm-card-body { overflow-x: auto; } }
        @media (max-width: 767px) { .bdcm-filter .btn { width: 100%; } .bdcm-table { min-width: 0; } .bdcm-message { max-width: 100%; } }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">SMS Logs</h1>
                <div class="bdcm-subtitle">Every courier status SMS sent through the gateway bridge.</div>
            </div>
            <a class="btn btn-primary" href="{{ route('steadfast.sms.index') }}">SMS Automation</a>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <form class="bdcm-filter" method="GET" action="{{ route('steadfast.logs.sms') }}">
                    <input class="bdcm-input" name="search" value="{{ $search }}" placeholder="Search phone, status, message...">
                    <select class="bdcm-input" name="status">
                        <option value="">All Results</option>
                        @foreach (['pending', 'queued', 'sent', 'delivered', 'failed', 'skipped'] as $status)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-secondary" href="{{ route('steadfast.logs.sms') }}">Reset</a>
                </form>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <div class="bdcm-table-wrap">
                <table class="bdcm-table bdcm-mobile-card-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Order</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Template</th>
                            <th>Message</th>
                            <th>Result</th>
                            <th>Gateway Log</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td data-label="Time">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                                <td data-label="Order">{{ $log->order?->code ?: '-' }}</td>
                                <td data-label="Phone">{{ $log->phone ?: '-' }}</td>
                                <td data-label="Status">{{ $log->status_key ?: '-' }}</td>
                                <td data-label="Template">{{ $log->template?->title ?: '-' }}</td>
                                <td data-label="Message" class="bdcm-message">{{ $log->display_message ?: '-' }}</td>
                                <td data-label="Result">
                                    @php
                                        $displayResult = $log->display_result ?: $log->status;
                                        $resultClass = str_contains(strtolower($displayResult), 'fail') || str_contains(strtolower($displayResult), 'reject') ? 'bdcm-pill-red' : 'bdcm-pill-green';
                                    @endphp
                                    <span class="bdcm-pill {{ $resultClass }}">{{ $displayResult }}</span>
                                </td>
                                <td data-label="Gateway Log">
                                    {{ $log->sms_gateways_log_id ?: '-' }}
                                    @if ($log->response)
                                        <div class="bdcm-muted">{{ \Illuminate\Support\Str::limit($log->response, 90) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No SMS logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
                <div class="mt-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
@endsection
