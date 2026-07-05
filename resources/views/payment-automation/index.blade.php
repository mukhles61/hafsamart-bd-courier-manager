@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bd-courier-manager-page.bdcm-page { display: grid; gap: 18px; }
        .bd-courier-manager-page .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bd-courier-manager-page .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bd-courier-manager-page .bdcm-subtitle { margin-top: 6px; color: #64748b; max-width: 820px; }
        .bd-courier-manager-page .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bd-courier-manager-page .bdcm-card-body { padding: 18px; }
        .bd-courier-manager-page .bdcm-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .bd-courier-manager-page .bdcm-setting { border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .bd-courier-manager-page .bdcm-setting strong { display: block; color: #0f172a; margin-bottom: 4px; }
        .bd-courier-manager-page .bdcm-muted { color: #64748b; }
        .bd-courier-manager-page .bdcm-readonly { background: #f8fafc; border: 1px solid #dbe3ef; border-radius: 6px; padding: 10px 12px; font-weight: 700; color: #0f172a; }
        .bd-courier-manager-page .bdcm-help { border-left: 4px solid #2563eb; background: #eff6ff; padding: 12px 14px; border-radius: 6px; color: #1e3a8a; }
        .bd-courier-manager-page .bdcm-warning { border-left: 4px solid #dc2626; background: #fef2f2; padding: 12px 14px; border-radius: 6px; color: #991b1b; }
        @media (max-width: 767px) { .bd-courier-manager-page .bdcm-header, .bd-courier-manager-page .bdcm-grid { display: grid; grid-template-columns: 1fr; } .bd-courier-manager-page .btn { width: 100%; } }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">Payment Automation</h1>
                <div class="bdcm-subtitle">Auto-confirm Botble order payments when trusted courier status updates reach Delivered.</div>
            </div>
            <a class="btn btn-secondary" href="{{ route('steadfast.payment-logs.index') }}">Payment Logs</a>
        </div>

        <form method="POST" action="{{ route('steadfast.payment-automation.update') }}" class="bdcm-card">
            @csrf
            <div class="bdcm-card-body bdcm-page">
                <div class="bdcm-help">When enabled, COD order payment will be automatically marked as confirmed when the courier status becomes Delivered. This can trigger existing Facebook/Google Purchase tracking if your site sends Purchase on payment confirmation.</div>
                <div class="bdcm-warning">Use only if your courier Delivered status is reliable. Returned, cancelled, failed, on hold, or partial delivered statuses will not confirm payment.</div>

                <div class="bdcm-grid">
                    <label class="bdcm-setting">
                        <input type="hidden" name="auto_payment_confirm_on_delivered_enabled" value="0">
                        <input type="checkbox" name="auto_payment_confirm_on_delivered_enabled" value="1" @checked(old('auto_payment_confirm_on_delivered_enabled', (bool) $config->auto_payment_confirm_on_delivered_enabled))>
                        <span>
                            <strong>Auto Confirm Payment on Delivered</strong>
                            <span class="bdcm-muted">Default off. Uses Botble normal payment confirmation flow.</span>
                        </span>
                    </label>

                    <label class="bdcm-setting">
                        <input type="hidden" name="auto_payment_confirm_cod_only" value="0">
                        <input type="checkbox" name="auto_payment_confirm_cod_only" value="1" @checked(old('auto_payment_confirm_cod_only', $config->auto_payment_confirm_cod_only ?? true))>
                        <span>
                            <strong>COD Orders Only</strong>
                            <span class="bdcm-muted">Default on. Non-COD payments are skipped while enabled.</span>
                        </span>
                    </label>

                    <label class="bdcm-setting">
                        <input type="hidden" name="auto_shipment_on_delivered" value="0">
                        <input type="checkbox" name="auto_shipment_on_delivered" value="1" @checked(old('auto_shipment_on_delivered', (bool) ($config->auto_shipment_on_delivered ?? false)))>
                        <span>
                            <strong>Auto Mark Shipment Delivered</strong>
                            <span class="bdcm-muted">কুরিয়ার Delivered হলে স্বয়ংক্রিয়ভাবে Botble Shipment Delivered করুন। Order-ও Completed হবে (Botble-এর স্বাভাবিক ফ্লো)।</span>
                        </span>
                    </label>
                </div>

                <div class="bdcm-card" style="box-shadow:none;">
                    <div class="bdcm-card-body">
                        <label class="form-label" style="font-weight:700;">
                            বাতিলের কারণ (কাস্টম)
                        </label>
                        <p class="bdcm-muted" style="font-size:13px;">
                            প্রতিটি কারণ আলাদা লাইনে লিখুন।
                            "অন্যান্য" অপশন সবসময় থাকবে।
                            এই কারণগুলো অর্ডার বাতিলের সময় "other" হিসেবে সাবমিট হবে।
                        </p>
                        <textarea name="custom_cancel_reasons"
                                  class="form-control" rows="6"
                                  placeholder="ফোন বন্ধ&#10;ঠিকানা ভুল&#10;পণ্য নেই&#10;প্রতারক বায়ার">{{ old('custom_cancel_reasons', $config->custom_cancel_reasons ?? '') }}</textarea>
                        <div class="form-hint mt-1">প্রতিটি কারণ নতুন লাইনে লিখুন</div>
                    </div>
                </div>

                <div>
                    <label class="form-label">Trigger Status</label>
                    <div class="bdcm-readonly">Delivered only</div>
                    <input type="hidden" name="auto_payment_confirm_statuses" value="delivered">
                </div>

                <div>
                    <button class="btn btn-primary" type="submit">Save Payment Automation Settings</button>
                </div>
            </div>
        </form>
    </div>
@endsection
