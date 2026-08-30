<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CouponPreset;
use Khairulkabir\Steadfast\Services\Coupons\BotbleCouponService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponPrintRenderer;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;

class CouponSettingsController extends BaseController
{
    public function index(BuyerCouponSettings $settings, BotbleCouponService $coupons, BuyerCouponPrintRenderer $renderer)
    {
        $this->pageTitle('Coupon Settings');

        return view('plugins/steadfast::coupons.settings', [
            'settings' => $settings->all(),
            'coupons' => $coupons->coupons(),
            'presets' => CouponPreset::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'preview' => $renderer->previewHtml(),
        ]);
    }

    public function update(Request $request, BuyerCouponSettings $settings)
    {
        $data = $request->validate([
            'maximum_custom_usage_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'allowed_coupon_ids' => ['nullable', 'array'],
            'allowed_coupon_ids.*' => ['integer'],
            'default_coupon_id' => ['nullable', 'integer'],
            'default_usage_type' => ['required', 'in:1,2,custom'],
            'default_custom_usage_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'default_validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'default_preset_id' => ['nullable', 'integer'],
            'default_bulk_duplicate_rule' => ['required', 'in:use_existing,skip,cancel_existing'],
            'multiple_active_offers_handling' => ['required', 'in:best_eligible,customer_choose'],
            'shop_name' => ['required', 'string', 'max:160'],
            'website_url' => ['required', 'string', 'max:160'],
            'print_brand_name' => ['required', 'string', 'max:160'],
            'print_website_url' => ['nullable', 'string', 'max:160'],
            'print_phone' => ['nullable', 'string', 'max:80'],
            'print_address' => ['nullable', 'string', 'max:255'],
            'invoice_header_logo' => ['nullable', 'string', 'max:255'],
            'label_header_icon' => ['nullable', 'string', 'max:255'],
            'invoice_paper_size' => ['required', 'in:a4,a5'],
            'label_paper_size' => ['required', 'in:100x150,a6,80x120'],
            'invoice_terms' => ['nullable', 'string', 'max:5000'],
            'label_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_terms_heading' => ['nullable', 'string', 'max:120'],
            'label_terms_heading' => ['nullable', 'string', 'max:120'],
            'template_heading' => ['nullable', 'string', 'max:120'],
            'template' => ['required', 'string', 'max:5000'],
        ]);

        foreach ([
            'enabled',
            'default_add_coupon_on_print',
            'allow_print_without_coupon',
            'prevent_duplicate_coupon_for_same_order',
            'allow_manual_reassign_coupon',
            'allow_override_at_print_time',
            'show_coupon_on_invoice_print',
            'show_coupon_on_label_print',
            'show_coupon_on_bulk_invoice_print',
            'show_coupon_on_bulk_label_print',
            'show_coupon_code_on_print',
            'show_coupon_invoice_print_popup',
            'show_coupon_label_print_popup',
            'show_minimum_order_in_print_text',
            'show_invoice_terms_on_print',
            'show_label_terms_on_print',
            'show_invoice_courier_summary',
            'show_label_courier_summary',
            'show_invoice_logo',
            'show_label_icons',
            'auto_apply_buyer_discount_by_phone',
            'default_add_coupon_on_bulk_print',
            'continue_printing_on_coupon_failure',
        ] as $key) {
            $data[$key] = $request->boolean($key);
        }

        $data['allowed_coupon_ids'] = $data['allowed_coupon_ids'] ?? [];

        $settings->save($data);

        return back()->with('success_msg', 'Coupon settings saved successfully.');
    }
}
