@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">Activity Logs</h1>
                <div class="bdcm-subtitle">Staff/admin operation audit trail for BD Courier Manager.</div>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <form class="bdcm-filter" method="GET" action="{{ route('steadfast.activity-logs.index') }}">
                    <input class="bdcm-input" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    <input class="bdcm-input" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    <select class="bdcm-input" name="user_id">
                        <option value="">All Users</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name ?: $user->username ?: $user->email }}</option>
                        @endforeach
                    </select>
                    <select class="bdcm-input" name="module">
                        <option value="">All Modules</option>
                        @foreach($modules as $module)
                            <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ ucwords(str_replace('_', ' ', $module)) }}</option>
                        @endforeach
                    </select>
                    <select class="bdcm-input" name="action">
                        <option value="">All Actions</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ ucwords(str_replace('_', ' ', $action)) }}</option>
                        @endforeach
                    </select>
                    <select class="bdcm-input" name="courier">
                        <option value="">All Couriers</option>
                        @foreach($couriers as $courier)
                            <option value="{{ $courier }}" @selected(($filters['courier'] ?? '') === $courier)>{{ ucfirst($courier) }}</option>
                        @endforeach
                    </select>
                    <input class="bdcm-input" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Order code or tracking">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a class="btn btn-secondary" href="{{ route('steadfast.activity-logs.index') }}">Reset</a>
                </form>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <div class="bdcm-table-wrap">
                    <table class="bdcm-table bdcm-mobile-card-table">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>User</th>
                                <th>Module</th>
                                <th>Action</th>
                                <th>Order</th>
                                <th>Courier</th>
                                <th>Tracking</th>
                                <th>IP</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                <tr>
                                    <td data-label="Date/Time">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td data-label="User">{{ $log->user_name ?: 'System' }}<br><span class="bdcm-muted">{{ $log->user_email }}</span></td>
                                    <td data-label="Module">{{ ucwords(str_replace('_', ' ', $log->module)) }}</td>
                                    <td data-label="Action"><span class="bdcm-pill">{{ ucwords(str_replace('_', ' ', $log->action)) }}</span></td>
                                    <td data-label="Order">{{ $log->order_code ?: ($log->order_id ? '#' . $log->order_id : '-') }}</td>
                                    <td data-label="Courier">{{ $log->courier ?: '-' }}</td>
                                    <td data-label="Tracking">{{ $log->tracking_code ?: '-' }}</td>
                                    <td data-label="IP">{{ $log->ip_address ?: '-' }}</td>
                                    <td data-label="Details">
                                        <button class="btn btn-sm btn-outline-primary bdcm-toggle-payload" type="button" data-target="activity-log-{{ $log->id }}">Details</button>
                                        <pre id="activity-log-{{ $log->id }}" class="bdcm-payload">{{ json_encode([
                                            'old_value' => $log->old_value,
                                            'new_value' => $log->new_value,
                                            'metadata' => $log->metadata,
                                            'user_agent' => $log->user_agent,
                                        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center bdcm-muted">No activity logs found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.bdcm-toggle-payload').forEach((button) => {
            button.addEventListener('click', () => {
                const target = document.getElementById(button.dataset.target);
                if (target) {
                    target.style.display = target.style.display === 'block' ? 'none' : 'block';
                }
            });
        });
    </script>
@endsection
