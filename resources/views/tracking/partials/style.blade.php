<style>
    .bdcm-track {
        --bdcm-blue: #206bc4;
        --bdcm-blue-dark: #1553a3;
        --bdcm-bg: #f6f8fb;
        --bdcm-border: #dbe4f0;
        --bdcm-text: #10203f;
        --bdcm-muted: #64748b;
        --bdcm-card: #fff;
        color: var(--bdcm-text);
        font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        max-width: 100%;
        overflow-x: hidden;
    }

    .bdcm-track * { box-sizing: border-box; }
    .bdcm-track a { text-decoration: none; }
    .bdcm-track-shell { width: min(100%, 980px); max-width: 100%; min-width: 0; margin: 0 auto; }
    .bdcm-track-card {
        background: var(--bdcm-card);
        border: 1px solid var(--bdcm-border);
        border-radius: 14px;
        box-shadow: 0 16px 38px rgba(15, 23, 42, .06);
    }

    .bdcm-track-auth {
        display: grid;
        grid-template-columns: .85fr 1fr;
        gap: 22px;
        padding: 34px;
        max-width: 760px;
        margin: 0 auto;
    }

    .bdcm-track-art {
        min-height: 210px;
        border-radius: 12px;
        background: linear-gradient(180deg, #f5f9ff, #e9f2ff);
        display: grid;
        place-items: center;
        position: relative;
        overflow: hidden;
    }

    .bdcm-track-art::before,
    .bdcm-track-art::after {
        content: "";
        position: absolute;
        border-radius: 999px;
        background: rgba(32, 107, 196, .09);
    }

    .bdcm-track-art::before { width: 150px; height: 150px; top: 16px; left: 16px; }
    .bdcm-track-art::after { width: 110px; height: 110px; right: -20px; bottom: 12px; }
    .bdcm-track-phone {
        position: relative;
        width: 92px;
        height: 150px;
        border: 5px solid #236fd6;
        border-radius: 24px;
        background: #fff;
        box-shadow: 0 18px 38px rgba(32, 107, 196, .16);
        display: grid;
        place-items: center;
        z-index: 1;
    }

    .bdcm-track-pin {
        width: 42px;
        height: 42px;
        border-radius: 50% 50% 50% 0;
        background: var(--bdcm-blue);
        transform: rotate(-45deg);
        display: grid;
        place-items: center;
    }

    .bdcm-track-pin span { width: 14px; height: 14px; border-radius: 50%; background: #fff; }
    .bdcm-track-title { margin: 0; font-size: 28px; line-height: 1.2; font-weight: 800; letter-spacing: 0; }
    .bdcm-track-subtitle { margin: 8px 0 22px; color: var(--bdcm-muted); font-size: 15px; line-height: 1.55; }
    .bdcm-track-input {
        width: 100%;
        min-height: 52px;
        border: 1px solid var(--bdcm-border);
        border-radius: 10px;
        padding: 0 14px;
        font-size: 16px;
        color: var(--bdcm-text);
        background: #fff;
        outline: none;
    }

    .bdcm-track-input:focus { border-color: var(--bdcm-blue); box-shadow: 0 0 0 4px rgba(32, 107, 196, .12); }
    .bdcm-track-button {
        border: 0;
        min-height: 52px;
        border-radius: 10px;
        padding: 0 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        font-weight: 750;
        color: #fff;
        background: var(--bdcm-blue);
        box-shadow: 0 12px 24px rgba(32, 107, 196, .2);
    }

    .bdcm-track-button:hover { background: var(--bdcm-blue-dark); color: #fff; }
    .bdcm-track-button.secondary {
        color: var(--bdcm-blue);
        background: #fff;
        border: 1px solid #b8cff0;
        box-shadow: none;
    }

    .bdcm-track-note { margin-top: 16px; color: var(--bdcm-muted); text-align: center; font-size: 13px; line-height: 1.55; }
    .bdcm-track-head { display: grid; grid-template-columns: 1fr auto; align-items: end; gap: 14px; margin-bottom: 14px; }
    .bdcm-kpi-scroll {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 10px;
        overflow: visible;
        padding: 2px 0 14px;
        margin-bottom: 4px;
        max-width: 100%;
    }
    .bdcm-kpi {
        min-width: 0;
        min-height: 104px;
        border: 1px solid var(--bdcm-border);
        border-radius: 12px;
        background: #fff;
        padding: 12px;
        display: grid;
        gap: 7px;
        align-content: start;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }

    .bdcm-kpi:hover {
        border-color: #b9cceb;
        box-shadow: 0 12px 24px rgba(15, 23, 42, .06);
        transform: translateY(-1px);
    }

    .bdcm-kpi-icon {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: grid;
        place-items: center;
    }

    .bdcm-kpi-icon i { font-size: 15px; line-height: 1; }
    .bdcm-kpi-value { font-size: 24px; line-height: 1; font-weight: 900; }
    .bdcm-kpi-label { color: var(--bdcm-muted); font-size: 12px; line-height: 1.2; }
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

    .bdcm-tone-green, .bdcm-status.green { color: #047857; background: #dcfce7; }
    .bdcm-tone-orange, .bdcm-status.orange { color: #c2410c; background: #ffedd5; }
    .bdcm-tone-blue, .bdcm-status.blue { color: #1d4ed8; background: #dbeafe; }
    .bdcm-tone-red, .bdcm-status.red { color: #b91c1c; background: #fee2e2; }
    .bdcm-tone-yellow, .bdcm-status.yellow { color: #a16207; background: #fef3c7; }
    .bdcm-tone-purple, .bdcm-status.purple { color: #6d28d9; background: #ede9fe; }
    .bdcm-tone-gray, .bdcm-status.gray { color: #475569; background: #e2e8f0; }
    .bdcm-order-list { display: grid; gap: 12px; max-width: 100%; min-width: 0; }
    .bdcm-order-card {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(130px, .8fr) minmax(112px, .6fr) 28px;
        gap: 12px;
        align-items: center;
        padding: 16px;
        border-radius: 12px;
        color: var(--bdcm-text);
        min-width: 0;
    }

    .bdcm-order-card > span { min-width: 0; }
    .bdcm-order-title { display: block; font-weight: 800; font-size: 17px; color: var(--bdcm-text); }
    .bdcm-small-muted { color: var(--bdcm-muted); font-size: 13px; line-height: 1.45; }
    .bdcm-small-muted,
    .bdcm-courier-text { overflow-wrap: anywhere; }
    .bdcm-courier-text { font-weight: 800; color: var(--bdcm-text); }
    .bdcm-order-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        min-width: 0;
    }

    .bdcm-order-details-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0 14px;
        border: 1px solid var(--bdcm-blue);
        border-radius: 8px;
        color: #fff;
        background: var(--bdcm-blue);
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        white-space: nowrap;
        box-shadow: 0 8px 18px rgba(32, 107, 196, .14);
    }

    .bdcm-order-details-btn:hover {
        color: #fff;
        background: var(--bdcm-blue-dark);
        border-color: var(--bdcm-blue-dark);
    }

    .bdcm-detail-grid { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    .bdcm-stack { display: grid; gap: 14px; }
    .bdcm-panel { padding: 18px; }
    .bdcm-section-title { margin: 0 0 14px; font-size: 18px; font-weight: 800; }
    .bdcm-current-status { font-size: 28px; font-weight: 900; margin-top: 4px; }
    .bdcm-details-list { display: grid; gap: 12px; }
    .bdcm-detail-row { display: flex; justify-content: space-between; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid #eef2f7; }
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
    .bdcm-product img { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; background: #f1f5f9; }
    .bdcm-product a { color: var(--bdcm-blue); overflow-wrap: anywhere; }
    .bdcm-product > strong { white-space: nowrap; }
    .bdcm-timeline { display: grid; gap: 0; }
    .bdcm-timeline-row { display: grid; grid-template-columns: 34px 1fr; gap: 12px; padding: 15px 0; border-bottom: 1px solid #e6edf7; }
    .bdcm-timeline-row:last-child { border-bottom: 0; }
    .bdcm-timeline-icon { width: 30px; height: 30px; display: grid; place-items: center; border-radius: 999px; background: #dcfce7; color: #16a34a; font-weight: 900; }
    .bdcm-back { display: inline-flex; margin-bottom: 16px; color: var(--bdcm-blue); font-weight: 800; }
    .bdcm-copy { border: 0; background: #eef4ff; color: var(--bdcm-blue); border-radius: 8px; padding: 6px 8px; cursor: pointer; font-weight: 750; }
    .bdcm-actions { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }

    @media (max-width: 991px) {
        .bdcm-track-auth, .bdcm-detail-grid { grid-template-columns: 1fr; }
        .bdcm-order-card { grid-template-columns: 1fr; }
        .bdcm-order-actions { justify-content: flex-end; }
    }

    @media (max-width: 575px) {
        .bdcm-kpi-scroll {
            display: flex;
            overflow-x: auto;
            overflow-y: hidden;
            padding: 2px 2px 12px;
            margin-inline: -2px;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
        }

        .bdcm-kpi-scroll::-webkit-scrollbar {
            display: none;
        }

        .bdcm-kpi {
            min-width: 124px;
            scroll-snap-align: start;
        }
    }

    @media (max-width: 430px) {
        .bdcm-track-shell { width: min(100% - 18px, 980px); }
        .bdcm-track-auth, .bdcm-panel { padding: 16px; }
        .bdcm-track-title { font-size: 24px; }
        .bdcm-track-art { min-height: 145px; }
        .bdcm-track-head { grid-template-columns: 1fr; }
        .bdcm-track-button, .bdcm-actions .btn { width: 100%; }
        .bdcm-order-actions { justify-content: stretch; }
        .bdcm-order-details-btn { width: 100%; min-height: 44px; }
        .bdcm-actions { grid-template-columns: 1fr; }
        .bdcm-product { grid-template-columns: 44px minmax(0, 1fr); }
        .bdcm-product > strong { grid-column: 2; }
    }

    @media (max-width: 767px) {
        .bdcm-track { width: 100%; max-width: 100%; overflow-x: hidden; }
        .bdcm-track-shell { width: min(100% - 18px, 980px); }
        .bdcm-detail-row { display: grid; grid-template-columns: 1fr; gap: 4px; }
        .bdcm-detail-row strong { text-align: left; overflow-wrap: anywhere; }
        .bdcm-product {
            grid-template-columns: 52px minmax(0, 1fr);
            align-items: start;
        }
        .bdcm-product > strong { grid-column: 2; justify-self: start; }
        .bdcm-product > strong { white-space: normal; }
        .bdcm-product img { max-width: 52px; }
        .bdcm-current-status { font-size: 23px; }
    }
</style>
