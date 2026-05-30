@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header"><h1 class="bdcm-coupon-title">Buyer Coupon #{{ $assignment->id }}</h1></div>
        <div class="bdcm-coupon-card">
            <table class="bdcm-coupon-table">
                @foreach($assignment->getAttributes() as $key => $value)
                    <tr><th>{{ ucwords(str_replace('_', ' ', $key)) }}</th><td>{{ is_array($value) ? json_encode($value) : $value }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
@endsection
