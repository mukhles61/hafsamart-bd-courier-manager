<style>
    .bdcm-print-action-bar {
        position: sticky;
        top: 0;
        z-index: 1000;
        display: flex;
        justify-content: center;
        gap: 10px;
        width: 100%;
        padding: 10px 12px;
        background: rgba(248, 250, 252, .96);
        border-bottom: 1px solid #dbe3ef;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .08);
    }

    .bdcm-print-action-bar button,
    .bdcm-print-action-bar a {
        min-height: 44px;
        border-radius: 8px;
        padding: 10px 18px;
        border: 1px solid #111827;
        font: 700 14px/1.2 Arial, sans-serif;
        text-decoration: none;
        cursor: pointer;
    }

    .bdcm-print-action-bar .bdcm-print-button {
        background: #111827;
        color: #fff;
    }

    .bdcm-print-action-bar .bdcm-back-button {
        background: #fff;
        color: #111827;
    }

    @media (max-width: 575px) {
        .bdcm-print-action-bar {
            position: sticky;
            bottom: auto;
            align-items: stretch;
        }

        .bdcm-print-action-bar button,
        .bdcm-print-action-bar a {
            flex: 1 1 0;
            text-align: center;
        }
    }

    @media print {
        .bdcm-print-action-bar {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
            overflow: hidden !important;
        }
    }
</style>

<div class="bdcm-print-action-bar">
    <button class="bdcm-back-button" type="button" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ route('steadfast.index') }}'; }">Back</button>
    <button class="bdcm-print-button" type="button" onclick="window.print()">Print</button>
</div>
