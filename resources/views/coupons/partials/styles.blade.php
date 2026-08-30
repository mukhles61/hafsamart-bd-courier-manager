<style>
    .bdcm-coupon-page { max-width: 1280px; margin: 0 auto; padding: 18px; }
    .bdcm-coupon-header { display:flex; justify-content:space-between; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:16px; }
    .bdcm-coupon-title { margin:0; font-size:24px; font-weight:800; color:#111827; }
    .bdcm-coupon-card { background:#fff; border:1px solid #e5e7eb; border-radius:8px; padding:16px; margin-bottom:16px; }
    .bdcm-coupon-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
    .bdcm-coupon-field label { display:block; font-weight:700; margin-bottom:6px; color:#374151; }
    .bdcm-coupon-field input, .bdcm-coupon-field select, .bdcm-coupon-field textarea { width:100%; border:1px solid #d1d5db; border-radius:6px; padding:8px 10px; min-height:38px; }
    .bdcm-coupon-field textarea { min-height:160px; font-family:inherit; }
    .bdcm-coupon-check { display:flex; gap:8px; align-items:center; min-height:34px; }
    .bdcm-coupon-check input { width:auto; min-height:0; }
    .bdcm-coupon-table { width:100%; border-collapse:collapse; background:#fff; }
    .bdcm-coupon-table th, .bdcm-coupon-table td { border-bottom:1px solid #e5e7eb; padding:10px; text-align:left; vertical-align:top; }
    .bdcm-coupon-table th { font-weight:800; color:#374151; background:#f9fafb; }
    .bdcm-coupon-badge { display:inline-flex; padding:3px 8px; border-radius:999px; font-weight:700; font-size:12px; background:#eef2ff; color:#3730a3; }
    .bdcm-coupon-badge.active { background:#dcfce7; color:#166534; }
    .bdcm-coupon-badge.used { background:#e0f2fe; color:#075985; }
    .bdcm-coupon-badge.expired, .bdcm-coupon-badge.cancelled { background:#fee2e2; color:#991b1b; }
    .bdcm-coupon-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .bdcm-coupon-preview { white-space:pre-wrap; font-family:"Noto Sans Bengali", Arial, sans-serif; border:1px dashed #9ca3af; border-radius:8px; padding:12px; color:#111827; background:#f9fafb; }
    #bdcmCouponPreview { white-space:normal; line-height:1.8; }
    #bdcmCouponPreview .bdcm-print-coupon-heading { font-size:18px; font-weight:800; margin-bottom:8px; }
    #bdcmCouponPreview .bdcm-coupon-hl-box { display:inline-block; padding:0 6px; background:#000; color:#fff; font-weight:800; border-radius:2px; }
    #bdcmCouponPreview .bdcm-coupon-hl-url { font-weight:800; }
    @media (max-width: 900px) { .bdcm-coupon-grid { grid-template-columns:1fr; } .bdcm-coupon-table { display:block; overflow-x:auto; } }
</style>
