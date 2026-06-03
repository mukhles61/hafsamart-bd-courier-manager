@php
    Theme::layout('full-width');
    Theme::set('pageTitle', 'Track Your Order');
    \Botble\SeoHelper\Facades\SeoHelper::setTitle('Track Your Order - Hafsa Mart Official');
@endphp
<style>
    .bdcm-public-tracking {
        --bdcm-blue: var(--tp-theme-primary, #206bc4);
        --bdcm-blue-dark: var(--tp-common-black, #010f1c);
        --bdcm-bg: transparent;
        --bdcm-border: var(--tp-border-primary, #e0e2e3);
        --bdcm-text: var(--tp-heading-primary, #010f1c);
        --bdcm-muted: var(--tp-text-body, #55585b);
        --bdcm-green: #16a34a;
        --bdcm-red: #dc2626;
        --bdcm-orange: #f97316;
        --bdcm-card: var(--tp-common-white, #ffffff);
        width: 100%;
        overflow-x: hidden;
        color: var(--bdcm-text);
        background: var(--bdcm-bg);
        font-family: inherit;
    }

    .bdcm-public-tracking * { box-sizing: border-box; min-width: 0; }
    .bdcm-public-tracking a { color: inherit; text-decoration: none; }
    .bdcm-shell { width: min(100%, 980px); margin: 0 auto; }
    .bdcm-card {
        background: var(--bdcm-card);
        border: 1px solid var(--bdcm-border);
        border-radius: 14px;
        box-shadow: 0 16px 38px rgba(15, 23, 42, .06);
    }

    .bdcm-auth-card {
        display: grid;
        gap: 20px;
        padding: 20px;
        max-width: 760px;
        margin: 0 auto;
    }

    .bdcm-illustration {
        min-height: 170px;
        border-radius: 12px;
        background: linear-gradient(180deg, rgba(9, 137, 255, .08), rgba(9, 137, 255, .03));
        display: grid;
        place-items: center;
        position: relative;
        overflow: hidden;
    }

    .bdcm-illustration::before,
    .bdcm-illustration::after {
        content: "";
        position: absolute;
        border-radius: 999px;
        background: color-mix(in srgb, var(--bdcm-blue) 10%, transparent);
    }

    .bdcm-illustration::before { width: 150px; height: 150px; top: 16px; left: 16px; }
    .bdcm-illustration::after { width: 110px; height: 110px; right: -20px; bottom: 12px; }
    .bdcm-phone-art {
        position: relative;
        width: 92px;
        height: 150px;
        border: 5px solid var(--bdcm-blue);
        border-radius: 24px;
        background: #fff;
        box-shadow: 0 18px 38px rgba(32, 107, 196, .16);
        display: grid;
        place-items: center;
        z-index: 1;
    }

    .bdcm-pin {
        width: 42px;
        height: 42px;
        border-radius: 50% 50% 50% 0;
        background: var(--bdcm-blue);
        transform: rotate(-45deg);
        display: grid;
        place-items: center;
    }

    .bdcm-pin span { width: 14px; height: 14px; border-radius: 50%; background: #fff; }
    .bdcm-truck {
        position: absolute;
        bottom: 28px;
        right: 44px;
        width: 86px;
        height: 46px;
        border-radius: 12px;
        background: var(--bdcm-blue);
        box-shadow: 0 12px 22px rgba(32, 107, 196, .2);
        z-index: 1;
    }

    .bdcm-truck::before {
        content: "";
        position: absolute;
        right: -24px;
        bottom: 0;
        border-bottom: 35px solid var(--bdcm-blue-dark);
        border-left: 24px solid transparent;
    }

    .bdcm-form-area { display: grid; align-content: center; }
    .bdcm-title { margin: 0; font-size: 26px; line-height: 1.2; font-weight: 800; letter-spacing: 0; }
    .bdcm-subtitle { margin: 8px 0 22px; color: var(--bdcm-muted); font-size: 15px; line-height: 1.55; }
    .bdcm-input {
        width: 100%;
        min-height: 52px;
        border: 1px solid var(--bdcm-border);
        border-radius: 0;
        padding: 0 14px;
        font-size: 16px;
        color: var(--bdcm-text);
        background: #fff;
        outline: none;
    }

    .bdcm-input:focus { border-color: var(--bdcm-blue); box-shadow: 0 0 0 4px color-mix(in srgb, var(--bdcm-blue) 12%, transparent); }
    .bdcm-button {
        border: 0;
        min-height: 52px;
        border-radius: 0;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        font-weight: 750;
        color: #fff;
        background: var(--bdcm-blue);
        box-shadow: 0 12px 24px color-mix(in srgb, var(--bdcm-blue) 20%, transparent);
    }

    .bdcm-button:hover { background: var(--bdcm-blue-dark); }
    .bdcm-button.secondary {
        color: var(--bdcm-blue);
        background: #fff;
        border: 1px solid var(--bdcm-border);
        box-shadow: none;
    }

    .bdcm-button.full { width: 100%; }
    .bdcm-note { margin-top: 20px; color: var(--bdcm-muted); text-align: center; font-size: 13px; line-height: 1.55; }
    .bdcm-alert {
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 16px;
        border: 1px solid #fecaca;
        background: #fff1f2;
        color: #b91c1c;
    }

    .bdcm-alert.success { border-color: #bbf7d0; background: #f0fdf4; color: #15803d; }
    .bdcm-phone-pill {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        width: fit-content;
        padding: 8px 14px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--bdcm-blue) 9%, white);
        font-weight: 800;
        margin-bottom: 18px;
    }

    .bdcm-link-button { border: 0; background: transparent; color: var(--bdcm-blue); font-weight: 750; cursor: pointer; padding: 0; }
    .bdcm-otp-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 20px 0 16px; }
    .bdcm-otp-box { height: 60px; padding: 0; text-align: center; font-size: 24px; font-weight: 800; }
    .bdcm-small-muted { color: var(--bdcm-muted); font-size: 13px; line-height: 1.45; }

    .bdcm-page-head {
        display: grid;
        gap: 12px;
        margin-bottom: 18px;
    }

    .bdcm-order-list { display: grid; gap: 12px; }
    .bdcm-order-card {
        display: grid;
        gap: 12px;
        padding: 16px;
        border-radius: 12px;
    }

    .bdcm-order-top,
    .bdcm-order-meta,
    .bdcm-detail-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-start;
    }

    .bdcm-order-title { font-weight: 800; font-size: 16px; }
    .bdcm-courier-text { font-weight: 800; }
    .bdcm-order-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        min-width: 0;
    }

    .bdcm-public-tracking .bdcm-order-details-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0 14px;
        border: 1px solid var(--bdcm-blue);
        border-radius: 8px;
        color: #ffffff !important;
        background: var(--bdcm-blue);
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        white-space: nowrap;
        box-shadow: 0 8px 18px color-mix(in srgb, var(--bdcm-blue) 14%, transparent);
    }

    .bdcm-public-tracking .bdcm-order-details-btn:hover,
    .bdcm-public-tracking .bdcm-order-details-btn:focus,
    .bdcm-public-tracking .bdcm-order-details-btn:active {
        color: #ffffff !important;
        background: var(--bdcm-blue-dark);
        border-color: var(--bdcm-blue-dark);
    }

    .bdcm-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }

    .bdcm-status.green { color: #047857; background: #dcfce7; }
    .bdcm-status.orange { color: #c2410c; background: #ffedd5; }
    .bdcm-status.blue { color: #1d4ed8; background: #dbeafe; }
    .bdcm-status.red { color: #b91c1c; background: #fee2e2; }
    .bdcm-status.yellow { color: #a16207; background: #fef3c7; }
    .bdcm-status.gray { color: #475569; background: #e2e8f0; }
    .bdcm-empty { padding: 22px; text-align: center; }

    .bdcm-back { display: inline-flex; margin-bottom: 16px; color: var(--bdcm-blue); font-weight: 800; }
    .bdcm-stack { display: grid; gap: 14px; }
    .bdcm-panel { padding: 18px; }
    .bdcm-current-status { font-size: 28px; font-weight: 900; margin-top: 4px; }
    .bdcm-copy {
        border: 0;
        background: color-mix(in srgb, var(--bdcm-blue) 9%, white);
        color: var(--bdcm-blue);
        border-radius: 8px;
        padding: 6px 8px;
        cursor: pointer;
        font-weight: 750;
    }

    .bdcm-progress { display: grid; gap: 0; margin-top: 18px; }
    .bdcm-progress-step {
        display: grid;
        grid-template-columns: 34px 1fr;
        gap: 10px;
        position: relative;
        padding-bottom: 18px;
    }

    .bdcm-progress-step::before {
        content: "";
        position: absolute;
        left: 15px;
        top: 30px;
        bottom: 0;
        width: 2px;
        background: #dbe4f0;
    }

    .bdcm-progress-step:last-child { padding-bottom: 0; }
    .bdcm-progress-step:last-child::before { display: none; }
    .bdcm-progress-dot {
        width: 32px;
        height: 32px;
        display: grid;
        place-items: center;
        border-radius: 999px;
        color: #fff;
        background: #cbd5e1;
        font-weight: 900;
        z-index: 1;
    }

    .bdcm-progress-step.done .bdcm-progress-dot { background: var(--bdcm-green); }
    .bdcm-progress-label { font-weight: 800; }
    .bdcm-timeline { display: grid; gap: 0; }
    .bdcm-timeline-row {
        display: grid;
        grid-template-columns: 34px 1fr;
        gap: 12px;
        padding: 16px 0;
        border-bottom: 1px solid #e6edf7;
    }

    .bdcm-timeline-row:last-child { border-bottom: 0; }
    .bdcm-timeline-icon {
        width: 30px;
        height: 30px;
        display: grid;
        place-items: center;
        border-radius: 999px;
        background: #dcfce7;
        color: var(--bdcm-green);
        font-weight: 900;
    }

    .bdcm-section-title { margin: 0 0 14px; font-size: 18px; font-weight: 800; }
    .bdcm-details-list { display: grid; gap: 12px; }
    .bdcm-detail-row { padding-bottom: 12px; border-bottom: 1px solid #eef2f7; }
    .bdcm-detail-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .bdcm-detail-row span:first-child { color: var(--bdcm-muted); }
    .bdcm-detail-row strong { text-align: right; }
    .bdcm-product {
        display: grid;
        grid-template-columns: 52px minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #eef2f7;
    }

    .bdcm-product:last-child { border-bottom: 0; }
    .bdcm-product img {
        width: 52px;
        height: 52px;
        border-radius: 10px;
        object-fit: cover;
        background: #f1f5f9;
    }
    .bdcm-product a { color: var(--bdcm-blue); overflow-wrap: anywhere; }
    .bdcm-product > strong { white-space: nowrap; }

    .bdcm-invoice-total {
        border-top: 1px solid #e2e8f0;
        padding-top: 12px;
        margin-top: 4px;
    }

    @media (min-width: 768px) {
        .bdcm-auth-card { grid-template-columns: .85fr 1fr; padding: 34px; min-height: 380px; }
        .bdcm-auth-card.bdcm-otp-card { grid-template-columns: 1fr; max-width: 560px; }
        .bdcm-page-head { grid-template-columns: 1fr auto; align-items: end; }
        .bdcm-order-card { grid-template-columns: minmax(0, 1fr) 180px 150px auto; align-items: center; }
        .bdcm-order-top { display: block; }
        .bdcm-order-meta { display: block; }
        .bdcm-detail-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    }

    @media (max-width: 430px) {
        .bdcm-auth-card, .bdcm-panel { padding: 16px; }
        .bdcm-title { font-size: 24px; }
        .bdcm-illustration { min-height: 145px; }
        .bdcm-truck { right: 28px; }
        .bdcm-order-top, .bdcm-order-meta, .bdcm-detail-row { align-items: flex-start; }
        .bdcm-button { width: 100%; }
        .bdcm-order-actions { justify-content: stretch; }
        .bdcm-order-details-btn { width: 100%; min-height: 44px; }
        .bdcm-product { grid-template-columns: 44px minmax(0, 1fr); }
        .bdcm-product > strong { grid-column: 2; }
    }

    @media (max-width: 767px) {
        .bdcm-public-tracking { overflow-x: hidden; }
        .bdcm-detail-row { display: grid; grid-template-columns: 1fr; gap: 4px; }
        .bdcm-detail-row strong { text-align: left; overflow-wrap: anywhere; }
        .bdcm-product {
            grid-template-columns: 52px minmax(0, 1fr);
            align-items: start;
        }
        .bdcm-product > strong { grid-column: 2; justify-self: start; }
        .bdcm-product > strong { white-space: normal; }
        .bdcm-current-status { font-size: 23px; }
    }
</style>

<section class="tp-order-area bdcm-public-tracking pb-80 @if (! theme_option('theme_breadcrumb_enabled', true)) pt-100 @else pt-60 @endif">
    <div class="container">
        <main class="bdcm-shell">
            @yield('content')
        </main>
    </div>
</section>

@yield('scripts')
