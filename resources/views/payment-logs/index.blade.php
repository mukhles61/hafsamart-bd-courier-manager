@extends('core/base::layouts.master')
@section('content')
@include('plugins/steadfast::partial.css')

<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <h2 class="page-title">Payment Logs</h2>
                    <div class="text-muted mt-1" style="font-size:13px;">
                        Auto payment confirmation success, skipped, and failed actions.
                    </div>
                </div>
                <div class="col-auto ms-auto">
                    <a href="{{ route('steadfast.payment-automation.index') }}"
                       class="btn btn-outline-primary">
                        <x-core::icon name="ti ti-settings" class="me-1" />
                        Payment Automation
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">

            {{-- Filter Card --}}
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">
                        <x-core::icon name="ti ti-filter" class="me-2 text-muted" />
                        Filter Logs
                    </h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('steadfast.payment-logs.index') }}">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control"
                                       placeholder="Order, tracking, consignment"
                                       value="{{ $filters['search'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Date From</label>
                                <input type="date" name="date_from" class="form-control"
                                       value="{{ $filters['date_from'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Date To</label>
                                <input type="date" name="date_to" class="form-control"
                                       value="{{ $filters['date_to'] ?? '' }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Action</label>
                                <select name="action" class="form-select">
                                    <option value="">All</option>
                                    <option value="auto_confirm" {{ ($filters['action'] ?? '') === 'auto_confirm' ? 'selected' : '' }}>Auto Confirm</option>
                                    <option value="skipped" {{ ($filters['action'] ?? '') === 'skipped' ? 'selected' : '' }}>Skipped</option>
                                    <option value="failed" {{ ($filters['action'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Courier</label>
                                <select name="courier" class="form-select">
                                    <option value="">All</option>
                                    @foreach(['steadfast','pathao','redx','carrybee','ecourier'] as $c)
                                    <option value="{{ $c }}" {{ ($filters['courier'] ?? '') === $c ? 'selected' : '' }}>
                                        {{ ucfirst($c) }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Reason</label>
                                <select name="reason" class="form-select">
                                    <option value="">All</option>
                                    @foreach([
                                        'auto_confirm_success' => 'Auto Confirm Success',
                                        'setting_disabled' => 'Setting Disabled',
                                        'not_new_status_update' => 'Not New Status',
                                        'not_delivered' => 'Not Delivered',
                                        'not_cod' => 'Not COD',
                                        'already_paid' => 'Already Paid',
                                        'order_cancelled' => 'Order Cancelled',
                                        'order_returned' => 'Order Returned',
                                        'partial_delivered_not_allowed' => 'Partial Delivered',
                                        'dry_run' => 'Dry Run',
                                        'botble_confirm_failed' => 'Confirm Failed',
                                    ] as $val => $label)
                                    <option value="{{ $val }}" {{ ($filters['reason'] ?? '') === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Trigger Source</label>
                                <select name="trigger_source" class="form-select">
                                    <option value="">All</option>
                                    @foreach(['webhook' => 'Webhook', 'manual_sync' => 'Manual Sync', 'bulk_sync' => 'Bulk Sync', 'system' => 'System'] as $val => $label)
                                    <option value="{{ $val }}" {{ ($filters['trigger_source'] ?? '') === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 d-flex gap-2 justify-content-end">
                                <a href="{{ route('steadfast.payment-logs.index') }}"
                                   class="btn btn-outline-secondary">
                                    <x-core::icon name="ti ti-refresh" class="me-1" />
                                    Reset
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <x-core::icon name="ti ti-filter" class="me-1" />
                                    Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Logs Table --}}
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">
                        <x-core::icon name="ti ti-history" class="me-2 text-muted" />
                        Log Entries
                    </h3>
                    <span class="text-muted" style="font-size:13px;">
                        {{ $logs->total() }} records
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter table-hover card-table">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:110px;">Date/Time</th>
                                <th>Order</th>
                                <th>Courier</th>
                                <th>Tracking</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Action</th>
                                <th>Reason</th>
                                <th>Source</th>
                                <th style="min-width:80px;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                            <tr>
                                {{-- Date --}}
                                <td>
                                    <div style="font-size:12px;">
                                        {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y') }}
                                    </div>
                                    <div class="text-muted" style="font-size:11px;">
                                        {{ \Carbon\Carbon::parse($log->created_at)->format('h:i A') }}
                                    </div>
                                </td>

                                {{-- Order --}}
                                <td>
                                    @if($log->order_id)
                                    <a href="{{ route('orders.edit', $log->order_id) }}"
                                       class="fw-semibold text-primary" style="font-size:13px;">
                                        {{ $log->order_code }}
                                    </a>
                                    @else
                                    <span class="text-muted">{{ $log->order_code ?? '-' }}</span>
                                    @endif
                                </td>

                                {{-- Courier --}}
                                <td>
                                    <span class="badge bg-secondary-lt text-secondary" style="font-size:11px;">
                                        {{ ucfirst($log->courier ?? '-') }}
                                    </span>
                                </td>

                                {{-- Tracking --}}
                                <td>
                                    <div style="font-size:11px; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                                         title="{{ $log->tracking_code ?? $log->consignment_id }}">
                                        {{ $log->tracking_code ?? $log->consignment_id ?? '-' }}
                                    </div>
                                </td>

                                {{-- Courier Status --}}
                                <td>
                                    @php
                                        $statusColors = [
                                            'delivered' => 'bg-success-lt text-success',
                                            'pending' => 'bg-warning-lt text-warning',
                                            'cancelled' => 'bg-danger-lt text-danger',
                                            'returned' => 'bg-danger-lt text-danger',
                                            'failed' => 'bg-danger-lt text-danger',
                                        ];
                                        $statusColor = $statusColors[$log->courier_status ?? ''] ?? 'bg-secondary-lt text-secondary';
                                    @endphp
                                    <span class="badge {{ $statusColor }}" style="font-size:11px;">
                                        {{ ucfirst(str_replace('_', ' ', $log->courier_status ?? '-')) }}
                                    </span>
                                </td>

                                {{-- Payment Change --}}
                                <td>
                                    @php
                                        $paymentColors = [
                                            'completed' => 'bg-success-lt text-success',
                                            'pending' => 'bg-warning-lt text-warning',
                                            'failed' => 'bg-danger-lt text-danger',
                                            'refunding' => 'bg-info-lt text-info',
                                        ];
                                        $oldColor = $paymentColors[$log->old_payment_status ?? ''] ?? 'bg-secondary-lt text-secondary';
                                        $newColor = $paymentColors[$log->new_payment_status ?? ''] ?? 'bg-secondary-lt text-secondary';
                                    @endphp
                                    <div class="d-flex align-items-center gap-1" style="font-size:11px;">
                                        <span class="badge {{ $oldColor }}">{{ $log->old_payment_status ?? '-' }}</span>
                                        @if($log->new_payment_status && $log->new_payment_status !== $log->old_payment_status)
                                        <x-core::icon name="ti ti-arrow-right" style="font-size:10px;" />
                                        <span class="badge {{ $newColor }}">{{ $log->new_payment_status }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Action --}}
                                <td>
                                    @php
                                        $actionColors = [
                                            'auto_confirm' => 'bg-success-lt text-success',
                                            'failed' => 'bg-danger-lt text-danger',
                                            'skipped' => 'bg-warning-lt text-warning',
                                        ];
                                        $actionColor = $actionColors[$log->action ?? ''] ?? 'bg-secondary-lt text-secondary';
                                    @endphp
                                    <span class="badge {{ $actionColor }}" style="font-size:11px;">
                                        {{ ucfirst($log->action ?? '-') }}
                                    </span>
                                </td>

                                {{-- Reason --}}
                                <td>
                                    <span class="text-muted" style="font-size:11px;">
                                        {{ str_replace('_', ' ', $log->reason ?? '-') }}
                                    </span>
                                </td>

                                {{-- Source --}}
                                <td>
                                    <span class="badge bg-info-lt text-info" style="font-size:11px;">
                                        {{ str_replace('_', ' ', $log->trigger_source ?? '-') }}
                                    </span>
                                </td>

                                {{-- Details (collapsible) --}}
                                <td>
                                    @if(!empty($log->metadata))
                                    <button type="button"
                                            class="btn btn-sm btn-ghost-secondary bdcm-log-detail-btn"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#log-detail-{{ $log->id }}"
                                            style="font-size:11px; padding:2px 6px;">
                                        <x-core::icon name="ti ti-code" />
                                    </button>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>

                            {{-- Metadata collapse row --}}
                            @if(!empty($log->metadata))
                            <tr class="collapse" id="log-detail-{{ $log->id }}">
                                <td colspan="10" style="padding:0;">
                                    <div style="background:#f8f9fa; border-top:1px solid #e9ecef;
                                                border-bottom:1px solid #e9ecef; padding:12px 16px;">
                                        <pre style="font-size:11px; margin:0; white-space:pre-wrap;
                                                    word-break:break-all; max-height:200px; overflow-y:auto;
                                                    color:#212529; background:transparent;
                                                    font-family:monospace; line-height:1.5;">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                </td>
                            </tr>
                            @endif
                            @empty
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="text-muted">
                                        <x-core::icon name="ti ti-database-off" style="font-size:32px; display:block; margin:0 auto 8px;" />
                                        No log entries found.
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($logs->hasPages())
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <div class="text-muted" style="font-size:13px;">
                        Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }}
                    </div>
                    {{ $logs->links() }}
                </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
