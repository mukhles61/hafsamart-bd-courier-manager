@php
    $shopName = $config->tracking_shop_name ?: $config->business_name ?: 'Hafsa Mart';
@endphp
@push('header')
    <title>@yield('title', 'Track Order') - {{ $shopName }}</title>
@endpush

<style>
        .bdcm-public-tracking {
            --bdcm-blue: #206bc4;
            --bdcm-blue-dark: #1553a3;
            --bdcm-bg: #f6f8fb;
            --bdcm-border: #dbe4f0;
            --bdcm-text: #10203f;
            --bdcm-muted: #637491;
            --bdcm-card: #ffffff;
            margin: 0;
            padding: 42px 0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: var(--bdcm-text);
            background: radial-gradient(circle at top left, #eef5ff 0, transparent 34rem), var(--bdcm-bg);
        }
        .bdcm-public-tracking * { box-sizing: border-box; }
        .bdcm-public-tracking a { color: inherit; text-decoration: none; }
        .bdcm-track-nav {
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            padding: 0 clamp(18px, 5vw, 72px);
            background: rgba(255, 255, 255, .88);
            border-bottom: 1px solid rgba(219, 228, 240, .75);
            backdrop-filter: blur(14px);
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .bdcm-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 18px;
        }
        .bdcm-brand-mark {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-grid;
            place-items: center;
            color: #fff;
            background: linear-gradient(135deg, #2477e8, #1456c8);
            box-shadow: 0 12px 28px rgba(32, 107, 196, .25);
        }
        .bdcm-nav-links {
            display: flex;
            align-items: center;
            gap: 32px;
            font-size: 14px;
            font-weight: 600;
        }
        .bdcm-nav-links a {
            color: #1f2f4a;
            padding: 25px 0 22px;
            border-bottom: 2px solid transparent;
        }
        .bdcm-nav-links a.active {
            color: var(--bdcm-blue);
            border-color: var(--bdcm-blue);
        }
        .bdcm-shell {
            width: min(1180px, calc(100vw - 32px));
            margin: 0 auto;
        }
        .bdcm-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 330px;
            gap: 28px;
            align-items: start;
        }
        .bdcm-card {
            background: var(--bdcm-card);
            border: 1px solid var(--bdcm-border);
            border-radius: 14px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .06);
        }
        .bdcm-auth-card {
            display: grid;
            grid-template-columns: .9fr 1fr;
            gap: 34px;
            padding: 34px;
            min-height: 380px;
        }
        .bdcm-illustration {
            position: relative;
            min-height: 300px;
            border-radius: 12px;
            background: linear-gradient(180deg, #f5f9ff, #eaf2ff);
            overflow: hidden;
            display: grid;
            place-items: center;
        }
        .bdcm-illustration::before,
        .bdcm-illustration::after {
            content: "";
            position: absolute;
            border-radius: 999px;
            background: rgba(32, 107, 196, .08);
        }
        .bdcm-illustration::before { width: 190px; height: 190px; top: 22px; left: 20px; }
        .bdcm-illustration::after { width: 130px; height: 130px; right: -24px; bottom: 18px; }
        .bdcm-phone-art {
            position: relative;
            width: 126px;
            height: 214px;
            border: 6px solid #236fd6;
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 18px 44px rgba(32, 107, 196, .18);
            display: grid;
            place-items: center;
        }
        .bdcm-pin {
            width: 54px;
            height: 54px;
            border-radius: 50% 50% 50% 0;
            background: var(--bdcm-blue);
            transform: rotate(-45deg);
            display: grid;
            place-items: center;
        }
        .bdcm-pin span {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
        }
        .bdcm-truck {
            position: absolute;
            bottom: 42px;
            right: 56px;
            width: 120px;
            height: 64px;
            border-radius: 14px;
            background: #2d7ce7;
            box-shadow: 0 12px 22px rgba(32, 107, 196, .22);
        }
        .bdcm-truck::before {
            content: "";
            position: absolute;
            right: -34px;
            bottom: 0;
            border-bottom: 48px solid #1456c8;
            border-left: 34px solid transparent;
        }
        .bdcm-truck::after {
            content: "";
            position: absolute;
            left: 18px;
            bottom: -12px;
            width: 86px;
            height: 18px;
            border-radius: 999px;
            background: linear-gradient(90deg, #163860 0 20%, transparent 20% 65%, #163860 65% 85%, transparent 85%);
        }
        .bdcm-form-area {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .bdcm-icon-bubble {
            width: 66px;
            height: 66px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #edf4ff;
            color: var(--bdcm-blue);
            font-size: 30px;
            margin-bottom: 20px;
        }
        .bdcm-title {
            margin: 0;
            font-size: 30px;
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: 0;
        }
        .bdcm-subtitle {
            margin: 10px 0 28px;
            color: var(--bdcm-muted);
            font-size: 15px;
        }
        .bdcm-input {
            width: 100%;
            height: 54px;
            border: 1px solid var(--bdcm-border);
            border-radius: 9px;
            padding: 0 16px;
            font-size: 16px;
            color: var(--bdcm-text);
            background: #fff;
            outline: none;
        }
        .bdcm-input:focus {
            border-color: var(--bdcm-blue);
            box-shadow: 0 0 0 4px rgba(32, 107, 196, .12);
        }
        .bdcm-button {
            border: 0;
            min-height: 54px;
            border-radius: 9px;
            padding: 0 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            font-weight: 750;
            color: #fff;
            background: linear-gradient(135deg, #287cf2, #165ccf);
            box-shadow: 0 14px 26px rgba(32, 107, 196, .24);
        }
        .bdcm-button.secondary {
            color: var(--bdcm-blue);
            background: #fff;
            border: 1px solid #b8cff0;
            box-shadow: none;
        }
        .bdcm-note {
            margin-top: 24px;
            color: var(--bdcm-muted);
            display: flex;
            justify-content: center;
            gap: 8px;
            text-align: center;
            font-size: 13px;
        }
        .bdcm-alert {
            border-radius: 9px;
            padding: 12px 14px;
            margin-bottom: 18px;
            border: 1px solid #fecaca;
            background: #fff1f2;
            color: #b91c1c;
        }
        .bdcm-alert.success {
            border-color: #bbf7d0;
            background: #f0fdf4;
            color: #15803d;
        }
        .bdcm-otp-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin: 26px 0 20px;
        }
        .bdcm-otp-box {
            height: 64px;
            text-align: center;
            font-size: 26px;
            font-weight: 800;
        }
        .bdcm-phone-pill {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 8px 14px;
            border-radius: 999px;
            background: #eef4ff;
            font-weight: 800;
            margin-top: 8px;
        }
        .bdcm-link-button {
            border: 0;
            background: transparent;
            color: var(--bdcm-blue);
            font-weight: 700;
            cursor: pointer;
        }
        .bdcm-orders-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: end;
            margin-bottom: 22px;
        }
        .bdcm-order-list {
            display: grid;
            gap: 12px;
        }
        .bdcm-order-card {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) 150px 150px 38px;
            gap: 18px;
            align-items: center;
            padding: 16px;
            border-radius: 12px;
        }
        .bdcm-package-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: #eef4ff;
            color: var(--bdcm-blue);
            font-weight: 800;
        }
        .bdcm-small-muted { color: var(--bdcm-muted); font-size: 13px; }
        .bdcm-order-title { font-weight: 800; margin-bottom: 4px; }
        .bdcm-courier-logo-text { font-weight: 900; color: #dc2626; }
        .bdcm-status {
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
        .bdcm-open {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            color: var(--bdcm-blue);
            background: #f0f6ff;
            font-weight: 900;
        }
        .bdcm-side {
            display: grid;
            gap: 18px;
        }
        .bdcm-side-card {
            padding: 24px;
        }
        .bdcm-side-title {
            margin: 0 0 18px;
            font-size: 18px;
            font-weight: 800;
        }
        .bdcm-step-list {
            display: grid;
            gap: 18px;
        }
        .bdcm-step {
            display: grid;
            grid-template-columns: 28px 1fr;
            gap: 12px;
        }
        .bdcm-step-no {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--bdcm-blue);
            font-size: 12px;
            font-weight: 800;
        }
        .bdcm-check-list {
            display: grid;
            gap: 13px;
        }
        .bdcm-check-list div {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .bdcm-check {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--bdcm-blue);
            font-size: 12px;
            flex: 0 0 auto;
        }
        .bdcm-detail-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 18px;
        }
        .bdcm-panel { padding: 24px; }
        .bdcm-status-head {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 24px;
            align-items: start;
        }
        .bdcm-current-status {
            font-size: 28px;
            font-weight: 900;
            margin-top: 4px;
        }
        .bdcm-copy {
            border: 0;
            background: #eef4ff;
            color: var(--bdcm-blue);
            border-radius: 8px;
            padding: 6px 8px;
            cursor: pointer;
        }
        .bdcm-progress {
            margin-top: 34px;
            position: relative;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
        }
        .bdcm-progress::before {
            content: "";
            position: absolute;
            left: 8%;
            right: 8%;
            top: 18px;
            height: 4px;
            border-radius: 999px;
            background: #dbe4f0;
        }
        .bdcm-progress-fill {
            position: absolute;
            left: 8%;
            top: 18px;
            height: 4px;
            border-radius: 999px;
            background: #16a34a;
            width: var(--progress);
            max-width: 84%;
        }
        .bdcm-progress-step {
            position: relative;
            text-align: center;
            z-index: 1;
        }
        .bdcm-progress-dot {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            margin: 0 auto 10px;
            border-radius: 999px;
            color: #fff;
            background: #cbd5e1;
        }
        .bdcm-progress-step.done .bdcm-progress-dot { background: #16a34a; }
        .bdcm-progress-label { font-weight: 800; font-size: 13px; }
        .bdcm-timeline {
            display: grid;
            gap: 0;
        }
        .bdcm-timeline-row {
            display: grid;
            grid-template-columns: 38px 1fr auto;
            gap: 14px;
            padding: 18px 0;
            border-bottom: 1px solid #e6edf7;
        }
        .bdcm-timeline-row:last-child { border-bottom: 0; }
        .bdcm-timeline-icon {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 999px;
            background: #dcfce7;
            color: #16a34a;
            font-weight: 900;
        }
        .bdcm-details-list {
            display: grid;
            gap: 13px;
        }
        .bdcm-detail-item {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eef2f7;
            font-size: 14px;
        }
        .bdcm-detail-item span:first-child { color: var(--bdcm-muted); }
        .bdcm-detail-item strong { text-align: right; }
        @media (max-width: 980px) {
            .bdcm-grid, .bdcm-detail-grid { grid-template-columns: 1fr; }
            .bdcm-auth-card { grid-template-columns: 1fr; }
            .bdcm-illustration { min-height: 240px; }
            .bdcm-order-card { grid-template-columns: 38px 1fr 110px 110px 30px; gap: 12px; }
        }
        @media (max-width: 680px) {
            .bdcm-track-nav { height: auto; padding: 14px 18px; align-items: flex-start; }
            .bdcm-nav-links { gap: 14px; font-size: 12px; flex-wrap: wrap; justify-content: flex-end; }
            .bdcm-shell { margin: 24px auto; width: min(100% - 24px, 1180px); }
            .bdcm-auth-card, .bdcm-panel, .bdcm-side-card { padding: 18px; }
            .bdcm-title { font-size: 24px; }
            .bdcm-order-card { grid-template-columns: 38px 1fr 30px; }
            .bdcm-order-card .bdcm-courier-logo-text, .bdcm-order-card .bdcm-status { grid-column: 2; justify-self: start; }
            .bdcm-status-head { grid-template-columns: 1fr; }
            .bdcm-progress { overflow-x: auto; grid-template-columns: repeat(5, 120px); padding-bottom: 8px; }
            .bdcm-timeline-row { grid-template-columns: 34px 1fr; }
            .bdcm-timeline-row .bdcm-small-muted { grid-column: 2; }
        }
</style>

<section class="bdcm-public-tracking">
    <main class="bdcm-shell">
        @yield('content')
    </main>
</section>

@yield('scripts')
