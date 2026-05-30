@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header">
            <h1 class="bdcm-coupon-title">Coupon Presets</h1>
        </div>
        <div class="bdcm-coupon-card">
            <form method="POST" action="{{ route('steadfast.coupons.presets.store') }}">
                @csrf
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field"><label>Preset name</label><input name="name" required></div>
                    <div class="bdcm-coupon-field"><label>Existing Botble coupon</label><select name="botble_coupon_id" required>@foreach($coupons as $coupon)<option value="{{ $coupon->id }}">{{ $coupon->code }} - {{ $coupon->title }}</option>@endforeach</select></div>
                    <div class="bdcm-coupon-field"><label>Usage For This Buyer</label><select name="usage_type"><option value="1">1 Time</option><option value="2">2 Times</option><option value="custom">Custom Times</option></select></div>
                    <div class="bdcm-coupon-field"><label>Custom usage limit</label><input type="number" name="custom_usage_limit" min="1" value="1"></div>
                    <div class="bdcm-coupon-field"><label>Buyer Offer Validity Days</label><input type="number" name="validity_days" min="1" value="30"></div>
                    <div class="bdcm-coupon-field"><label>Sort order</label><input type="number" name="sort_order" min="0" value="0"></div>
                    <label class="bdcm-coupon-check"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    <label class="bdcm-coupon-check"><input type="checkbox" name="is_default" value="1"> Mark as default preset</label>
                </div>
                <div class="mt-3"><button class="btn btn-primary" type="submit">Create Preset</button></div>
            </form>
        </div>
        <div class="bdcm-coupon-card">
            <table class="bdcm-coupon-table">
                <thead><tr><th>Name</th><th>Coupon</th><th>Usage</th><th>Buyer Offer Validity</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead>
                <tbody>
                @foreach($presets as $preset)
                    <tr>
                        <form method="POST" action="{{ route('steadfast.coupons.presets.update', $preset) }}">
                            @csrf @method('PUT')
                            <td><input name="name" value="{{ $preset->name }}" required></td>
                            <td><select name="botble_coupon_id">@foreach($coupons as $coupon)<option value="{{ $coupon->id }}" @selected((int) $preset->botble_coupon_id === (int) $coupon->id)>{{ $coupon->code }}</option>@endforeach</select></td>
                            <td><select name="usage_type"><option value="1" @selected($preset->usage_type === '1')>1 Time</option><option value="2" @selected($preset->usage_type === '2')>2 Times</option><option value="custom" @selected($preset->usage_type === 'custom')>Custom</option></select><input type="number" name="custom_usage_limit" min="1" value="{{ $preset->custom_usage_limit }}" style="margin-top:4px;"></td>
                            <td><input type="number" name="validity_days" min="1" value="{{ $preset->validity_days }}"></td>
                            <td><label class="bdcm-coupon-check"><input type="checkbox" name="is_active" value="1" @checked($preset->is_active)> Active</label><label class="bdcm-coupon-check"><input type="checkbox" name="is_default" value="1" @checked($preset->is_default)> Default</label></td>
                            <td><input type="number" name="sort_order" min="0" value="{{ $preset->sort_order }}"></td>
                            <td class="bdcm-coupon-actions"><button class="btn btn-sm btn-primary" type="submit">Save</button>
                        </form>
                        <form method="POST" action="{{ route('steadfast.coupons.presets.destroy', $preset) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
