<style>
    /* Modal Styles */
    #errorModal {
        display: none;
        /* Hidden by default */
        position: absolute;
        /* Sit on top */
        left: 0;
        top: 0;
        width: 100%;
        /* Full width */
        height: 100%;
        /* Full height */
        background-color: rgba(0, 0, 0, 0.4);
        /* Black w/ opacity */
        display: flex;
        /* Use flexbox for centering */
        align-items: center;
        /* Center vertically */
        justify-content: center;
        /* Center horizontally */
        animation: fadeIn 0.5s;
        /* Animation for showing modal */
    }

    /* Modal Content Box */
    #errorModal .modal-content {
        background-color: #fefefe;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 800px;
        /* Set a maximum width */
        max-height: 70%;
        /* Set a maximum height */
        overflow-y: auto;
        /* Enable vertical scroll if needed */
        overflow-x: auto;
        /* Enable horizontal scroll */
        border-radius: 8px;
        /* Add rounded corners */
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        /* Add a shadow effect */
    }

    /* Close Button */
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
    }

    .close:hover,
    .close:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
    }

    #errorModal .pre {
        background-color: #1e1e1e;
        /* Black background */
        color: #d4d4d4;
        /* Light text for contrast */
        padding: 10px;
        border-radius: 5px;
        font-size: 14px;
        overflow-y: auto;
        /* Enable horizontal scrolling if needed */
    }

    /* Keyframes for fadeIn effect */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    .search-input {
        position: relative;
        width: 100%;
        display: flex;
        align-items: center;
    }

    #searchInput {
        width: 100%;
        padding: 10px 15px;
        border-radius: 32px;
        border: 1px solid #ccc;
        font-size: 16px;
        transition: all 0.3s ease;
    }

    #searchInput:focus {
        border-color: #007bff;
        box-shadow: 0 0 8px rgba(0, 123, 255, 0.25);
        outline: none;
    }

    .search-btn {
        background-color: #007bff;
        border: none;
        border-radius: 50%;
        padding: 10px;
        margin-left: 10px;
        width: 45px;
        height: 45px;
        cursor: pointer;
        transition: background-color 0.3s ease, transform 0.3s ease;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .search-btn i {
        color: #fff;
        font-size: 18px;
    }

    .search-btn:hover {
        background-color: #0056b3;
        transform: scale(1.1);
    }

    .search-btn:focus {
        outline: none;
    }


    .form-check {
        background-color: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #ddd;
        margin-bottom: 15px;
        position: relative;
        cursor: pointer;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
    }

    .form-check:hover {
        background-color: #e9ecef;
        border-color: #ced4da;
    }

    .form-check-input {
        display: none;
        /* Hide default checkbox */
    }

    .form-check-icon {
        width: 24px;
        height: 24px;
        display: flex;
        justify-content: center;
        align-items: center;
        border: 2px solid #ddd;
        border-radius: 5px;
        margin-right: 10px;
        transition: all 0.3s ease;
    }

    .form-check-icon i {
        display: none;
        color: #0d6efd;
    }

    .form-check-input:checked~.form-check-icon {
        border-color: #0d6efd;
        background-color: #e9ecef;
    }

    .form-check-input:checked~.form-check-icon i {
        display: inline;
    }

    .form-check-label {
        font-size: 1.1rem;
        font-weight: 500;
        color: #495057;
        margin: 0;
    }

    .balance-button {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        padding: 8px 15px;
        border-radius: 5px;
        background-color: #28a745;
        color: #ffffff;
        border: 1px solid #28a745;
        font-size: 14px;
        font-weight: bold;
        cursor: pointer;
        overflow: hidden;
        transition: background-color 0.3s ease;
        white-space: nowrap;
    }


    .balance-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin-right: 8px;
        padding: 8px 12px;
        font-weight: bold;
        transition: transform 0.5s ease, opacity 0.5s ease;
        opacity: 1;
        color: #28a745;
        border-radius: 5px;
        background: white;
        font-size: xx-large;
    }

    .balance-text {
        transition: opacity 0.5s ease;
        font-size: 14px;
        line-height: 1.2;
    }

    /* Loading animation */
    .balance-button.loading .balance-icon {
        animation: fadeInOut 1s infinite;
    }

    /* Keyframes for fade animation */
    @keyframes fadeInOut {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.5;
        }
    }

    /* Hide text and slide icon to cover the button */
    .balance-loaded .balance-text {
        opacity: 0;
    }

    .balance-loaded .balance-icon {
        transform: translateX(320%);
        /* Slide icon to cover the text */
        margin-right: 0;
    }

    /* Balance amount styling */
    /* Balance amount styling */
    .balance-amount {
        position: absolute;
        top: auto;
        left: 50%;
        transform: translateX(-150px);
        color: white;
        opacity: 0;
        transition: opacity 0.3s ease, transform 0.5s ease;
        display: flex;
        justify-content: center;
        align-items: center;
    }


    .symbole {
        position: relative;
        font-size: x-large;
        padding-right: 3px;
        top: -2px;
    }

    .dropdown-submenu .dropdown-menu {

        display: none;
        /* Initially hidden */
    }

    .result-section {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .fraud-result-card {
        background: lightgray;
        border-radius: 20px;
        border: solid 1px gray;
        display: block;
    }

    .fraud-result-header h3 {
        flex-wrap: wrap;
        word-break: break-word;
        font-size: 1.1rem;
    }

    .fraud-section-card {
        background: white;
        border-radius: 20px;
        border: solid 1px gray;
    }

    .fraud-section-card h3,
    .fraud-reports-header h4 {
        margin-bottom: 12px !important;
    }

    .fraud-table-wrap {
        width: 100%;
        overflow-x: hidden;
    }

    .fraud-table {
        width: 100%;
        table-layout: fixed;
        margin-bottom: 0;
    }

    .fraud-table th,
    .fraud-table td {
        padding: 8px 6px;
        font-size: 13px;
        vertical-align: middle;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .fraud-table th {
        white-space: normal;
    }

    .fraud-table-api th:nth-child(1),
    .fraud-table-api td:nth-child(1) {
        width: 44%;
    }

    .fraud-table-api th:nth-child(2),
    .fraud-table-api td:nth-child(2),
    .fraud-table-api th:nth-child(3),
    .fraud-table-api td:nth-child(3),
    .fraud-table-api th:nth-child(4),
    .fraud-table-api td:nth-child(4) {
        width: 12%;
        text-align: center;
    }

    .fraud-table-api th:nth-child(5),
    .fraud-table-api td:nth-child(5) {
        width: 20%;
        text-align: center;
    }

    .fraud-courier-cell,
    .fraud-report-courier {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    .fraud-courier-cell span,
    .fraud-report-courier span {
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .fraud-courier-cell-api {
        justify-content: center;
    }

    .fraud-courier-logo,
    .fraud-report-logo {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        object-fit: contain;
        background: #fff;
        border: 1px solid #d9dee3;
        padding: 4px;
        flex-shrink: 0;
    }

    .fraud-courier-logo-horizontal {
        width: 100%;
        max-width: 100%;
        height: 50px;
        border-radius: 10px;
        object-fit: contain;
        padding: 4px 6px;
    }

    .fraud-courier-logo-placeholder {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        color: #6c757d;
        background: #f1f3f5;
    }

    .fraud-courier-fallback-name {
        display: inline-block;
        width: 100%;
        text-align: left;
    }

    .fraud-summary {
        display: flex;
        flex-wrap: nowrap;
        gap: 8px;
        margin-top: 16px;
        align-items: center;
    }

    .fraud-summary-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        border-radius: 999px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1;
    }

    .fraud-summary-chip-total {
        background: #e2e8f0;
        color: #334155;
    }

    .fraud-summary-chip-success {
        background: #dcfce7;
        color: #166534;
    }

    .fraud-summary-chip-cancel {
        background: #fee2e2;
        color: #b91c1c;
    }

    .fraud-success-rate-banner {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-top: 14px;
        padding: 16px 18px;
        border: 1px solid #bbf7d0;
        border-radius: 14px;
        background: linear-gradient(90deg, #f0fdf4 0%, #ecfdf5 100%);
        color: #166534;
    }

    .fraud-success-rate-icon {
        width: 36px;
        height: 36px;
        border-radius: 12px;
        background: #dcfce7;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .fraud-success-rate-icon svg {
        width: 20px;
        height: 20px;
    }

    .fraud-success-rate-title {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
    }

    .fraud-success-rate-text {
        margin-top: 4px;
        font-size: 14px;
        color: #15803d;
    }

    .fraud-reports {
        margin-top: 20px;
    }

    .fraud-reports-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
    }

    .fraud-report-card {
        border: 1px solid #d9dee3;
        border-radius: 14px;
        padding: 14px;
        background: #f8f9fa;
    }

    .fraud-report-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }

    .fraud-report-date {
        font-size: 12px;
        color: #6c757d;
        margin-top: 4px;
    }

    .fraud-report-details {
        margin-bottom: 0;
        color: #343a40;
        word-break: break-word;
    }

    .fraud-empty-state {
        border: 1px dashed #ced4da;
        border-radius: 12px;
        padding: 18px;
        text-align: center;
        color: #6c757d;
        background: #f8f9fa;
    }

    @media (max-width: 767px) {

        .fraud-table th,
        .fraud-table td {
            padding: 6px 4px;
            font-size: 11px;
        }

        .fraud-courier-cell,
        .fraud-report-courier {
            gap: 6px;
        }

        .fraud-courier-logo,
        .fraud-report-logo {
            width: 24px;
            height: 24px;
            padding: 2px;
        }

        .fraud-courier-logo-horizontal {
            width: 100%;
            height: 22px;
            padding: 2px 4px;
        }

        .fraud-courier-logo-placeholder {
            font-size: 9px;
        }

        .fraud-summary {
            gap: 6px;
        }

        .fraud-summary-chip {
            font-size: 11px;
            padding: 7px 10px;
        }

        .fraud-success-rate-banner {
            gap: 10px;
            padding: 12px;
        }

        .fraud-success-rate-icon {
            width: 30px;
            height: 30px;
            border-radius: 10px;
        }

        .fraud-success-rate-icon svg {
            width: 16px;
            height: 16px;
        }

        .fraud-success-rate-title {
            font-size: 14px;
        }

        .fraud-success-rate-text {
            font-size: 12px;
        }

        .fraud-result-card {
            padding: 12px !important;
        }

        .fraud-section-card {
            padding: 12px !important;
        }

        .fraud-report-top {
            flex-direction: column;
        }

        .fraud-summary .badge {
            width: 100%;
            text-align: left;
            white-space: normal;
        }

        .fraud-reports-grid {
            grid-template-columns: 1fr;
        }
    }


    /* Show balance amount */
    .balance-loaded .balance-amount {
        opacity: 1;
        transform: translateX(-50px);
    }

    @media (max-width: 400px) {

        .result-section .markdown>table>:not(caption)>*>*,
        .result-section .table>:not(caption)>*>* {
            padding: 5px;
        }

        .result-section .badge {
            letter-spacing: normal !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            white-space: normal !important;
            text-transform: none !important;
        }
    }
</style>
