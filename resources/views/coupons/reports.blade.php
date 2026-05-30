@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header"><h1 class="bdcm-coupon-title">Coupon Reports</h1></div>
        <div class="bdcm-coupon-grid">
            @foreach($cards as $label => $value)
                <div class="bdcm-coupon-card"><div class="bdcm-coupon-badge">{{ $label }}</div><h2 class="mt-2">{{ $value }}</h2></div>
            @endforeach
        </div>
    </div>
@endsection
