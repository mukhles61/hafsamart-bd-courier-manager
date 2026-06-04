@php
    $labelPaperSize = $label_paper_size ?? ($pdfData[0]['label_paper_size'] ?? '100x150');
    $labelPaperSize = in_array($labelPaperSize, ['100x150', 'a6', '80x120'], true) ? $labelPaperSize : '100x150';
    $labelDimensions = [
        '100x150' => ['page' => '100mm 150mm', 'width' => '95.2mm', 'height' => '148.4mm'],
        'a6' => ['page' => '105mm 148mm', 'width' => '100.2mm', 'height' => '146.4mm'],
        '80x120' => ['page' => '80mm 120mm', 'width' => '76.2mm', 'height' => '118.4mm'],
    ][$labelPaperSize];
@endphp
<style>
    @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Noto+Sans+Bengali:wght@400;600;700;800;900&display=swap");

    @page {
        margin: 0;
        size: {{ $labelDimensions['page'] }};
    }

    body.bdcm-label-print-page {
        display: flex;
        flex-direction: column;
        align-items: center;
        background: #fff;
        color: #000;
        font-family: "Inter", "Noto Sans Bengali", Arial, sans-serif;
        margin: 0;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    :where(body.bdcm-label-print-page *) {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    .bdcm-label-card {
        width: {{ $labelDimensions['width'] }};
        max-height: {{ $labelDimensions['height'] }};
        margin: .8mm auto;
        overflow: hidden;
        border: 3px solid #000;
        border-radius: 6mm;
        background: #fff;
        page-break-after: always;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .bdcm-label-card:last-child {
        page-break-after: auto;
    }

    .bdcm-label-header {
        display: grid;
        grid-template-columns: 16mm minmax(0, 1fr);
        gap: 3mm;
        align-items: center;
        min-height: 17.2mm;
        padding: 1.5mm 4mm;
        border-bottom: 2.5px solid #000;
    }

    .bdcm-label-header-no-logo {
        grid-template-columns: minmax(0, 1fr);
    }

    .bdcm-label-logo,
    .bdcm-label-logo img,
    .bdcm-label-default-logo {
        width: 15mm;
        height: 15mm;
        max-width: 15mm;
        max-height: 15mm;
    }

    .bdcm-label-logo {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .bdcm-label-logo img,
    .bdcm-label-default-logo {
        display: block;
        object-fit: contain;
        filter: grayscale(1);
    }

    .bdcm-label-brand {
        min-width: 0;
        color: #000;
        font-size: 20px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
    }

    .bdcm-label-party-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        border-bottom: 2.5px solid #000;
    }

    .bdcm-label-party {
        min-width: 0;
        min-height: 21.4mm;
        padding: 1.8mm 1.8mm 1.5mm;
    }

    .bdcm-label-party + .bdcm-label-party {
        border-left: 2.5px solid #000;
    }

    .bdcm-label-badge,
    .bdcm-label-terms-badge {
        display: inline-block;
        padding: 1.35mm 2.5mm 1.45mm;
        border-radius: 1mm;
        background: #000;
        color: #fff;
        font-size: 13px;
        line-height: 1;
        font-weight: 900;
        text-transform: uppercase;
    }

    .bdcm-label-name {
        margin-top: 1.4mm;
        color: #000;
        font-size: 15px;
        line-height: 1.08;
        font-weight: 900;
        overflow-wrap: anywhere;
    }

    .bdcm-label-party-sender .bdcm-label-name {
        font-size: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: clip;
    }

    .bdcm-label-text {
        margin-top: .9mm;
        color: #000;
        font-size: 12px;
        line-height: 1.13;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .bdcm-label-scan-grid {
        display: grid;
        grid-template-columns: 52mm minmax(0, 1fr);
        min-height: 50.8mm;
        border-bottom: 2.5px solid #000;
    }

    .bdcm-label-qr {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: .9mm;
        border-right: 2.5px solid #000;
    }

    .bdcm-label-qr svg,
    .bdcm-label-qr img {
        width: 47.5mm;
        height: 47.5mm;
        display: block;
        object-fit: contain;
        shape-rendering: crispEdges;
    }

    .bdcm-label-info-stack {
        display: grid;
        grid-template-rows: repeat(4, minmax(0, 1fr));
        align-content: stretch;
        min-width: 0;
    }

    .bdcm-label-info-stack-basic {
        grid-template-rows: repeat(2, minmax(0, 1fr));
    }

    .bdcm-label-info-item {
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-width: 0;
        padding: .55mm 2.4mm;
        border-bottom: 1.5px dashed #000;
    }

    .bdcm-label-info-item:last-child {
        border-bottom: 0;
    }

    .bdcm-label-info-label {
        color: #000;
        font-size: 8.8px;
        line-height: 1.05;
        font-weight: 900;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .bdcm-label-info-value {
        margin-top: .5mm;
        color: #000;
        font-size: 16px;
        line-height: 1.02;
        font-weight: 900;
        text-transform: uppercase;
        overflow-wrap: anywhere;
    }

    .bdcm-label-info-shipping .bdcm-label-info-value,
    .bdcm-label-info-date .bdcm-label-info-value {
        font-size: 14.5px;
    }

    .bdcm-label-info-order .bdcm-label-info-value,
    .bdcm-label-info-cod .bdcm-label-info-value {
        font-size: 17px;
    }

    .bdcm-label-barcode-section {
        padding: .8mm 3.2mm 1mm;
        border-bottom: 2.5px solid #000;
        text-align: center;
    }

    .bdcm-label-barcode {
        width: 100%;
        min-width: 0;
        padding: 0 1.8mm;
        text-align: center;
    }

    .bdcm-label-barcode img,
    .bdcm-label-barcode svg {
        width: 100%;
        height: auto;
        display: block;
        margin: 0 auto;
        object-fit: contain;
        image-rendering: crisp-edges;
        shape-rendering: crispEdges;
    }

    .bdcm-label-barcode-svg {
        overflow: visible;
    }

    .bdcm-label-tracking-id {
        margin-top: .45mm;
        color: #000;
        font-size: 17px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
    }

    .bdcm-label-tracking-medium {
        font-size: 15px;
    }

    .bdcm-label-tracking-long {
        font-size: 13px;
    }

    .bdcm-label-tracking-extreme {
        font-size: 13px;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .bdcm-label-terms {
        display: grid;
        grid-template-columns: max-content minmax(0, 1fr);
        gap: 1.8mm;
        align-items: center;
        padding: 1.3mm 4mm 1.6mm;
    }

    .bdcm-label-terms-badge {
        font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif;
        font-size: 12px;
        line-height: 1.1;
        text-transform: none;
        white-space: nowrap;
    }

    .bdcm-label-terms-text {
        color: #000;
        font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif;
        font-size: 10.7px;
        line-height: 1.22;
        font-weight: 900;
        overflow-wrap: anywhere;
    }

    .bdcm-label-terms-text li {
        margin-left: 3.4mm;
        padding-left: .4mm;
    }

    .bdcm-label-size-a6 {
        border-radius: 5mm;
    }

    .bdcm-label-size-a6 .bdcm-label-header {
        grid-template-columns: 17mm minmax(0, 1fr);
        gap: 2.4mm;
        min-height: 18.2mm;
    }

    .bdcm-label-size-a6 .bdcm-label-header-no-logo {
        grid-template-columns: minmax(0, 1fr);
    }

    .bdcm-label-size-a6 .bdcm-label-brand {
        font-size: 20.5px;
    }

    .bdcm-label-size-a6 .bdcm-label-scan-grid {
        grid-template-columns: 54mm minmax(0, 1fr);
        min-height: 51.8mm;
    }

    .bdcm-label-size-a6 .bdcm-label-qr svg,
    .bdcm-label-size-a6 .bdcm-label-qr img {
        width: 49mm;
        height: 49mm;
    }

    .bdcm-label-long-barcode .bdcm-label-scan-grid {
        min-height: 47.7mm;
    }

    .bdcm-label-long-barcode .bdcm-label-qr svg,
    .bdcm-label-long-barcode .bdcm-label-qr img {
        width: 45.3mm;
        height: 45.3mm;
    }

    .bdcm-label-long-barcode .bdcm-label-barcode-section {
        padding-top: .85mm;
        padding-bottom: .95mm;
    }

    .bdcm-label-size-a6.bdcm-label-long-barcode .bdcm-label-scan-grid {
        min-height: 48.5mm;
    }

    .bdcm-label-size-a6.bdcm-label-long-barcode .bdcm-label-qr svg,
    .bdcm-label-size-a6.bdcm-label-long-barcode .bdcm-label-qr img {
        width: 46.3mm;
        height: 46.3mm;
    }

    .bdcm-label-size-80x120 {
        border-width: 2.5px;
        border-radius: 4mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-header {
        grid-template-columns: 13mm minmax(0, 1fr);
        gap: 2mm;
        min-height: 15mm;
        padding: 1.2mm 2.8mm;
        border-bottom-width: 2px;
    }

    .bdcm-label-size-80x120 .bdcm-label-header-no-logo {
        grid-template-columns: minmax(0, 1fr);
    }

    .bdcm-label-size-80x120 .bdcm-label-logo,
    .bdcm-label-size-80x120 .bdcm-label-logo img,
    .bdcm-label-size-80x120 .bdcm-label-default-logo {
        width: 12mm;
        height: 12mm;
        max-width: 12mm;
        max-height: 12mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-brand {
        font-size: 15px;
    }

    .bdcm-label-size-80x120 .bdcm-label-party-grid,
    .bdcm-label-size-80x120 .bdcm-label-scan-grid,
    .bdcm-label-size-80x120 .bdcm-label-barcode-section {
        border-bottom-width: 2px;
    }

    .bdcm-label-size-80x120 .bdcm-label-party {
        min-height: 20.4mm;
        padding: 1.6mm 2.6mm 1.3mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-party + .bdcm-label-party,
    .bdcm-label-size-80x120 .bdcm-label-qr {
        border-left-width: 2px;
        border-right-width: 2px;
    }

    .bdcm-label-size-80x120 .bdcm-label-badge,
    .bdcm-label-size-80x120 .bdcm-label-terms-badge {
        padding: 1mm 1.8mm 1.1mm;
        font-size: 10px;
    }

    .bdcm-label-size-80x120 .bdcm-label-name {
        margin-top: 1mm;
        font-size: 11.5px;
    }

    .bdcm-label-size-80x120 .bdcm-label-party-sender .bdcm-label-name {
        font-size: 10px;
    }

    .bdcm-label-size-80x120 .bdcm-label-text {
        margin-top: .6mm;
        font-size: 9px;
        line-height: 1.08;
    }

    .bdcm-label-size-80x120 .bdcm-label-scan-grid {
        grid-template-columns: 40mm minmax(0, 1fr);
        min-height: 38.7mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-qr {
        padding: .7mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-qr svg,
    .bdcm-label-size-80x120 .bdcm-label-qr img {
        width: 35.8mm;
        height: 35.8mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-info-item {
        padding: .35mm 1.15mm;
        border-bottom-width: 1.2px;
    }

    .bdcm-label-size-80x120 .bdcm-label-info-label {
        font-size: 6.6px;
        line-height: 1.05;
    }

    .bdcm-label-size-80x120 .bdcm-label-info-value {
        margin-top: .3mm;
        font-size: 10.8px;
        line-height: 1.02;
    }

    .bdcm-label-size-80x120 .bdcm-label-info-shipping .bdcm-label-info-value,
    .bdcm-label-size-80x120 .bdcm-label-info-date .bdcm-label-info-value {
        font-size: 9.5px;
    }

    .bdcm-label-size-80x120 .bdcm-label-info-order .bdcm-label-info-value,
    .bdcm-label-size-80x120 .bdcm-label-info-cod .bdcm-label-info-value {
        font-size: 11.2px;
    }

    .bdcm-label-size-80x120 .bdcm-label-barcode-section {
        padding: .9mm 2.4mm 1mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-barcode {
        padding: 0 1.3mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-tracking-id {
        margin-top: .55mm;
        font-size: 14px;
    }

    .bdcm-label-size-80x120 .bdcm-label-tracking-medium {
        font-size: 11px;
    }

    .bdcm-label-size-80x120 .bdcm-label-tracking-long {
        font-size: 9px;
    }

    .bdcm-label-size-80x120 .bdcm-label-tracking-extreme {
        font-size: 8px;
    }

    .bdcm-label-size-80x120 .bdcm-label-terms {
        gap: 1.4mm;
        padding: 1.2mm 2.6mm 1.4mm;
    }

    .bdcm-label-size-80x120 .bdcm-label-terms-text {
        font-size: 8.5px;
        line-height: 1.16;
    }

    .bdcm-label-size-80x120 .bdcm-label-terms-text li {
        margin-left: 2.5mm;
    }

    .bdcm-label-size-80x120.bdcm-label-long-barcode .bdcm-label-scan-grid {
        min-height: 36.4mm;
    }

    .bdcm-label-size-80x120.bdcm-label-long-barcode .bdcm-label-qr svg,
    .bdcm-label-size-80x120.bdcm-label-long-barcode .bdcm-label-qr img {
        width: 33.6mm;
        height: 33.6mm;
    }

    .bdcm-label-size-80x120.bdcm-label-long-barcode .bdcm-label-barcode-section {
        padding-top: .75mm;
        padding-bottom: .85mm;
    }

    @media print {
        body.bdcm-label-print-page {
            background: #fff;
        }

        .bdcm-label-card {
            margin: .8mm auto;
        }
    }
</style>
