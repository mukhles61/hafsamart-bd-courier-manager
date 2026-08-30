@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::coupons.partials.styles')
    <div class="bdcm-coupon-page">
        <div class="bdcm-coupon-header">
            <h1 class="bdcm-coupon-title">Coupon Settings</h1>
        </div>

        <form method="POST" action="{{ route('steadfast.coupons.settings.update') }}">
            @csrf
            <div class="bdcm-coupon-card">
                <h3>General</h3>
                <div class="bdcm-coupon-grid">
                    @foreach([
                        'enabled' => 'Enable Buyer-wise Print Coupon',
                        'default_add_coupon_on_print' => 'Default Add Coupon on Print',
                        'allow_print_without_coupon' => 'Allow Print Without Coupon',
                        'prevent_duplicate_coupon_for_same_order' => 'Prevent Duplicate Coupon for Same Order',
                        'allow_manual_reassign_coupon' => 'Allow Manual Reassign Coupon',
                        'allow_override_at_print_time' => 'Allow Override at Print Time',
                        'show_coupon_on_invoice_print' => 'Show Coupon on Invoice Print',
                        'show_coupon_on_label_print' => 'Show Coupon on Label Print',
                        'show_coupon_on_bulk_invoice_print' => 'Show Coupon on Bulk Invoice Print',
                        'show_coupon_on_bulk_label_print' => 'Show Coupon on Bulk Label Print',
                        'show_coupon_code_on_print' => 'Show Coupon Code on Print',
                        'show_coupon_invoice_print_popup' => 'Show Coupon Popup on Invoice Print',
                        'show_coupon_label_print_popup' => 'Show Coupon Popup on Label Print',
                        'show_minimum_order_in_print_text' => 'Show Minimum Order in Print Text',
                        'auto_apply_buyer_discount_by_phone' => 'Auto Apply Buyer Discount by Phone',
                        'default_add_coupon_on_bulk_print' => 'Default Add Coupon on Bulk Print',
                        'continue_printing_on_coupon_failure' => 'Continue Printing When Assignment Fails',
                    ] as $key => $label)
                        <label class="bdcm-coupon-check">
                            <input type="hidden" name="{{ $key }}" value="0">
                            <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $settings[$key]))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                    <div class="bdcm-coupon-field">
                        <label>Maximum Custom Usage Limit</label>
                        <input type="number" name="maximum_custom_usage_limit" min="1" value="{{ old('maximum_custom_usage_limit', $settings['maximum_custom_usage_limit']) }}">
                    </div>
                </div>
            </div>

            <div class="bdcm-coupon-card">
                <h3>Existing Botble Coupon Selection</h3>
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field">
                        <label>Allowed Existing Botble Coupons</label>
                        <select name="allowed_coupon_ids[]" multiple size="8">
                            @foreach($coupons as $coupon)
                                <option value="{{ $coupon->id }}" @selected(in_array($coupon->id, (array) $settings['allowed_coupon_ids']))>{{ $coupon->code }} - {{ $coupon->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Default Existing Botble Coupon</label>
                        <select name="default_coupon_id">
                            <option value="">Select coupon</option>
                            @foreach($coupons as $coupon)
                                <option value="{{ $coupon->id }}" @selected((string) $settings['default_coupon_id'] === (string) $coupon->id)>{{ $coupon->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>প্রিন্ট মডালে ডিফল্ট প্রিসেট</label>
                        <select name="default_preset_id">
                            <option value="">Select preset</option>
                            @foreach($presets as $preset)
                                <option value="{{ $preset->id }}" @selected((string) $settings['default_preset_id'] === (string) $preset->id)>{{ $preset->name }}</option>
                            @endforeach
                        </select>
                        <small style="display:block;color:#6b7280;margin-top:4px;">Print Coupon মডাল খুললে এই প্রিসেট auto-select হবে</small>
                    </div>
                </div>
            </div>

            <div class="bdcm-coupon-card">
                <h3>Assignment Defaults</h3>
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field">
                        <label>Default Usage For Buyer</label>
                        <select name="default_usage_type">
                            <option value="1" @selected($settings['default_usage_type'] === '1')>1 Time</option>
                            <option value="2" @selected($settings['default_usage_type'] === '2')>2 Times</option>
                            <option value="custom" @selected($settings['default_usage_type'] === 'custom')>Custom Times</option>
                        </select>
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Default Custom Usage Limit</label>
                        <input type="number" name="default_custom_usage_limit" min="1" value="{{ old('default_custom_usage_limit', $settings['default_custom_usage_limit']) }}">
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Default Buyer Offer Validity Days</label>
                        <input type="number" name="default_validity_days" min="1" value="{{ old('default_validity_days', $settings['default_validity_days']) }}">
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Default Bulk Duplicate Rule</label>
                        <select name="default_bulk_duplicate_rule">
                            <option value="use_existing" @selected($settings['default_bulk_duplicate_rule'] === 'use_existing')>Use existing coupon if already assigned</option>
                            <option value="skip" @selected($settings['default_bulk_duplicate_rule'] === 'skip')>Skip coupon for already assigned orders</option>
                            <option value="cancel_existing" @selected($settings['default_bulk_duplicate_rule'] === 'cancel_existing')>Cancel existing and assign new coupon</option>
                        </select>
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Multiple Active Offers Handling</label>
                        <select name="multiple_active_offers_handling">
                            <option value="best_eligible" @selected($settings['multiple_active_offers_handling'] === 'best_eligible')>Auto apply best eligible discount</option>
                            <option value="customer_choose" @selected($settings['multiple_active_offers_handling'] === 'customer_choose')>Let customer choose</option>
                        </select>
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Shop Name</label>
                        <input name="shop_name" value="{{ old('shop_name', $settings['shop_name']) }}">
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Website URL</label>
                        <input name="website_url" value="{{ old('website_url', $settings['website_url']) }}">
                    </div>
                </div>
            </div>

            <div class="bdcm-coupon-card">
                <h3>Print Branding</h3>
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field">
                        <label>Print Brand Name</label>
                        <input name="print_brand_name" value="{{ old('print_brand_name', $settings['print_brand_name']) }}">
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Print Website URL</label>
                        <input name="print_website_url" value="{{ old('print_website_url', $settings['print_website_url']) }}">
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Print Phone</label>
                        <input name="print_phone" value="{{ old('print_phone', $settings['print_phone']) }}">
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Print Address</label>
                        <input name="print_address" value="{{ old('print_address', $settings['print_address']) }}">
                    </div>
                    <label class="bdcm-coupon-check">
                        <input type="hidden" name="show_invoice_logo" value="0">
                        <input type="checkbox" name="show_invoice_logo" value="1" @checked(old('show_invoice_logo', $settings['show_invoice_logo']))>
                        <span>Show Invoice Logo/Icon</span>
                    </label>
                    <label class="bdcm-coupon-check">
                        <input type="hidden" name="show_label_icons" value="0">
                        <input type="checkbox" name="show_label_icons" value="1" @checked(old('show_label_icons', $settings['show_label_icons']))>
                        <span>Show Label Icons</span>
                    </label>
                    <label class="bdcm-coupon-check">
                        <input type="hidden" name="show_invoice_courier_summary" value="0">
                        <input type="checkbox" name="show_invoice_courier_summary" value="1" @checked(old('show_invoice_courier_summary', $settings['show_invoice_courier_summary']))>
                        <span>Show Courier Summary on Invoice</span>
                    </label>
                    <label class="bdcm-coupon-check">
                        <input type="hidden" name="show_label_courier_summary" value="0">
                        <input type="checkbox" name="show_label_courier_summary" value="1" @checked(old('show_label_courier_summary', $settings['show_label_courier_summary']))>
                        <span>Show Courier Summary on Label</span>
                    </label>
                    <div class="bdcm-coupon-field">
                        <label>Invoice Header Logo/Icon</label>
                        <x-core::form.image
                            :allow-thumb="true"
                            name="invoice_header_logo"
                            :value="old('invoice_header_logo', $settings['invoice_header_logo'])"
                            action="select-image"
                        />
                    </div>
                    <div class="bdcm-coupon-field">
                        <label>Label Header Icon</label>
                        <x-core::form.image
                            :allow-thumb="true"
                            name="label_header_icon"
                            :value="old('label_header_icon', $settings['label_header_icon'])"
                            action="select-image"
                        />
                    </div>
                </div>
            </div>

            <div class="bdcm-coupon-card">
                <h3>Bangla Print Text</h3>
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Coupon Heading</label>
                        <input type="text" name="template_heading"
                               value="{{ old('template_heading', $settings['template_heading']) }}"
                               placeholder="আপনার জন্য বিশেষ ছাড়!">
                        <small class="text-muted">Bold heading printed above the coupon text. Leave blank for the default (আপনার জন্য বিশেষ ছাড়!).</small>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Bangla Coupon Print Template</label>
                        <p class="text-muted">
                            Use this template to control the full coupon text printed at the bottom of invoice/label.
                            Coupon code is hidden from customer print by default. Turn on "Show Coupon Code on Print"
                            if you want to print the actual Botble coupon code.
                        </p>
                        <textarea name="template" id="bdcmCouponTemplate">{{ old('template', $settings['template']) }}</textarea>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Available Variables</label>
                        <div class="bdcm-coupon-preview">
                            {customer_name} {customer_phone} {coupon_code} {discount_text} {coupon_scope}
                            {applicable_products} {applicable_categories} {usage_limit_text} {validity_days}
                            {valid_until} {minimum_order_amount} {shop_name} {website_url} {order_id}
                        </div>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Template Preview</label>
                        <div class="bdcm-coupon-preview" id="bdcmCouponPreview">{!! $preview !!}</div>
                    </div>
                </div>
            </div>

            <div class="bdcm-coupon-card">
                <h3>Terms & Conditions</h3>
                <div class="bdcm-coupon-grid">
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Invoice Paper Size</label>
                        <select name="invoice_paper_size">
                            <option value="a4" @selected(old('invoice_paper_size', $settings['invoice_paper_size']) === 'a4')>A4</option>
                            <option value="a5" @selected(old('invoice_paper_size', $settings['invoice_paper_size']) === 'a5')>A5</option>
                        </select>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Label Paper Size</label>
                        <select name="label_paper_size">
                            <option value="100x150" @selected(old('label_paper_size', $settings['label_paper_size']) === '100x150')>100x150 mm (4x6 inch)</option>
                            <option value="a6" @selected(old('label_paper_size', $settings['label_paper_size']) === 'a6')>A6 (105x148 mm)</option>
                            <option value="80x120" @selected(old('label_paper_size', $settings['label_paper_size']) === '80x120')>80x120 mm</option>
                        </select>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Invoice Terms & Conditions</label>
                        <label class="bdcm-coupon-check">
                            <input type="hidden" name="show_invoice_terms_on_print" value="0">
                            <input type="checkbox" name="show_invoice_terms_on_print" value="1" @checked(old('show_invoice_terms_on_print', $settings['show_invoice_terms_on_print']))>
                            <span>Show on Invoice Print</span>
                        </label>
                        <input type="text" name="invoice_terms_heading"
                               value="{{ old('invoice_terms_heading', $settings['invoice_terms_heading']) }}"
                               placeholder="শর্তাবলী" style="margin-bottom:6px;">
                        <small class="text-muted">Heading shown above the invoice terms. Leave blank for the default (শর্তাবলী).</small>
                        <textarea name="invoice_terms" rows="5">{{ old('invoice_terms', $settings['invoice_terms']) }}</textarea>
                    </div>
                    <div class="bdcm-coupon-field" style="grid-column:1 / -1;">
                        <label>Label Terms & Conditions</label>
                        <label class="bdcm-coupon-check">
                            <input type="hidden" name="show_label_terms_on_print" value="0">
                            <input type="checkbox" name="show_label_terms_on_print" value="1" @checked(old('show_label_terms_on_print', $settings['show_label_terms_on_print']))>
                            <span>Show on Label Print</span>
                        </label>
                        <input type="text" name="label_terms_heading"
                               value="{{ old('label_terms_heading', $settings['label_terms_heading']) }}"
                               placeholder="শর্তাবলী:" style="margin-bottom:6px;">
                        <small class="text-muted">Heading shown above the label terms. Leave blank for the default (শর্তাবলী:).</small>
                        <textarea name="label_terms" rows="3">{{ old('label_terms', $settings['label_terms']) }}</textarea>
                    </div>
                </div>
            </div>

            <button class="btn btn-primary" type="submit">Save Settings</button>
        </form>
    </div>
    <script>
        (function () {
            var sample = @json(app(\Khairulkabir\Steadfast\Services\Coupons\BuyerCouponPrintRenderer::class)->sampleVariables());
            var HEADING_DEFAULT = @json('আপনার জন্য বিশেষ ছাড়!');
            var BOX_KEYS = ['{validity_days}', '{discount_text}'];
            var URL_KEYS = ['{website_url}'];
            var textarea = document.getElementById('bdcmCouponTemplate');
            var headingInput = document.querySelector('input[name="template_heading"]');
            var preview = document.getElementById('bdcmCouponPreview');
            var showCode = document.querySelector('input[name="show_coupon_code_on_print"][type="checkbox"]');
            var showMinimumOrder = document.querySelector('input[name="show_minimum_order_in_print_text"][type="checkbox"]');
            function esc(value) {
                return String(value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }
            function cleanCouponCode(text) {
                if (showCode && showCode.checked) {
                    return text;
                }
                return text
                    .split(/\r?\n/)
                    .filter(function (line) {
                        return !/\{coupon_code\}|Coupon\s*Code|কুপন\s*কোড|অফার\s*কোড/i.test(line);
                    })
                    .join('\n')
                    .replace(new RegExp(sample['{coupon_code}'], 'g'), '')
                    .replace(/\n{3,}/g, '\n\n')
                    .trim();
            }
            function nfc(value) {
                return String(value).normalize ? String(value).normalize('NFC') : String(value);
            }
            function stripLeadingHeadingLine(text, heading) {
                var lines = text.split(/\r?\n/);
                var i = 0;
                while (i < lines.length && lines[i].trim() === '') { i++; }
                if (i < lines.length) {
                    var first = nfc(lines[i].trim());
                    if (first === nfc((heading || '').trim()) || first === nfc(HEADING_DEFAULT)) {
                        lines.splice(i, 1);
                        if (i < lines.length && lines[i].trim() === '') { lines.splice(i, 1); }
                    }
                }
                return lines.join('\n');
            }
            function render() {
                var heading = (headingInput && headingInput.value.trim()) || HEADING_DEFAULT;
                var text = cleanCouponCode(textarea.value);
                if (!showMinimumOrder || !showMinimumOrder.checked) {
                    text = text
                        .split(/\r?\n/)
                        .filter(function (line) { return line.indexOf('{minimum_order_amount}') === -1; })
                        .join('\n');
                }
                text = stripLeadingHeadingLine(text, heading).trim();
                var html = esc(text);
                Object.keys(sample).forEach(function (key) {
                    if (key.charAt(0) !== '{') { return; }
                    var value = sample[key];
                    var safe = esc(value);
                    var replacement;
                    if (value === '' || value == null) {
                        replacement = '';
                    } else if (BOX_KEYS.indexOf(key) !== -1) {
                        replacement = '<span class="bdcm-coupon-hl-box">' + safe + '</span>';
                    } else if (URL_KEYS.indexOf(key) !== -1) {
                        replacement = '<span class="bdcm-coupon-hl-url">' + safe + '</span>';
                    } else {
                        replacement = safe;
                    }
                    html = html.split(key).join(replacement);
                });
                if (!showCode || !showCode.checked) {
                    html = html.replace(new RegExp(sample['{coupon_code}'], 'g'), '');
                }
                html = html.replace(/\n{3,}/g, '\n\n').replace(/^\n+|\n+$/g, '').replace(/\n/g, '<br>');
                var headingHtml = heading ? '<div class="bdcm-print-coupon-heading">' + esc(heading) + '</div>' : '';
                preview.innerHTML = headingHtml + html;
            }
            textarea && textarea.addEventListener('input', render);
            headingInput && headingInput.addEventListener('input', render);
            showCode && showCode.addEventListener('change', render);
            showMinimumOrder && showMinimumOrder.addEventListener('change', render);
        })();
    </script>
@endsection
