<style>
    @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Noto+Sans+Bengali:wght@400;600;700;800;900&display=swap");
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: #000; font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif; font-size: 14px; line-height: 1.35; }
    .bdcm-invoice-page { width: 900px; max-width: calc(100% - 24px); margin: 12px auto; padding: 18px 26px 8px; border: 2px solid #111; background: #fff; page-break-inside: avoid; break-inside: avoid; }
    .bdcm-invoice-page + .bdcm-invoice-page { page-break-before: always; }
    .bdcm-invoice-header { display: grid; grid-template-columns: 1fr 260px; gap: 18px; align-items: center; padding-bottom: 18px; border-bottom: 2px solid #111; }
    .bdcm-brand { display: flex; align-items: center; gap: 22px; min-width: 0; }
    .bdcm-brand-mark { width: 112px; height: 112px; flex: 0 0 112px; display: flex; align-items: center; justify-content: center; }
    .bdcm-brand-mark img { width: auto; height: auto; max-width: 112px; max-height: 112px; object-fit: contain; filter: grayscale(1); }
    .bdcm-default-logo { width: 104px; height: 104px; }
    .bdcm-brand-title { font-size: 42px; line-height: 1; font-weight: 900; letter-spacing: 0; white-space: nowrap; }
    .bdcm-brand-subtitle { margin-top: 12px; font-size: 20px; letter-spacing: 12px; font-weight: 500; }
    .bdcm-invoice-title { margin: 0 0 12px; text-align: right; font-size: 42px; line-height: 1; font-weight: 900; }
    .bdcm-invoice-meta { text-align: right; font-size: 16px; margin-top: 8px; }
    .bdcm-rounded-box { border: 1.7px solid #111; border-radius: 12px; overflow: hidden; box-shadow: 2px 3px 0 rgba(0, 0, 0, .22); }
    .bdcm-address-box { display: grid; grid-template-columns: 1fr 1px 1fr; gap: 0; margin-top: 16px; }
    .bdcm-address-card { padding: 20px 24px; min-height: 176px; }
    .bdcm-divider { background: #111; width: 1px; }
    .bdcm-section-heading { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; font-size: 22px; font-weight: 900; text-transform: uppercase; }
    .bdcm-section-heading span { border-bottom: 2px solid #111; padding-bottom: 5px; }
    .bdcm-icon-circle { width: 48px; height: 48px; border: 2px solid #111; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; }
    .bdcm-address-name { font-size: 19px; font-weight: 800; margin-bottom: 8px; }
    .bdcm-address-line { font-size: 17px; margin-top: 6px; }
    .bdcm-courier-box { display: grid; grid-template-columns: minmax(0, 29fr) 1px minmax(0, 42fr) 1px minmax(0, 29fr); align-items: stretch; margin-top: 24px; border: 1.9px solid #111; border-radius: 9px; overflow: hidden; }
    .bdcm-courier-cell { display: grid; grid-template-columns: 44px minmax(0, 1fr); gap: 12px; align-items: center; padding: 18px 14px; min-width: 0; }
    .bdcm-courier-label { font-size: 13px; font-weight: 900; text-transform: uppercase; white-space: nowrap; }
    .bdcm-courier-value { margin-top: 8px; font-size: 19px; font-weight: 900; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
    .bdcm-courier-cell:nth-child(3) .bdcm-courier-value { font-size: 17px; letter-spacing: 0; text-overflow: clip; }
    .bdcm-items { width: 100%; margin-top: 22px; border-collapse: separate; border-spacing: 0; table-layout: fixed; border: 1.4px solid #111; border-radius: 9px; overflow: hidden; }
    .bdcm-items th { background: #f2f2f2; color: #000; font-size: 20px; font-weight: 700; padding: 13px 18px; text-align: left; border-bottom: 1.4px solid #111; }
    .bdcm-items th:not(:first-child), .bdcm-items td:not(:first-child) { text-align: center; border-left: 1.2px solid #111; }
    .bdcm-items th:last-child, .bdcm-items td:last-child { text-align: right; }
    .bdcm-items td { padding: 26px 18px; vertical-align: middle; font-size: 17px; border-top: 1.2px solid #111; }
    .bdcm-item-name { width: 52%; font-weight: 800; word-break: break-word; }
    .bdcm-item-meta { margin-top: 16px; font-size: 14px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bdcm-summary { display: grid; grid-template-columns: 1fr 390px; gap: 46px; margin: 24px 4px 18px; }
    .bdcm-payment-text, .bdcm-total-row { font-size: 17px; }
    .bdcm-payment-text { padding-top: 2px; }
    .bdcm-total-row { display: grid; grid-template-columns: 1fr 150px; gap: 18px; margin-bottom: 9px; }
    .bdcm-total-row div:last-child { text-align: right; }
    .bdcm-grand-total { margin-top: 10px; padding-top: 10px; border-top: 1.7px solid #111; font-size: 20px; font-weight: 900; text-transform: uppercase; }
    .bdcm-print-coupon, .bdcm-print-terms { display: grid; grid-template-columns: 150px 1fr; gap: 28px; align-items: center; margin-top: 14px; padding: 14px 22px; border: 1.7px solid #111; border-radius: 9px; font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif; page-break-inside: avoid; break-inside: avoid; }
    .bdcm-print-coupon::before, .bdcm-print-terms::before { content: ""; width: 92px; height: 82px; justify-self: center; border-right: 1.7px solid #111; padding-right: 58px; background-position: center; background-repeat: no-repeat; background-size: 72px 72px; }
    .bdcm-print-coupon::before { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='%23000' d='M8 26h48v10H8zM12 38h18v20H12zm22 0h18v20H34zM29 22H15c-6 0-8-5-6-9 2-5 8-5 13 1l7 8zm6 0h14c6 0 8-5 6-9-2-5-8-5-13 1l-7 8zM30 26h4v32h-4z'/%3E%3C/svg%3E"); }
    .bdcm-print-terms::before { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='none' stroke='%23000' stroke-width='4' stroke-linecap='round' stroke-linejoin='round' d='M20 10h24v8H20zM16 14H8v44h48V14h-8M20 32l4 4 8-9M20 45l4 4 8-9M38 33h10M38 46h10'/%3E%3C/svg%3E"); }
    .bdcm-print-coupon-text { font-size: 16px; line-height: 1.45; }
    .bdcm-print-coupon-text::first-line { font-size: 27px; font-weight: 900; }
    .bdcm-print-terms { font-size: 15px; line-height: 1.42; }
    .bdcm-print-terms-title { font-size: 18px; font-weight: 900; margin-bottom: 6px; }
    .bdcm-footer-note { margin-top: 12px; padding-top: 9px; border-top: 1.8px solid #111; text-align: center; font-size: 16px; font-weight: 700; }
    .bdcm-svg-icon { width: 38px; height: 38px; display: block; }
    @media print {
        @page { margin: 0; size: A4 portrait; }
        body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bdcm-invoice-page { width: auto; max-width: none; margin: 5px; padding: 12px 22px 7px; }
    }
    @media print {
        body.bdcm-paper-a5 { font-size: 10px; line-height: 1.22; }
        body.bdcm-paper-a5 .bdcm-invoice-page { margin: 3px; padding: 7px 10px 5px; border-width: 1.4px; }
        body.bdcm-paper-a5 .bdcm-invoice-header { grid-template-columns: 1fr 138px; gap: 8px; padding-bottom: 7px; border-bottom-width: 1.4px; }
        body.bdcm-paper-a5 .bdcm-brand { gap: 8px; }
        body.bdcm-paper-a5 .bdcm-brand-mark { width: 56px; height: 56px; flex-basis: 56px; }
        body.bdcm-paper-a5 .bdcm-brand-mark img, body.bdcm-paper-a5 .bdcm-default-logo { max-width: 56px; max-height: 56px; width: 56px; height: 56px; }
        body.bdcm-paper-a5 .bdcm-brand-title { font-size: 20px; }
        body.bdcm-paper-a5 .bdcm-brand-subtitle { margin-top: 4px; font-size: 9px; letter-spacing: 5px; }
        body.bdcm-paper-a5 .bdcm-invoice-title { font-size: 24px; margin-bottom: 4px; }
        body.bdcm-paper-a5 .bdcm-invoice-meta, body.bdcm-paper-a5 .bdcm-address-line, body.bdcm-paper-a5 .bdcm-payment-text, body.bdcm-paper-a5 .bdcm-total-row { font-size: 9px; margin-top: 2px; }
        body.bdcm-paper-a5 .bdcm-address-box { margin-top: 7px; border-radius: 6px; }
        body.bdcm-paper-a5 .bdcm-address-card { padding: 7px 9px; min-height: 78px; }
        body.bdcm-paper-a5 .bdcm-section-heading { gap: 6px; margin-bottom: 6px; font-size: 10px; }
        body.bdcm-paper-a5 .bdcm-icon-circle { width: 24px; height: 24px; border-width: 1px; }
        body.bdcm-paper-a5 .bdcm-svg-icon { width: 18px; height: 18px; }
        body.bdcm-paper-a5 .bdcm-address-name { font-size: 10px; margin-bottom: 3px; }
        body.bdcm-paper-a5 .bdcm-courier-box { margin-top: 8px; border-radius: 5px; border-width: 1px; }
        body.bdcm-paper-a5 .bdcm-courier-box { grid-template-columns: minmax(0, 29fr) 1px minmax(0, 42fr) 1px minmax(0, 29fr); }
        body.bdcm-paper-a5 .bdcm-courier-cell { grid-template-columns: 20px minmax(0, 1fr); gap: 4px; padding: 7px 5px; }
        body.bdcm-paper-a5 .bdcm-courier-label { font-size: 7px; }
        body.bdcm-paper-a5 .bdcm-courier-value { margin-top: 2px; font-size: 10px; }
        body.bdcm-paper-a5 .bdcm-courier-cell:nth-child(3) .bdcm-courier-value { font-size: 8px; }
        body.bdcm-paper-a5 .bdcm-items { margin-top: 8px; border-radius: 5px; border-width: 1px; }
        body.bdcm-paper-a5 .bdcm-items th { font-size: 10px; padding: 5px 7px; }
        body.bdcm-paper-a5 .bdcm-items td { font-size: 9px; padding: 8px 7px; }
        body.bdcm-paper-a5 .bdcm-item-meta { margin-top: 5px; font-size: 7px; }
        body.bdcm-paper-a5 .bdcm-summary { grid-template-columns: 1fr 170px; gap: 12px; margin: 8px 2px 6px; }
        body.bdcm-paper-a5 .bdcm-total-row { grid-template-columns: 1fr 70px; gap: 5px; margin-bottom: 2px; }
        body.bdcm-paper-a5 .bdcm-grand-total { margin-top: 3px; padding-top: 3px; font-size: 10px; }
        body.bdcm-paper-a5 .bdcm-print-coupon, body.bdcm-paper-a5 .bdcm-print-terms { grid-template-columns: 42px 1fr; gap: 8px; margin-top: 5px; padding: 5px 8px; border-radius: 5px; border-width: 1px; }
        body.bdcm-paper-a5 .bdcm-print-coupon::before, body.bdcm-paper-a5 .bdcm-print-terms::before { width: 28px; height: 28px; padding-right: 13px; background-size: 25px 25px; border-right-width: 1px; }
        body.bdcm-paper-a5 .bdcm-print-coupon-text, body.bdcm-paper-a5 .bdcm-print-terms { font-size: 8px; line-height: 1.22; }
        body.bdcm-paper-a5 .bdcm-print-coupon-text::first-line { font-size: 12px; }
        body.bdcm-paper-a5 .bdcm-print-terms-title { font-size: 9px; margin-bottom: 1px; }
        body.bdcm-paper-a5 .bdcm-footer-note { margin-top: 4px; padding-top: 3px; font-size: 8px; }
    }
</style>
