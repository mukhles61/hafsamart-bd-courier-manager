@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bdcm-sms-page {
            display: grid;
            gap: 18px;
        }

        .bdcm-sms-header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
        }

        .bdcm-sms-title {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        .bdcm-sms-subtitle {
            color: #64748b;
            margin-top: 6px;
        }

        .bdcm-sms-card {
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.04);
        }

        .bdcm-sms-card-header {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
            padding: 16px 18px;
            border-bottom: 1px solid #e5eaf2;
        }

        .bdcm-sms-card-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .bdcm-sms-body {
            padding: 18px;
        }

        .bdcm-sms-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .bdcm-sms-kpi {
            padding: 16px;
            border: 1px solid #e5eaf2;
            border-radius: 8px;
            background: #f8fafc;
        }

        .bdcm-sms-kpi-label {
            color: #64748b;
            font-size: 12px;
        }

        .bdcm-sms-kpi-value {
            margin-top: 6px;
            font-size: 24px;
            font-weight: 700;
        }

        .bdcm-sms-table {
            width: 100%;
            border-collapse: collapse;
        }

        .bdcm-sms-table th,
        .bdcm-sms-table td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf1f7;
            vertical-align: top;
        }

        .bdcm-sms-table th {
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            background: #f8fafc;
        }

        .bdcm-sms-input,
        .bdcm-sms-textarea {
            width: 100%;
            border: 1px solid #d7deea;
            border-radius: 6px;
            padding: 9px 10px;
            color: #0f172a;
            background: #fff;
        }

        .bdcm-sms-textarea {
            min-height: 72px;
            resize: vertical;
        }

        .bdcm-sms-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .bdcm-sms-badge-green {
            color: #047857;
            background: #dff7ea;
        }

        .bdcm-sms-badge-orange {
            color: #b45309;
            background: #fff1d6;
        }

        .bdcm-sms-vars {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .bdcm-sms-var {
            border: 1px solid #dbe3ef;
            border-radius: 999px;
            padding: 6px 10px;
            background: #f8fafc;
            color: #334155;
            font-size: 12px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .bdcm-sms-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 32px;
            margin: 0;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }

        .bdcm-sms-toggle .form-check-input {
            display: block !important;
            position: static !important;
            float: none !important;
            width: 2.5em;
            height: 1.25em;
            margin: 0;
            opacity: 1 !important;
            pointer-events: auto !important;
            cursor: pointer;
        }

        @media (max-width: 992px) {
            .bdcm-sms-header {
                display: block;
            }

            .bdcm-sms-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .bdcm-sms-table {
                min-width: 980px;
            }
        }
        @media (max-width: 767px) {
            .bdcm-sms-page {
                width: 100%;
                max-width: 100%;
                overflow-x: hidden;
            }
            .bdcm-sms-page * {
                min-width: 0;
                box-sizing: border-box;
            }
            .bdcm-sms-header {
                display: grid;
                gap: 12px;
            }
            .bdcm-sms-header .btn-list {
                display: grid;
                grid-template-columns: 1fr;
                gap: 8px;
                width: 100%;
            }
            .bdcm-sms-header .btn,
            .bdcm-sms-body .btn {
                width: 100%;
                justify-content: center;
                white-space: normal;
            }
            .bdcm-sms-card-header {
                display: grid;
                align-items: start;
            }
            .bdcm-sms-grid {
                grid-template-columns: 1fr;
            }
            .bdcm-sms-body {
                padding: 14px;
                overflow-x: hidden;
            }
            .table-responsive {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .bdcm-sms-table {
                min-width: 720px;
            }
        }
    </style>

    <div class="bd-courier-manager-page bdcm-sms-page">
        <div class="bdcm-sms-header">
            <div>
                <h1 class="bdcm-sms-title">SMS Automation</h1>
                <div class="bdcm-sms-subtitle">Control which courier status sends SMS and prepare message text. Delivery will be connected in the next phase.</div>
            </div>
            <div class="btn-list">
                <a class="btn btn-outline-primary" href="{{ $gatewaySettingsUrl }}">
                    <x-core::icon name="ti ti-plug-connected" />
                    SMS Gateway Settings
                </a>
                <button class="btn btn-primary" type="submit" form="courier-sms-template-form">
                    <x-core::icon name="ti ti-device-floppy" />
                    Save Templates
                </button>
            </div>
        </div>

        <div class="bdcm-sms-card">
            <div class="bdcm-sms-card-header">
                <h2 class="bdcm-sms-card-title">Gateway Status</h2>
                <span class="bdcm-sms-badge {{ $gatewayAvailable ? 'bdcm-sms-badge-green' : 'bdcm-sms-badge-orange' }}">
                    {{ $gatewayAvailable ? 'SMS Gateway plugin detected' : 'SMS Gateway plugin not detected' }}
                </span>
            </div>
            <div class="bdcm-sms-body">
                <div class="bdcm-sms-grid">
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">Templates</div>
                        <div class="bdcm-sms-kpi-value">{{ number_format($templates->count()) }}</div>
                    </div>
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">Enabled</div>
                        <div class="bdcm-sms-kpi-value">{{ number_format($templates->where('is_enabled', true)->count()) }}</div>
                    </div>
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">Send Once</div>
                        <div class="bdcm-sms-kpi-value">{{ number_format($templates->where('send_once', true)->count()) }}</div>
                    </div>
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">Real SMS Sending</div>
                        <div class="bdcm-sms-kpi-value">{{ $gatewayAvailable ? 'On' : 'Off' }}</div>
                    </div>
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">SMS Logs</div>
                        <div class="bdcm-sms-kpi-value">{{ number_format($logsCount) }}</div>
                    </div>
                    <div class="bdcm-sms-kpi">
                        <div class="bdcm-sms-kpi-label">Failed Logs</div>
                        <div class="bdcm-sms-kpi-value">{{ number_format($failedLogsCount) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-sms-card">
            <div class="bdcm-sms-card-header">
                <h2 class="bdcm-sms-card-title">Test SMS</h2>
                <span class="bdcm-sms-badge bdcm-sms-badge-green">Uses existing SMS Gateway</span>
            </div>
            <div class="bdcm-sms-body">
                <form method="POST" action="{{ route('steadfast.sms.test') }}">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Phone Number</label>
                            <input class="bdcm-sms-input" name="phone" placeholder="+8801712345678" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Message</label>
                            <input class="bdcm-sms-input" name="message" value="{{ old('message', 'BD Courier Manager test SMS from Hafsa Mart.') }}">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" type="submit">
                                <x-core::icon name="ti ti-send" />
                                Send Test
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="bdcm-sms-card">
            <div class="bdcm-sms-card-header">
                <h2 class="bdcm-sms-card-title">Available Variables</h2>
            </div>
            <div class="bdcm-sms-body">
                <div class="bdcm-sms-vars">
                    @foreach($variables as $variable)
                        <span class="bdcm-sms-var">{{ '{' . $variable . '}' }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <form id="courier-sms-template-form" method="POST" action="{{ route('steadfast.sms.update') }}">
            @csrf
            <div class="bdcm-sms-card">
                <div class="bdcm-sms-card-header">
                    <h2 class="bdcm-sms-card-title">Status SMS Templates</h2>
                    <span class="bdcm-sms-badge bdcm-sms-badge-orange">Prepared only, no sending yet</span>
                </div>
                <div class="table-responsive">
                    <table class="bdcm-sms-table">
                        <thead>
                            <tr>
                                <th style="width: 160px">Status</th>
                                <th style="width: 220px">Title</th>
                                <th>Template Preview</th>
                                <th style="width: 120px">SMS Enabled</th>
                                <th style="width: 120px">Send Once</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($templates as $index => $template)
                                <tr>
                                    <td>
                                        <input type="hidden" name="templates[{{ $index }}][status_key]" value="{{ $template->status_key }}">
                                        <strong>{{ $statusLabels[$template->status_key] ?? $template->status_key }}</strong>
                                        <div class="text-muted small">{{ $template->status_key }}</div>
                                    </td>
                                    <td>
                                        <input class="bdcm-sms-input" name="templates[{{ $index }}][title]" value="{{ old("templates.$index.title", $template->title) }}">
                                    </td>
                                    <td>
                                        <textarea class="bdcm-sms-textarea" name="templates[{{ $index }}][message]">{{ old("templates.$index.message", $template->message) }}</textarea>
                                    </td>
                                    <td>
                                        <label class="form-check form-switch bdcm-sms-toggle">
                                            <input type="hidden" name="templates[{{ $index }}][is_enabled]" value="0">
                                            <input class="form-check-input" type="checkbox" name="templates[{{ $index }}][is_enabled]" value="1" @checked(old("templates.$index.is_enabled", $template->is_enabled))>
                                        </label>
                                    </td>
                                    <td>
                                        <label class="form-check form-switch bdcm-sms-toggle">
                                            <input type="hidden" name="templates[{{ $index }}][send_once]" value="0">
                                            <input class="form-check-input" type="checkbox" name="templates[{{ $index }}][send_once]" value="1" @checked(old("templates.$index.send_once", $template->send_once))>
                                        </label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>
@endsection
