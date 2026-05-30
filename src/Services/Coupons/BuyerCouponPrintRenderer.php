<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Botble\Ecommerce\Models\Discount;
use Khairulkabir\Steadfast\Models\BuyerCouponAssignment;

class BuyerCouponPrintRenderer
{
    public function __construct(
        protected BuyerCouponSettings $settings,
        protected BotbleCouponService $coupons
    ) {
    }

    public function render(?BuyerCouponAssignment $assignment, string $context, array $orderData = []): ?string
    {
        if (! $assignment || ! $this->settings->shouldShowForContext($context)) {
            return null;
        }

        $coupon = $this->coupons->find($assignment->botble_coupon_id);
        $variables = $this->variables($assignment, $coupon, $orderData);
        $text = $this->renderTemplate($variables);

        return view('plugins/steadfast::coupons.partials.print-block', [
            'text' => $text,
            'isLabel' => in_array($context, ['label', 'bulk_label'], true),
        ])->render();
    }

    public function preview(array $data = []): string
    {
        return $this->renderTemplate(array_merge($this->sampleVariables(), $data));
    }

    public function renderTemplate(array $variables): string
    {
        $template = (string) $this->settings->get('template', $this->settings->defaultTemplate());
        $showCouponCode = $this->settings->bool('show_coupon_code_on_print', false);
        $showMinimumOrder = $this->settings->bool('show_minimum_order_in_print_text', true);

        if (! $showCouponCode) {
            $template = $this->removeCouponCodeLines($template);
        }

        if (! $showMinimumOrder || empty($variables['__has_minimum_order'])) {
            $template = $this->removeMinimumOrderLines($template);
        }

        $text = strtr($template, $variables);

        if (! $showCouponCode) {
            $text = $this->removeRenderedCouponCodes($text, (string) ($variables['{coupon_code}'] ?? ''));
        }

        return $this->normalizeBlankLines($text);
    }

    public function variables(BuyerCouponAssignment $assignment, ?Discount $coupon, array $orderData = []): array
    {
        $applicability = $this->coupons->applicability($coupon);

        return [
            '{customer_name}' => $assignment->customer_name ?: ($orderData['customer_name'] ?? ''),
            '{customer_phone}' => $assignment->customer_phone ?: ($orderData['customer_phone'] ?? ''),
            '{coupon_code}' => $assignment->coupon_code,
            '{discount_text}' => $this->coupons->discountText($coupon),
            '{usage_limit_text}' => $this->bnNumber($assignment->assignment_usage_limit) . ' বার',
            '{validity_days}' => $this->bnNumber((int) ceil(max(1, now()->diffInDays($assignment->valid_until, false)))),
            '{valid_until}' => $assignment->valid_until?->format('d M Y') ?: '',
            '{minimum_order_amount}' => $this->coupons->minimumOrderAmount($coupon),
            '__has_minimum_order' => $coupon && (float) $coupon->min_order_price > 0,
            '{shop_name}' => (string) $this->settings->get('shop_name', 'Hafsa Mart Official'),
            '{website_url}' => (string) $this->settings->get('website_url', 'hafsamart.com'),
            '{order_id}' => (string) ($orderData['order_code'] ?? $assignment->order_id),
            '{coupon_scope}' => $applicability['coupon_scope'],
            '{applicable_products}' => $applicability['applicable_products'],
            '{applicable_categories}' => $applicability['applicable_categories'],
        ];
    }

    public function sampleVariables(): array
    {
        return [
            '{customer_name}' => 'রহিম উদ্দিন',
            '{customer_phone}' => '01707931900',
            '{coupon_code}' => 'HM5',
            '{discount_text}' => '৫% ছাড়',
            '{usage_limit_text}' => '১ বার',
            '{validity_days}' => '৩০',
            '{valid_until}' => '৩০ দিন পর',
            '{minimum_order_amount}' => '৳৯৯৯',
            '__has_minimum_order' => true,
            '{shop_name}' => 'Hafsa Mart Official',
            '{website_url}' => 'hafsamart.com',
            '{order_id}' => '1025',
            '{coupon_scope}' => 'সব পণ্যে',
            '{applicable_products}' => 'Vacuum Storage Bag',
            '{applicable_categories}' => 'Winter Collection',
        ];
    }

    protected function removeCouponCodeLines(string $template): string
    {
        $patterns = [
            '/\{coupon_code\}/iu',
            '/Coupon\s*Code/iu',
            '/কুপন\s*কোড/u',
            '/অফার\s*কোড/u',
        ];

        return collect(preg_split('/\R/u', $template) ?: [])
            ->reject(fn (string $line) => collect($patterns)->contains(fn (string $pattern) => preg_match($pattern, $line)))
            ->implode("\n");
    }

    protected function removeMinimumOrderLines(string $template): string
    {
        return collect(preg_split('/\R/u', $template) ?: [])
            ->reject(fn (string $line) => str_contains($line, '{minimum_order_amount}'))
            ->implode("\n");
    }

    protected function removeRenderedCouponCodes(string $text, string $couponCode): string
    {
        if ($couponCode === '') {
            return $text;
        }

        return trim(str_replace($couponCode, '', $text));
    }

    protected function normalizeBlankLines(string $text): string
    {
        return trim((string) preg_replace("/[ \t]+\n/u", "\n", preg_replace("/\n{3,}/u", "\n\n", $text)));
    }

    protected function bnNumber(float|int|string $value): string
    {
        return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}
