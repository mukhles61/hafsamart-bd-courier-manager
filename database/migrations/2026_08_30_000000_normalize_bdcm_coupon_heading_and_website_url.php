<?php

use Illuminate\Database\Migrations\Migration;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;

/**
 * Task 5 follow-up for the buyer-coupon print template:
 *
 *  1. The coupon heading (previously the first line of the free-text template
 *     body) is now a dedicated setting. Pull that line out of any already-saved
 *     template and store it as the heading so the printed output does not show
 *     it twice.
 *  2. The coupon {website_url} is now stored without its http(s):// scheme.
 *     Normalise any value that was saved with one.
 */
return new class () extends Migration {
    public function up(): void
    {
        $settings = new BuyerCouponSettings();
        $payload = [];

        $template = setting('bdcm_buyer_coupon_template');

        if (is_string($template) && $template !== '') {
            $lines = preg_split('/\R/u', $template) ?: [];

            $index = 0;
            while ($index < count($lines) && trim($lines[$index]) === '') {
                $index++;
            }

            if ($index < count($lines) && $this->textEquals(trim($lines[$index]), $settings->couponHeadingDefault())) {
                $extracted = trim($lines[$index]);

                array_splice($lines, $index, 1);
                if (isset($lines[$index]) && trim($lines[$index]) === '') {
                    array_splice($lines, $index, 1);
                }

                $payload['bdcm_buyer_coupon_template'] = implode("\n", $lines);

                if (! filled(setting('bdcm_buyer_coupon_template_heading'))) {
                    $payload['bdcm_buyer_coupon_template_heading'] = $extracted;
                }
            }
        }

        $websiteUrl = setting('bdcm_buyer_coupon_website_url');

        if (is_string($websiteUrl) && preg_match('#^https?://#i', $websiteUrl)) {
            $payload['bdcm_buyer_coupon_website_url'] = $settings->normalizeWebsiteUrl($websiteUrl);
        }

        if ($payload !== []) {
            setting()->set($payload)->save();
        }
    }

    public function down(): void
    {
        // No-op: the original scheme/heading cannot be reconstructed reliably and
        // the new representation is a strict superset of the old behaviour.
    }

    private function textEquals(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        if (! class_exists(\Normalizer::class)) {
            return false;
        }

        return (\Normalizer::normalize($a, \Normalizer::FORM_C) ?: $a)
            === (\Normalizer::normalize($b, \Normalizer::FORM_C) ?: $b);
    }
};
