@php
    $labelPaperSize = $label_paper_size ?? ($pdfData[0]['label_paper_size'] ?? '100x150');
    $labelPaperSize = in_array($labelPaperSize, ['100x150', 'a6', '80x120'], true) ? $labelPaperSize : '100x150';
    $labelDimensions = [
        '100x150' => ['page' => '100mm 150mm', 'width' => '95.2mm', 'height' => '145.2mm'],
        'a6' => ['page' => '105mm 148mm', 'width' => '100.2mm', 'height' => '143.2mm'],
        '80x120' => ['page' => '80mm 120mm', 'width' => '76.2mm', 'height' => '116.2mm'],
    ][$labelPaperSize];
@endphp
<style>
    @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Noto+Sans+Bengali:wght@400;600;700;800;900&display=swap");
    @page { margin: 0; size: {{ $labelDimensions['page'] }}; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { background: #fff; color: #000; font-family: "Inter", "Noto Sans Bengali", Arial, sans-serif; display: flex; flex-direction: column; align-items: center; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .label-container { width: {{ $labelDimensions['width'] }}; max-height: {{ $labelDimensions['height'] }}; margin: 2.4mm auto; padding: 3.2mm 3mm 2.6mm; border: 3px solid #000; border-radius: 15px; display: flex; flex-direction: column; overflow: visible; page-break-after: always; page-break-inside: avoid; break-inside: avoid; background: #fff; }
    .label-container:last-child { page-break-after: auto; }
    .bdcm-label-section { display: grid; grid-template-columns: 64px minmax(0, 1fr); gap: 16px; align-items: center; padding-bottom: 5px; border-bottom: 2px solid #000; flex: 0 0 auto; }
    .bdcm-label-section + .bdcm-label-section { padding-top: 7px; }
    .bdcm-label-iconbox { width: 56px; height: 56px; border: 0; border-radius: 0; display: flex; align-items: center; justify-content: center; align-self: center; }
    .bdcm-label-iconbox img { width: auto; height: auto; max-width: 52px; max-height: 52px; object-fit: contain; filter: grayscale(1); }
    .bdcm-label-section > .bdcm-label-iconbox .bdcm-svg-icon,
    .bdcm-label-section > .bdcm-label-person-icon .bdcm-svg-icon { width: 52px; height: 52px; display: block; }
    .bdcm-svg-icon { width: 32px; height: 32px; display: block; }
    .bdcm-label-person-icon { width: 56px; height: 56px; border: 0; border-radius: 0; display: flex; align-items: center; justify-content: center; align-self: center; }
    .bdcm-label-title { font-size: 21px; line-height: 1; font-weight: 900; margin-bottom: 3px; letter-spacing: 0; }
    .bdcm-label-line { font-size: 15px; line-height: 1.1; font-weight: 500; margin-top: 1px; word-break: break-word; }
    .bdcm-label-info { display: grid; grid-template-columns: 1fr 2px 1fr; border-bottom: 2px solid #000; flex: 0 0 auto; }
    .bdcm-label-info-basic { grid-template-columns: 1fr; }
    .bdcm-label-info-left, .bdcm-label-info-right { min-width: 0; display: grid; grid-template-rows: repeat(2, 49px); }
    .bdcm-label-info-row { display: grid; grid-template-columns: 40px minmax(0, 1fr); gap: 9px; align-items: center; min-width: 0; padding: 5px 6px 5px 0; border-bottom: 2px solid #000; }
    .bdcm-label-info-right .bdcm-label-info-row { padding-left: 14px; padding-right: 0; }
    .bdcm-label-info-row:last-child { border-bottom: 0; }
    .bdcm-label-info-label { font-size: 12px; line-height: 1.1; font-weight: 600; }
    .bdcm-label-info-value { margin-top: 3px; font-size: 16px; line-height: 1.05; font-weight: 900; word-break: break-word; }
    .bdcm-label-vline { width: 2px; background: #000; }
    .bdcm-label-info > .bdcm-label-vline { height: auto; align-self: stretch; }
    .bdcm-label-qr-barcode { display: grid; grid-template-columns: 82px 2px minmax(0, 1fr); gap: 12px; align-items: center; margin-top: 9px; padding-top: 0; padding-bottom: 5px; flex: 0 0 auto; }
    .bdcm-label-qr svg, .bdcm-label-qr img { width: 76px; height: 76px; display: block; object-fit: contain; }
    .bdcm-label-qr-barcode > .bdcm-label-vline { height: 84px; }
    .bdcm-label-barcode { min-width: 0; text-align: center; overflow: hidden; }
    .bdcm-label-barcode img { width: 100%; max-width: 215px; height: 40px; object-fit: contain; display: block; margin: 0 auto 9px; }
    .bdcm-label-tracking { font-size: 22px; line-height: 1.05; font-weight: 900; white-space: nowrap; letter-spacing: 0; overflow: hidden; text-overflow: clip; }
    .bdcm-label-tracking-medium { font-size: 18px; }
    .bdcm-label-tracking-long { font-size: 15px; }
    .bdcm-label-tracking-extreme { font-size: 12px; white-space: normal; overflow-wrap: anywhere; }
    .bdcm-label-bottom { display: flex; flex-direction: column; gap: 5px; margin-top: 6px; flex: 0 0 auto; min-height: 0; overflow: visible; }
    .bdcm-print-coupon.bdcm-print-coupon-label,
    .bdcm-print-terms { margin-top: 0; border: 1.4px solid #111; border-radius: 5px; padding: 6px 8px; font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif; font-size: 11px; line-height: 1.32; overflow: visible; page-break-inside: avoid; break-inside: avoid; flex: 0 0 auto; text-align: left; overflow-wrap: anywhere; word-break: normal; }
    .bdcm-print-coupon-label .bdcm-print-coupon-text,
    .bdcm-print-terms-text { font-size: 11px; line-height: 1.32; font-weight: 600; }
    .bdcm-print-coupon-label .bdcm-print-coupon-text::first-line,
    .bdcm-print-terms-title { font-size: 13px; line-height: 1.2; font-weight: 900; margin-bottom: 2px; }
    .bdcm-label-has-bottom .bdcm-label-qr-barcode { margin-top: 6px; padding-bottom: 2px; }

    .bdcm-label-size-a6 { padding-left: 3.4mm; padding-right: 3.4mm; }
    .bdcm-label-size-a6 .bdcm-label-info-left, .bdcm-label-size-a6 .bdcm-label-info-right { grid-template-rows: repeat(2, 53px); }
    .bdcm-label-size-a6 .bdcm-print-coupon.bdcm-print-coupon-label,
    .bdcm-label-size-a6 .bdcm-print-terms { font-size: 11px; line-height: 1.32; padding: 6px 8px; }
    .bdcm-label-size-a6 .bdcm-print-coupon-label .bdcm-print-coupon-text,
    .bdcm-label-size-a6 .bdcm-print-terms-text { font-size: 11px; line-height: 1.32; }
    .bdcm-label-size-a6 .bdcm-print-coupon-label .bdcm-print-coupon-text::first-line,
    .bdcm-label-size-a6 .bdcm-print-terms-title { font-size: 13px; }
    .bdcm-label-size-80x120 { padding: 2.5mm 2.4mm 2.2mm; border-width: 2.5px; border-radius: 12px; }
    .bdcm-label-size-80x120 .bdcm-label-section { grid-template-columns: 48px minmax(0, 1fr); gap: 9px; padding-bottom: 4px; }
    .bdcm-label-size-80x120 .bdcm-label-section + .bdcm-label-section { padding-top: 5px; }
    .bdcm-label-size-80x120 .bdcm-label-iconbox, .bdcm-label-size-80x120 .bdcm-label-person-icon { width: 42px; height: 42px; }
    .bdcm-label-size-80x120 .bdcm-label-iconbox img { max-width: 38px; max-height: 38px; }
    .bdcm-label-size-80x120 .bdcm-label-section > .bdcm-label-iconbox .bdcm-svg-icon,
    .bdcm-label-size-80x120 .bdcm-label-section > .bdcm-label-person-icon .bdcm-svg-icon { width: 38px; height: 38px; }
    .bdcm-label-size-80x120 .bdcm-label-title { font-size: 17px; margin-bottom: 2px; }
    .bdcm-label-size-80x120 .bdcm-label-line { font-size: 12px; line-height: 1.08; }
    .bdcm-label-size-80x120 .bdcm-label-info-left, .bdcm-label-size-80x120 .bdcm-label-info-right { grid-template-rows: repeat(2, 42px); }
    .bdcm-label-size-80x120 .bdcm-label-info-row { grid-template-columns: 29px minmax(0, 1fr); gap: 6px; padding-top: 4px; padding-bottom: 4px; }
    .bdcm-label-size-80x120 .bdcm-label-info-right .bdcm-label-info-row { padding-left: 9px; }
    .bdcm-label-size-80x120 .bdcm-label-info-label { font-size: 9px; }
    .bdcm-label-size-80x120 .bdcm-label-info-value { font-size: 12px; }
    .bdcm-label-size-80x120 .bdcm-label-qr-barcode { grid-template-columns: 60px 2px minmax(0, 1fr); gap: 8px; margin-top: 7px; padding-bottom: 3px; }
    .bdcm-label-size-80x120 .bdcm-label-qr svg, .bdcm-label-size-80x120 .bdcm-label-qr img { width: 56px; height: 56px; }
    .bdcm-label-size-80x120 .bdcm-label-qr-barcode > .bdcm-label-vline { height: 61px; }
    .bdcm-label-size-80x120 .bdcm-label-barcode img { height: 26px; margin-bottom: 5px; }
    .bdcm-label-size-80x120 .bdcm-label-tracking { font-size: 15px; }
    .bdcm-label-size-80x120 .bdcm-label-tracking-medium { font-size: 11px; }
    .bdcm-label-size-80x120 .bdcm-label-tracking-long { font-size: 10px; }
    .bdcm-label-size-80x120 .bdcm-label-tracking-extreme { font-size: 8px; }
    .bdcm-label-size-80x120.bdcm-label-has-bottom .bdcm-label-section { padding-bottom: 3px; }
    .bdcm-label-size-80x120.bdcm-label-has-bottom .bdcm-label-section + .bdcm-label-section { padding-top: 4px; }
    .bdcm-label-size-80x120.bdcm-label-has-bottom .bdcm-label-info-left,
    .bdcm-label-size-80x120.bdcm-label-has-bottom .bdcm-label-info-right { grid-template-rows: repeat(2, 38px); }
    .bdcm-label-size-80x120.bdcm-label-has-bottom .bdcm-label-qr-barcode { margin-top: 5px; padding-bottom: 1px; }
    .bdcm-label-size-80x120 .bdcm-label-bottom { gap: 4px; margin-top: 5px; }
    .bdcm-label-size-80x120 .bdcm-print-coupon.bdcm-print-coupon-label,
    .bdcm-label-size-80x120 .bdcm-print-terms { padding: 5px 6px; font-size: 10px; line-height: 1.28; border-width: 1.2px; }
    .bdcm-label-size-80x120 .bdcm-print-coupon-label .bdcm-print-coupon-text,
    .bdcm-label-size-80x120 .bdcm-print-terms-text { font-size: 10px; line-height: 1.28; font-weight: 600; }
    .bdcm-label-size-80x120 .bdcm-print-coupon-label .bdcm-print-coupon-text::first-line,
    .bdcm-label-size-80x120 .bdcm-print-terms-title { font-size: 11px; line-height: 1.18; }
</style>
