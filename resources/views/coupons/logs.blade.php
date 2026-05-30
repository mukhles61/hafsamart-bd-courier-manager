@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header"><h1 class="bdcm-coupon-title">Coupon Logs</h1></div>
        <div class="bdcm-coupon-card">
            <form method="GET" class="bdcm-coupon-grid">
                <div class="bdcm-coupon-field"><label>Action</label><input name="action" value="{{ request('action') }}"></div>
                <div class="bdcm-coupon-field"><label>Coupon Code</label><input name="coupon_code" value="{{ request('coupon_code') }}"></div>
                <div class="bdcm-coupon-field"><label>Customer Phone</label><input name="customer_phone" value="{{ request('customer_phone') }}"></div>
                <div class="bdcm-coupon-field"><label>&nbsp;</label><button class="btn btn-primary" type="submit">Filter</button></div>
            </form>
        </div>
        <div class="bdcm-coupon-card">
            <table class="bdcm-coupon-table">
                <thead><tr><th>Time</th><th>Action</th><th>Order</th><th>Coupon</th><th>Phone</th><th>Context</th><th>Message</th></tr></thead>
                <tbody>@foreach($logs as $log)<tr><td>{{ $log->created_at?->format('Y-m-d H:i') }}</td><td>{{ $log->action }}</td><td>{{ $log->order_id }}</td><td>{{ $log->coupon_code }}</td><td>{{ $log->customer_phone }}</td><td>{{ $log->context }}</td><td>{{ $log->message }}</td></tr>@endforeach</tbody>
            </table>
            <div class="mt-3">{{ $logs->links() }}</div>
        </div>
    </div>
@endsection
