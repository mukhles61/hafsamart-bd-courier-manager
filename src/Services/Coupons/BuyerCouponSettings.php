<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

class BuyerCouponSettings
{
    public const PREFIX = 'bdcm_buyer_coupon_';

    public function defaults(): array
    {
        return [
            'enabled' => true,
            'default_add_coupon_on_print' => true,
            'allow_print_without_coupon' => true,
            'prevent_duplicate_coupon_for_same_order' => true,
            'allow_manual_reassign_coupon' => true,
            'allow_override_at_print_time' => true,
            'maximum_custom_usage_limit' => 10,
            'show_coupon_on_invoice_print' => true,
            'show_coupon_on_label_print' => true,
            'show_coupon_on_bulk_invoice_print' => true,
            'show_coupon_on_bulk_label_print' => true,
            'show_coupon_code_on_print' => false,
            'show_coupon_invoice_print_popup' => true,
            'show_coupon_label_print_popup' => true,
            'show_minimum_order_in_print_text' => true,
            'show_invoice_terms_on_print' => true,
            'show_label_terms_on_print' => false,
            'show_invoice_courier_summary' => false,
            'show_label_courier_summary' => true,
            'auto_apply_buyer_discount_by_phone' => true,
            'multiple_active_offers_handling' => 'best_eligible',
            'allowed_coupon_ids' => [],
            'default_coupon_id' => null,
            'default_usage_type' => '1',
            'default_custom_usage_limit' => 1,
            'default_validity_days' => 30,
            'default_preset_id' => null,
            'default_add_coupon_on_bulk_print' => true,
            'default_bulk_duplicate_rule' => 'use_existing',
            'continue_printing_on_coupon_failure' => true,
            'shop_name' => 'Hafsa Mart Official',
            // Dynamic, not hardcoded -- url('/') reads the actual installed
            // site's own base URL (same pattern already used for the SMS
            // Campaign {website_url} default in SmsCampaignController::store()
            // and SteadfastForm's sms_campaign_default_website_url field).
            // Without this, every buyer who installs this plugin and doesn't
            // think to override this obscure settings field gets HafsaMart's
            // own domain baked into every printed coupon on their own site.
            'website_url' => $this->normalizeWebsiteUrl((string) url('/')),
            'print_brand_name' => 'Hafsa Mart Official',
            'print_website_url' => 'hafsamart.com',
            'print_phone' => '01707931900',
            'print_address' => 'Sardarpara, Jamalpur Sadar',
            'invoice_header_logo' => '',
            'label_header_icon' => '',
            'show_invoice_logo' => true,
            'show_label_icons' => true,
            'invoice_paper_size' => 'a4',
            'label_paper_size' => '100x150',
            'invoice_terms' => "পণ্য গ্রহণের সময় ডেলিভারি ম্যানের সামনে চেক করে নিন।\nকোনো সমস্যা থাকলে দ্রুত আমাদের সাথে যোগাযোগ করুন।\nঅর্ডার সম্পর্কিত সিদ্ধান্ত Hafsa Mart Official-এর শর্ত অনুযায়ী প্রযোজ্য।",
            'label_terms' => "পণ্য গ্রহণের সময় চেক করে নিন।\nসমস্যা থাকলে দ্রুত যোগাযোগ করুন।",
            // Heading shown above the terms body on prints. Independent per
            // surface, mirroring invoice_terms / label_terms. Defaults reproduce
            // the previously hardcoded literals exactly (the label variant kept
            // its trailing colon). An empty saved value falls back to the
            // default so a print never shows a blank heading.
            'invoice_terms_heading' => 'শর্তাবলী',
            'label_terms_heading' => 'শর্তাবলী:',
            'block_title' => 'আপনার জন্য বিশেষ কুপন',
            'intro_text' => '',
            'phone_restriction_text' => 'এই কুপনটি শুধুমাত্র আপনার মোবাইল নম্বর দিয়ে পরবর্তী অর্ডারে ব্যবহারযোগ্য।',
            'footer_text' => '',
            // Bold heading printed above the coupon body text. Pulled out of the
            // free-text template so it can be styled and edited on its own,
            // mirroring invoice_terms_heading / label_terms_heading. Default
            // reproduces the previously hardcoded first line of defaultTemplate().
            'template_heading' => $this->couponHeadingDefault(),
            'template' => $this->defaultTemplate(),
        ];
    }

    public function all(): array
    {
        return collect($this->defaults())
            ->mapWithKeys(fn ($default, $key) => [$key => $this->get($key, $default)])
            ->all();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = setting(self::PREFIX . $key);

        if ($value === null) {
            return $default;
        }

        if ($value === '') {
            return in_array($key, ['invoice_terms', 'label_terms'], true) ? '' : $default;
        }

        if ($key === 'template' && is_string($value) && preg_match('/\?{3,}/', $value)) {
            return $default;
        }

        if ($key === 'website_url' && is_string($value)) {
            return $this->normalizeWebsiteUrl($value);
        }

        if (is_array($default)) {
            return is_array($value) ? $value : (json_decode((string) $value, true) ?: []);
        }

        return $value;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function allowedCouponIds(): array
    {
        return array_values(array_filter(array_map('intval', (array) $this->get('allowed_coupon_ids', []))));
    }

    public function isCouponRestricted(int|string|null $couponId): bool
    {
        if (! $this->bool('enabled', true)) {
            return false;
        }

        return $couponId && in_array((int) $couponId, $this->allowedCouponIds(), true);
    }

    public function shouldShowForContext(string $context): bool
    {
        return match ($context) {
            'invoice' => $this->bool('show_coupon_on_invoice_print', true),
            'label' => $this->bool('show_coupon_on_label_print', true),
            'bulk_invoice' => $this->bool('show_coupon_on_bulk_invoice_print', true),
            'bulk_label' => $this->bool('show_coupon_on_bulk_label_print', true),
            default => false,
        };
    }

    public function save(array $data): void
    {
        $payload = [];

        foreach ($this->defaults() as $key => $default) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];

            if ($key === 'website_url' && is_string($value)) {
                $value = $this->normalizeWebsiteUrl($value);
            }

            $payload[self::PREFIX . $key] = is_array($value) ? json_encode(array_values($value)) : $value;
        }

        setting()->set($payload)->save();
    }

    /**
     * Strip any http:// or https:// scheme (and trailing slash) so the coupon
     * website always resolves bare, e.g. "hafsamart.com". Applied on both read
     * and write so a value stored with a scheme still renders clean.
     */
    public function normalizeWebsiteUrl(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('#^https?://#i', '', $value) ?? $value;

        return rtrim($value, '/');
    }

    /**
     * Canonical (NFC) default for the standalone coupon heading. Normalising
     * keeps it byte-comparable with the heading line stored inside templates
     * saved before the heading was split into its own field.
     */
    public function couponHeadingDefault(): string
    {
        $heading = 'আপনার জন্য বিশেষ ছাড়!';

        if (! class_exists(\Normalizer::class)) {
            return $heading;
        }

        return \Normalizer::normalize($heading, \Normalizer::FORM_C) ?: $heading;
    }

    public function defaultTemplate(): string
    {
        return "যদি আপনি একই মোবাইল নম্বর দিয়ে {validity_days} দিনের মধ্যে আবার অর্ডার করেন,\nতাহলে আপনি পাবেন একটি বিশেষ ছাড়!\n\nঅর্ডার করতে ভিজিট করুন: {website_url}";
    }
}
