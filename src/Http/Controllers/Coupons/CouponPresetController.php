<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CouponPreset;
use Khairulkabir\Steadfast\Services\Coupons\BotbleCouponService;

class CouponPresetController extends BaseController
{
    public function index(BotbleCouponService $coupons)
    {
        $this->pageTitle('Coupon Presets');

        return view('plugins/steadfast::coupons.presets', [
            'presets' => CouponPreset::query()->orderBy('sort_order')->orderBy('id')->get(),
            'coupons' => $coupons->coupons(),
        ]);
    }

    public function store(Request $request, BotbleCouponService $coupons)
    {
        $data = $this->validated($request);
        $coupon = $coupons->find($data['botble_coupon_id']);
        $data['coupon_code'] = $coupon?->code;

        if ($request->boolean('is_default')) {
            CouponPreset::query()->update(['is_default' => false]);
        }

        CouponPreset::query()->create($data);

        return back()->with('success_msg', 'Coupon preset created.');
    }

    public function update(CouponPreset $preset, Request $request, BotbleCouponService $coupons)
    {
        $data = $this->validated($request);
        $coupon = $coupons->find($data['botble_coupon_id']);
        $data['coupon_code'] = $coupon?->code;

        if ($request->boolean('is_default')) {
            CouponPreset::query()->whereKeyNot($preset->id)->update(['is_default' => false]);
        }

        $preset->update($data);

        return back()->with('success_msg', 'Coupon preset updated.');
    }

    public function destroy(CouponPreset $preset)
    {
        $preset->delete();

        return back()->with('success_msg', 'Coupon preset deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'botble_coupon_id' => ['required', 'integer'],
            'usage_type' => ['required', 'in:1,2,custom'],
            'custom_usage_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['is_default'] = $request->boolean('is_default');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
