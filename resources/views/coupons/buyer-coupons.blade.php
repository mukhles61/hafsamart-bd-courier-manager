@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header"><h1 class="bdcm-coupon-title">Buyer Coupons</h1></div>
        <div class="bdcm-coupon-card">
            <form method="GET" class="bdcm-coupon-grid">
                <div class="bdcm-coupon-field"><label>Coupon Code</label><input name="coupon_code" value="{{ request('coupon_code') }}"></div>
                <div class="bdcm-coupon-field"><label>Customer Phone</label><input name="customer_phone" value="{{ request('customer_phone') }}"></div>
                <div class="bdcm-coupon-field"><label>Status</label><select name="status"><option value="">Any</option>@foreach(['active','used','expired','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="bdcm-coupon-field"><label>Print Context</label><input name="print_context" value="{{ request('print_context') }}"></div>
                <div class="bdcm-coupon-field"><label>Order ID</label><input name="order_id" value="{{ request('order_id') }}"></div>
                <div class="bdcm-coupon-field"><label>&nbsp;</label><button class="btn btn-primary" type="submit">Filter</button> <a class="btn btn-secondary" href="{{ route('steadfast.coupons.buyer.index') }}">Reset</a></div>
            </form>
        </div>
        <form method="POST" action="{{ route('steadfast.coupons.buyer.bulk-action') }}" class="bdcm-coupon-card">
            @csrf
            <div class="bdcm-coupon-actions mb-3">
                <select name="action"><option value="cancel">Cancel selected</option><option value="expire">Mark expired selected</option></select>
                <button class="btn btn-secondary" type="submit">Apply</button>
            </div>
            <table class="bdcm-coupon-table">
                <thead><tr><th></th><th>Order ID</th><th>Customer</th><th>Phone</th><th>Coupon</th><th>Usage</th><th>Valid Until</th><th>Status</th><th>Context</th><th>Printed</th><th>Used</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach($assignments as $assignment)
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="{{ $assignment->id }}"></td>
                        <td>{{ $assignment->order?->code ?: $assignment->order_id }}</td>
                        <td>{{ $assignment->customer_name }}</td>
                        <td>{{ $assignment->customer_phone }}</td>
                        <td><strong>{{ $assignment->coupon_code }}</strong><br><span class="text-muted small">Hidden from customer print by default</span></td>
                        <td>{{ $assignment->assignment_used_count }}/{{ $assignment->assignment_usage_limit }}</td>
                        <td>{{ $assignment->valid_until?->format('Y-m-d H:i') }}</td>
                        <td><span class="bdcm-coupon-badge {{ $assignment->status }}">{{ ucfirst($assignment->status) }}</span></td>
                        <td>{{ $assignment->print_context }}</td>
                        <td>{{ $assignment->printed_at?->format('Y-m-d H:i') }}@if($assignment->printed_by)<br><span class="text-muted small">by {{ $assignment->printedBy->name }}</span>@endif</td>
                        <td>{{ $assignment->used_at?->format('Y-m-d H:i') }} @if($assignment->used_order_id)<br>#{{ $assignment->used_order_id }}@endif</td>
                        <td class="bdcm-coupon-actions">
                            <a class="btn btn-sm btn-primary" href="{{ route('steadfast.coupons.buyer.show', $assignment) }}">View</a>
                            <a class="btn btn-sm btn-secondary" target="_blank" href="{{ route('steadfast.print-invoice', ['id' => $assignment->order_id, 'coupon_assignment_id' => $assignment->id]) }}">Reprint</a>
                            <button class="btn btn-sm btn-warning" formaction="{{ route('steadfast.coupons.buyer.expire', $assignment) }}">Expire</button>
                            <button class="btn btn-sm btn-danger" formaction="{{ route('steadfast.coupons.buyer.cancel', $assignment) }}">Cancel</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="mt-3">{{ $assignments->links() }}</div>
        </form>
    </div>
@endsection
