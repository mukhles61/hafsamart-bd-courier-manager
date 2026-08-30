<style>
    @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&family=Noto+Sans+Bengali:wght@400;600;700;800;900&display=swap");

    * {
        box-sizing: border-box;
    }

    html,
    body {
        margin: 0;
        background: #f4f4f4;
        color: #111;
        font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif;
        font-size: 14px;
        line-height: 1.4;
    }

    .bdcm-invoice-page {
        width: 210mm;
        max-width: calc(100% - 24px);
        min-height: 292mm;
        margin: 12px auto;
        padding: 12mm 13mm 8mm;
        border: 1px solid #202020;
        background: #fff;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .bdcm-invoice-page + .bdcm-invoice-page {
        page-break-before: always;
    }

    .bdcm-invoice-header {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 45mm;
        gap: 10mm;
        align-items: center;
        padding-bottom: 8mm;
        border-bottom: 2px solid #111;
    }

    .bdcm-brand {
        display: flex;
        align-items: center;
        gap: 8mm;
        min-width: 0;
    }

    .bdcm-brand-mark {
        width: 25mm;
        height: 25mm;
        flex: 0 0 25mm;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .bdcm-brand-mark img {
        width: auto;
        height: auto;
        max-width: 25mm;
        max-height: 25mm;
        object-fit: contain;
        filter: grayscale(1);
    }

    .bdcm-default-logo {
        width: 24mm;
        height: 24mm;
    }

    .bdcm-brand-title {
        font-size: 31px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .bdcm-brand-subtitle {
        margin-top: 7px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 7px;
        text-transform: uppercase;
    }

    .bdcm-invoice-title {
        margin: 0 0 8px;
        text-align: right;
        font-size: 34px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: 0;
    }

    .bdcm-invoice-meta {
        text-align: right;
        font-size: 14px;
        margin-top: 5px;
        color: #202020;
    }

    .bdcm-rounded-box,
    .bdcm-address-box,
    .bdcm-courier-box,
    .bdcm-items,
    .bdcm-print-coupon,
    .bdcm-print-terms {
        border: 1px solid #b8b8b8;
        border-radius: 6px;
        background: #fff;
        overflow: hidden;
    }

    .bdcm-address-box {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 5mm;
        margin-top: 7mm;
        border: 0;
        border-radius: 0;
        overflow: visible;
    }

    .bdcm-address-card {
        min-height: 44mm;
        padding: 7mm 6mm;
        border: 1px solid #b8b8b8;
        border-radius: 6px;
        background: #fff;
    }

    .bdcm-address-box > .bdcm-divider {
        display: none;
    }

    .bdcm-divider {
        width: 1px;
        background: #c7c7c7;
    }

    .bdcm-section-heading {
        display: flex;
        align-items: center;
        gap: 4mm;
        margin-bottom: 5mm;
        font-size: 15px;
        font-weight: 900;
        text-transform: uppercase;
    }

    .bdcm-section-heading span:not(.bdcm-icon-circle) {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .bdcm-icon-circle {
        width: 12mm;
        height: 12mm;
        border: 1.3px solid #111;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }

    .bdcm-address-name {
        margin-bottom: 3mm;
        font-size: 16px;
        font-weight: 800;
    }

    .bdcm-address-line {
        margin-top: 1.8mm;
        font-size: 14px;
        color: #171717;
        overflow-wrap: anywhere;
    }

    .bdcm-courier-box {
        display: grid;
        grid-template-columns: minmax(0, 29fr) 1px minmax(0, 42fr) 1px minmax(0, 29fr);
        align-items: stretch;
        margin-top: 7mm;
    }

    .bdcm-courier-cell {
        display: grid;
        grid-template-columns: 11mm minmax(0, 1fr);
        gap: 4mm;
        align-items: center;
        min-width: 0;
        padding: 5mm;
    }

    .bdcm-courier-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #2a2a2a;
        white-space: nowrap;
    }

    .bdcm-courier-value {
        margin-top: 2mm;
        font-size: 15px;
        font-weight: 900;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .bdcm-courier-cell:nth-child(3) .bdcm-courier-value {
        font-size: 14px;
        letter-spacing: 0;
    }

    .bdcm-items {
        width: 100%;
        margin-top: 8mm;
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
    }

    .bdcm-items th {
        padding: 4mm 5mm;
        border-bottom: 1px solid #b8b8b8;
        background: #f3f3f3;
        color: #111;
        font-size: 15px;
        font-weight: 800;
        text-align: left;
    }

    .bdcm-items th:not(:first-child),
    .bdcm-items td:not(:first-child) {
        text-align: center;
        border-left: 1px solid #c7c7c7;
    }

    .bdcm-items th:last-child,
    .bdcm-items td:last-child {
        text-align: right;
    }

    .bdcm-items td {
        padding: 6mm 5mm;
        vertical-align: middle;
        border-top: 1px solid #d4d4d4;
        font-size: 14px;
    }

    .bdcm-items tbody tr:first-child td {
        border-top: 0;
    }

    .bdcm-items .bdcm-item-name {
        width: 56%;
        font-weight: 800;
        text-align: left;
        overflow-wrap: anywhere;
        word-break: normal;
    }

    .bdcm-item-meta {
        margin-top: 2mm;
        color: #444;
        font-size: 12px;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .bdcm-summary {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 73mm;
        gap: 10mm;
        align-items: start;
        margin: 8mm 1mm 7mm;
    }

    .bdcm-payment-text,
    .bdcm-total-row {
        font-size: 14px;
    }

    .bdcm-payment-text {
        padding-top: 1mm;
        color: #111;
    }

    .bdcm-total-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 32mm;
        gap: 5mm;
        margin-bottom: 3mm;
    }

    .bdcm-total-row div:last-child {
        text-align: right;
        white-space: nowrap;
    }

    .bdcm-grand-total {
        margin-top: 3mm;
        padding-top: 3mm;
        border-top: 1.5px solid #111;
        font-size: 17px;
        font-weight: 900;
        text-transform: uppercase;
    }

    .bdcm-grand-total div:last-child {
        font-size: 18px;
        font-weight: 900;
    }

    .bdcm-print-coupon,
    .bdcm-print-terms {
        display: grid;
        grid-template-columns: 22mm minmax(0, 1fr);
        gap: 5mm;
        align-items: center;
        margin-top: 6mm;
        padding: 6mm;
        font-family: "Noto Sans Bengali", "Inter", Arial, sans-serif;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .bdcm-print-coupon::before,
    .bdcm-print-terms::before {
        content: "";
        width: 15mm;
        height: 15mm;
        justify-self: center;
        border: 1.2px solid #111;
        border-radius: 50%;
        background-position: center;
        background-repeat: no-repeat;
        background-size: 9mm 9mm;
    }

    .bdcm-print-coupon::after,
    .bdcm-print-terms::after {
        content: "";
        position: absolute;
    }

    .bdcm-print-coupon,
    .bdcm-print-terms {
        position: relative;
    }

    .bdcm-print-coupon > div,
    .bdcm-print-terms > div {
        min-width: 0;
        padding-left: 5mm;
        border-left: 1px solid #b8b8b8;
    }

    .bdcm-print-coupon::before {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='%23111' d='M8 26h48v10H8zM12 38h18v20H12zm22 0h18v20H34zM29 22H15c-6 0-8-5-6-9 2-5 8-5 13 1l7 8zm6 0h14c6 0 8-5 6-9-2-5-8-5-13 1l-7 8zM30 26h4v32h-4z'/%3E%3C/svg%3E");
    }

    .bdcm-print-terms::before {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='none' stroke='%23111' stroke-width='4' stroke-linecap='round' stroke-linejoin='round' d='M20 10h24v8H20zM16 14H8v44h48V14h-8M20 32l4 4 8-9M20 45l4 4 8-9M38 33h10M38 46h10'/%3E%3C/svg%3E");
    }

    .bdcm-print-coupon-text {
        font-size: 14px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .bdcm-print-coupon-heading {
        margin-bottom: 2mm;
        font-size: 22px;
        font-weight: 900;
        line-height: 1.35;
    }

    .bdcm-coupon-hl-box {
        display: inline-block;
        padding: 0 1.6mm;
        background: #000;
        color: #fff;
        font-weight: 900;
        border-radius: 1px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .bdcm-coupon-hl-url {
        font-weight: 900;
    }

    .bdcm-print-terms {
        align-items: start;
        font-size: 14px;
        line-height: 1.55;
    }

    .bdcm-print-terms-title {
        margin-bottom: 2mm;
        font-size: 16px;
        font-weight: 900;
    }

    .bdcm-footer-note {
        margin-top: 7mm;
        padding-top: 4mm;
        border-top: 2px solid #111;
        text-align: center;
        color: #222;
        font-size: 13px;
        font-weight: 600;
    }

    .bdcm-svg-icon {
        width: 9mm;
        height: 9mm;
        display: block;
    }

    @media screen and (max-width: 760px) {
        body {
            background: #fff;
        }

        .bdcm-invoice-page {
            max-width: 100%;
            min-height: 0;
            margin: 0;
            padding: 16px;
            border: 0;
        }

        .bdcm-invoice-header,
        .bdcm-address-box,
        .bdcm-summary {
            grid-template-columns: 1fr;
        }

        .bdcm-invoice-title,
        .bdcm-invoice-meta {
            text-align: left;
        }

        .bdcm-brand-title {
            font-size: 28px;
            white-space: normal;
        }

        .bdcm-courier-box {
            grid-template-columns: 1fr;
        }

        .bdcm-courier-box > .bdcm-divider {
            width: auto;
            height: 1px;
        }

        .bdcm-items {
            font-size: 13px;
        }

        .bdcm-summary {
            gap: 16px;
        }
    }

    @media print {
        @page {
            margin: 4mm;
            size: A4 portrait;
        }

        html,
        body {
            width: 100%;
            margin: 0;
            padding: 0;
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body.bdcm-paper-a4 {
            font-size: 12px;
            line-height: 1.28;
        }

        body.bdcm-paper-a4 .bdcm-invoice-page {
            width: auto;
            max-width: none;
            min-height: 0;
            margin: 0 auto;
            padding: 7mm 9mm 5mm;
            border-width: 1px;
            box-shadow: none;
            page-break-inside: auto;
            break-inside: auto;
            overflow: visible;
        }

        body.bdcm-paper-a4 .bdcm-invoice-page + .bdcm-invoice-page {
            page-break-before: always;
            break-before: page;
        }

        body.bdcm-paper-a4 .bdcm-invoice-page:last-child {
            page-break-after: auto;
            break-after: auto;
            margin-bottom: 0;
        }

        body.bdcm-paper-a4 .bdcm-invoice-header {
            grid-template-columns: minmax(0, 1fr) 39mm;
            gap: 7mm;
            padding-bottom: 5mm;
            border-bottom-width: 1.5px;
        }

        body.bdcm-paper-a4 .bdcm-brand {
            gap: 6mm;
        }

        body.bdcm-paper-a4 .bdcm-brand-mark {
            width: 20mm;
            height: 20mm;
            flex-basis: 20mm;
        }

        body.bdcm-paper-a4 .bdcm-brand-mark img,
        body.bdcm-paper-a4 .bdcm-default-logo {
            width: 20mm;
            height: 20mm;
            max-width: 20mm;
            max-height: 20mm;
        }

        body.bdcm-paper-a4 .bdcm-brand-title {
            font-size: 27px;
        }

        body.bdcm-paper-a4 .bdcm-brand-subtitle {
            margin-top: 5px;
            font-size: 11px;
            letter-spacing: 5.5px;
        }

        body.bdcm-paper-a4 .bdcm-invoice-title {
            margin-bottom: 5px;
            font-size: 29px;
        }

        body.bdcm-paper-a4 .bdcm-invoice-meta {
            margin-top: 3px;
            font-size: 11px;
        }

        body.bdcm-paper-a4 .bdcm-address-box {
            gap: 4mm;
            margin-top: 5mm;
        }

        body.bdcm-paper-a4 .bdcm-address-card {
            min-height: 35mm;
            padding: 5mm;
        }

        body.bdcm-paper-a4 .bdcm-section-heading {
            gap: 3mm;
            margin-bottom: 3.5mm;
            font-size: 12px;
        }

        body.bdcm-paper-a4 .bdcm-icon-circle {
            width: 9mm;
            height: 9mm;
        }

        body.bdcm-paper-a4 .bdcm-svg-icon {
            width: 6.5mm;
            height: 6.5mm;
        }

        body.bdcm-paper-a4 .bdcm-address-name {
            margin-bottom: 2mm;
            font-size: 13px;
        }

        body.bdcm-paper-a4 .bdcm-address-line {
            margin-top: 1.1mm;
            font-size: 11px;
            line-height: 1.25;
        }

        body.bdcm-paper-a4 .bdcm-courier-box {
            margin-top: 5mm;
        }

        body.bdcm-paper-a4 .bdcm-courier-cell {
            grid-template-columns: 8mm minmax(0, 1fr);
            gap: 3mm;
            padding: 3.5mm;
        }

        body.bdcm-paper-a4 .bdcm-courier-label {
            font-size: 9px;
        }

        body.bdcm-paper-a4 .bdcm-courier-value {
            margin-top: 1mm;
            font-size: 12px;
        }

        body.bdcm-paper-a4 .bdcm-courier-cell:nth-child(3) .bdcm-courier-value {
            font-size: 11px;
        }

        body.bdcm-paper-a4 .bdcm-items {
            margin-top: 5mm;
            page-break-inside: auto;
            break-inside: auto;
        }

        body.bdcm-paper-a4 .bdcm-items tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        body.bdcm-paper-a4 .bdcm-items th {
            padding: 2.4mm 3mm;
            font-size: 11px;
        }

        body.bdcm-paper-a4 .bdcm-items td {
            padding: 2.6mm 3mm;
            font-size: 10.5px;
            line-height: 1.22;
        }

        body.bdcm-paper-a4 .bdcm-item-meta {
            margin-top: .8mm;
            font-size: 9px;
            line-height: 1.18;
        }

        body.bdcm-paper-a4 .bdcm-summary {
            grid-template-columns: minmax(0, 1fr) 62mm;
            gap: 6mm;
            margin: 4.5mm .5mm 3mm;
        }

        body.bdcm-paper-a4 .bdcm-payment-text,
        body.bdcm-paper-a4 .bdcm-total-row {
            font-size: 11px;
        }

        body.bdcm-paper-a4 .bdcm-total-row {
            grid-template-columns: minmax(0, 1fr) 26mm;
            gap: 3mm;
            margin-bottom: 1.4mm;
        }

        body.bdcm-paper-a4 .bdcm-grand-total {
            margin-top: 1.8mm;
            padding-top: 1.8mm;
            font-size: 13px;
        }

        body.bdcm-paper-a4 .bdcm-grand-total div:last-child {
            font-size: 14px;
        }

        body.bdcm-paper-a4 .bdcm-print-coupon,
        body.bdcm-paper-a4 .bdcm-print-terms {
            grid-template-columns: 15mm minmax(0, 1fr);
            gap: 3mm;
            margin-top: 3.5mm;
            padding: 3.5mm;
        }

        body.bdcm-paper-a4 .bdcm-print-coupon::before,
        body.bdcm-paper-a4 .bdcm-print-terms::before {
            width: 10mm;
            height: 10mm;
            background-size: 6mm 6mm;
        }

        body.bdcm-paper-a4 .bdcm-print-coupon > div,
        body.bdcm-paper-a4 .bdcm-print-terms > div {
            padding-left: 3mm;
        }

        body.bdcm-paper-a4 .bdcm-print-coupon-text {
            font-size: 11px;
            line-height: 1.32;
        }

        body.bdcm-paper-a4 .bdcm-print-coupon-heading {
            margin-bottom: 1mm;
            font-size: 15px;
            line-height: 1.2;
        }

        body.bdcm-paper-a4 .bdcm-print-terms {
            font-size: 10.5px;
            line-height: 1.3;
        }

        body.bdcm-paper-a4 .bdcm-print-terms-title {
            margin-bottom: 1mm;
            font-size: 12px;
        }

        body.bdcm-paper-a4 .bdcm-footer-note {
            margin-top: 3mm;
            padding-top: 2mm;
            border-top-width: 1.5px;
            font-size: 10px;
        }

        body.bdcm-paper-a4 .bdcm-invoice-page > :last-child {
            margin-bottom: 0;
        }
    }

    @media print {
        body.bdcm-paper-a5 {
            font-size: 9px;
            line-height: 1.25;
        }

        body.bdcm-paper-a5 .bdcm-invoice-page {
            min-height: 0;
            margin: 3mm;
            padding: 5mm 7mm 4mm;
            border-width: 1px;
            page-break-inside: auto;
            break-inside: auto;
        }

        body.bdcm-paper-a5 .bdcm-invoice-header {
            grid-template-columns: minmax(0, 1fr) 28mm;
            gap: 5mm;
            padding-bottom: 4mm;
            border-bottom-width: 1.3px;
        }

        body.bdcm-paper-a5 .bdcm-brand {
            gap: 4mm;
        }

        body.bdcm-paper-a5 .bdcm-brand-mark {
            width: 15mm;
            height: 15mm;
            flex-basis: 15mm;
        }

        body.bdcm-paper-a5 .bdcm-brand-mark img,
        body.bdcm-paper-a5 .bdcm-default-logo {
            width: 15mm;
            height: 15mm;
            max-width: 15mm;
            max-height: 15mm;
        }

        body.bdcm-paper-a5 .bdcm-brand-title {
            font-size: 18px;
        }

        body.bdcm-paper-a5 .bdcm-brand-subtitle {
            margin-top: 3px;
            font-size: 7px;
            letter-spacing: 3.6px;
        }

        body.bdcm-paper-a5 .bdcm-invoice-title {
            margin-bottom: 3px;
            font-size: 21px;
        }

        body.bdcm-paper-a5 .bdcm-invoice-meta {
            margin-top: 2px;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-address-box {
            gap: 3mm;
            margin-top: 4mm;
        }

        body.bdcm-paper-a5 .bdcm-address-card {
            min-height: 30mm;
            padding: 4mm;
            border-radius: 4px;
        }

        body.bdcm-paper-a5 .bdcm-section-heading {
            gap: 2mm;
            margin-bottom: 3mm;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-icon-circle {
            width: 7mm;
            height: 7mm;
            border-width: 1px;
        }

        body.bdcm-paper-a5 .bdcm-svg-icon {
            width: 5mm;
            height: 5mm;
        }

        body.bdcm-paper-a5 .bdcm-address-name {
            margin-bottom: 1.5mm;
            font-size: 9px;
        }

        body.bdcm-paper-a5 .bdcm-address-line {
            margin-top: 1mm;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-courier-box {
            margin-top: 4mm;
            border-radius: 4px;
            grid-template-columns: minmax(0, 29fr) 1px minmax(0, 42fr) 1px minmax(0, 29fr);
        }

        body.bdcm-paper-a5 .bdcm-courier-cell {
            grid-template-columns: 6mm minmax(0, 1fr);
            gap: 2mm;
            padding: 3mm 2.5mm;
        }

        body.bdcm-paper-a5 .bdcm-courier-label {
            font-size: 6px;
        }

        body.bdcm-paper-a5 .bdcm-courier-value {
            margin-top: .8mm;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-courier-cell:nth-child(3) .bdcm-courier-value {
            font-size: 7px;
        }

        body.bdcm-paper-a5 .bdcm-items {
            margin-top: 4mm;
            border-radius: 4px;
        }

        body.bdcm-paper-a5 .bdcm-items th {
            padding: 2mm 2.5mm;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-items td {
            padding: 3mm 2.5mm;
            font-size: 7.5px;
        }

        body.bdcm-paper-a5 .bdcm-item-meta {
            margin-top: 1mm;
            font-size: 6px;
        }

        body.bdcm-paper-a5 .bdcm-summary {
            grid-template-columns: minmax(0, 1fr) 45mm;
            gap: 5mm;
            margin: 4mm .5mm 3mm;
        }

        body.bdcm-paper-a5 .bdcm-payment-text,
        body.bdcm-paper-a5 .bdcm-total-row {
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-total-row {
            grid-template-columns: minmax(0, 1fr) 18mm;
            gap: 2mm;
            margin-bottom: 1.2mm;
        }

        body.bdcm-paper-a5 .bdcm-grand-total {
            margin-top: 1.8mm;
            padding-top: 1.8mm;
            font-size: 9px;
        }

        body.bdcm-paper-a5 .bdcm-grand-total div:last-child {
            font-size: 10px;
        }

        body.bdcm-paper-a5 .bdcm-print-coupon,
        body.bdcm-paper-a5 .bdcm-print-terms {
            grid-template-columns: 12mm minmax(0, 1fr);
            gap: 2.5mm;
            margin-top: 3mm;
            padding: 3mm;
            border-radius: 4px;
        }

        body.bdcm-paper-a5 .bdcm-print-coupon::before,
        body.bdcm-paper-a5 .bdcm-print-terms::before {
            width: 8mm;
            height: 8mm;
            background-size: 5mm 5mm;
        }

        body.bdcm-paper-a5 .bdcm-print-coupon > div,
        body.bdcm-paper-a5 .bdcm-print-terms > div {
            padding-left: 2.5mm;
        }

        body.bdcm-paper-a5 .bdcm-print-coupon-text,
        body.bdcm-paper-a5 .bdcm-print-terms {
            font-size: 7px;
            line-height: 1.35;
        }

        body.bdcm-paper-a5 .bdcm-print-coupon-heading {
            margin-bottom: 0.8mm;
            font-size: 11px;
            font-weight: 900;
        }

        body.bdcm-paper-a5 .bdcm-print-terms-title {
            margin-bottom: 1mm;
            font-size: 8px;
        }

        body.bdcm-paper-a5 .bdcm-footer-note {
            margin-top: 3mm;
            padding-top: 2mm;
            border-top-width: 1.3px;
            font-size: 7px;
        }
    }
</style>
