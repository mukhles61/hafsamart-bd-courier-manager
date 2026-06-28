<?php

namespace Khairulkabir\Steadfast\Http\Controllers\Coupons;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\CouponPreset;
use Khairulkabir\Steadfast\Services\Coupons\BotbleCouponService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponAssignmentService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponPrintRenderer;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;

class CouponPrintController extends BaseController
{
    public function options(
        Request $request,
        BuyerCouponSettings $settings,
        BotbleCouponService $coupons,
        BuyerCouponAssignmentService $assignments,
        BuyerCouponPrintRenderer $renderer
    ) {
        $order = $request->filled('order_id') ? Order::query()->find($request->input('order_id')) : null;
        // Show every published coupon in the print modal. allowed_coupon_ids is a
        // restriction for phone-based auto-apply, not for the admin print picker.
        $couponList = $coupons->coupons(null);
        $presets = CouponPreset::query()->where('is_active', true)->orderBy('sort_order')->get();
        $existing = $order ? $assignments->activeForOrder($order) : null;

        return response()->json([
            'status' => true,
            'default_preset_id' => $settings->get('default_preset_id')
                ?: optional(CouponPreset::query()->where('is_default', true)->first())->id,
            'settings' => $settings->all(),
            'coupons' => $couponList->map(fn ($coupon) => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'title' => $coupon->title,
                'discount_text' => $coupons->discountText($coupon),
                'minimum_order_amount' => $coupons->minimumOrderAmount($coupon),
                ...$coupons->applicability($coupon),
            ])->values(),
            'presets' => $presets->map(fn (CouponPreset $preset) => [
                'id' => $preset->id,
                'name' => $preset->name,
                'botble_coupon_id' => $preset->botble_coupon_id,
                'usage_type' => $preset->usage_type,
                'custom_usage_limit' => $preset->custom_usage_limit,
                'validity_days' => $preset->validity_days,
                'is_default' => $preset->is_default,
            ])->values(),
            'existing_assignment' => $existing ? [
                'id' => $existing->id,
                'botble_coupon_id' => $existing->botble_coupon_id,
                'coupon_code' => $existing->coupon_code,
                'status' => $existing->status,
                'usage' => $existing->assignment_used_count . '/' . $existing->assignment_usage_limit,
                'valid_until' => $existing->valid_until?->format('Y-m-d H:i'),
                'remaining_days' => $existing->remainingDays(),
            ] : null,
            'preview' => nl2br(e($renderer->preview())),
        ]);
    }

    public function assign(Request $request, BuyerCouponAssignmentService $assignments, BuyerCouponSettings $settings)
    {
        $data = $this->validated($request);
        $order = Order::query()->findOrFail($data['order_id']);
        $context = $data['print_context'];
        $duplicateRule = $this->normalizeDuplicateRule($data['duplicate_rule'] ?? 'use_existing');
        $result = $assignments->assignForOrder($order, $data, $context, $duplicateRule);
        $canContinue = $result['assignment']
            || $settings->bool('allow_print_without_coupon', true)
            || $settings->bool('continue_printing_on_coupon_failure', true);
        $statusCode = $canContinue && $result['status'] !== 'failed' ? 200 : 422;

        return response()->json([
            'status' => $statusCode === 200,
            'result' => $result['status'],
            'message' => $result['message'],
            'assignment_id' => $result['assignment']?->id,
            'printed_validity_days' => $result['assignment']?->remainingDays(),
            'valid_until' => $result['assignment']?->valid_until?->format('Y-m-d H:i'),
            'print_url' => route('steadfast.print-invoice', array_filter([
                'id' => $order->id,
                'type' => $context === 'label' ? 'label' : null,
                'coupon_assignment_id' => $result['assignment']?->id,
                'coupon' => $result['assignment'] ? null : 0,
            ], fn ($value) => $value !== null)),
        ], $statusCode);
    }

    public function bulkAssign(Request $request, BuyerCouponAssignmentService $assignments)
    {
        $data = $request->validate([
            'order_ids' => ['required', 'array'],
            'order_ids.*' => ['integer'],
            'botble_coupon_id' => ['required', 'integer'],
            'usage_type' => ['required', 'in:1,2,custom'],
            'custom_usage_limit' => ['nullable', 'integer', 'min:1'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'print_context' => ['required', 'in:bulk_invoice,bulk_label'],
            'duplicate_rule' => ['required', 'in:use_existing,skip,cancel_existing,cancel_existing_assign_new'],
        ]);

        $data['duplicate_rule'] = $this->normalizeDuplicateRule($data['duplicate_rule']);
        $orders = Order::query()->whereIn('id', $data['order_ids'])->get();
        $summary = $assignments->assignBulk($orders, $data, $data['print_context'], $data['duplicate_rule']);

        return response()->json([
            'status' => true,
            'summary' => $summary,
        ]);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'order_id' => ['required', 'integer'],
            'botble_coupon_id' => ['required', 'integer'],
            'usage_type' => ['required', 'in:1,2,custom'],
            'custom_usage_limit' => ['nullable', 'integer', 'min:1'],
            'validity_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'print_context' => ['required', 'in:invoice,label'],
            'duplicate_rule' => ['nullable', 'in:use_existing,skip,cancel_existing,cancel_existing_assign_new'],
        ]);
    }

    protected function normalizeDuplicateRule(string $duplicateRule): string
    {
        return $duplicateRule === 'cancel_existing_assign_new' ? 'cancel_existing' : $duplicateRule;
    }
}
