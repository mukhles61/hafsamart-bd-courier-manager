@extends('core/base::layouts.master')

@section('content')
    <style>
        .bdcm-fraud-page {
            display: grid;
            gap: 18px;
        }

        .bdcm-fraud-header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
        }

        .bdcm-fraud-title {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        .bdcm-fraud-subtitle {
            color: #64748b;
            margin-top: 6px;
        }

        .bdcm-fraud-card {
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.04);
        }

        .bdcm-fraud-card-header {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
            padding: 16px 18px;
            border-bottom: 1px solid #e5eaf2;
        }

        .bdcm-fraud-card-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .bdcm-fraud-body {
            padding: 18px;
        }

        .bdcm-fraud-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }

        .bdcm-fraud-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .bdcm-fraud-kpi {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 16px;
            border: 1px solid #e5eaf2;
            border-radius: 8px;
            background: #f8fafc;
        }

        .bdcm-fraud-icon {
            display: inline-flex;
            width: 42px;
            height: 42px;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: #206bc4;
            background: #e7f0ff;
            font-size: 20px;
            flex: 0 0 auto;
        }

        .bdcm-fraud-icon.green {
            color: #0f8f49;
            background: #dff7ea;
        }

        .bdcm-fraud-icon.orange {
            color: #b45309;
            background: #fff1d6;
        }

        .bdcm-fraud-kpi-label {
            color: #64748b;
            font-size: 12px;
        }

        .bdcm-fraud-kpi-value {
            margin-top: 4px;
            font-size: 22px;
            font-weight: 700;
        }

        .bdcm-fraud-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
            gap: 14px;
            align-items: end;
        }

        .bdcm-fraud-result {
            display: grid;
            gap: 12px;
        }

        .bdcm-fraud-report-shell {
            border: 1px solid #dbe3ef;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
        }

        .bdcm-fraud-report-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
            padding: 16px 18px;
            background: #f8fafc;
            border-bottom: 1px solid #e5eaf2;
        }

        .bdcm-fraud-phone {
            display: flex;
            gap: 10px;
            align-items: center;
            font-size: 18px;
            font-weight: 700;
        }

        .bdcm-fraud-report-body {
            padding: 16px 18px;
            display: grid;
            gap: 14px;
        }

        .bdcm-fraud-api-title {
            font-weight: 700;
            color: #0f172a;
        }

        .bdcm-fraud-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .bdcm-fraud-table th {
            padding: 10px 12px;
            background: #f8fafc;
            border-bottom: 1px solid #dbe3ef;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .bdcm-fraud-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #edf1f7;
            vertical-align: middle;
        }

        .bdcm-courier-logo-box {
            display: inline-flex;
            width: 180px;
            height: 48px;
            align-items: center;
            justify-content: center;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            background: #fff;
        }

        .bdcm-courier-logo-box img {
            max-width: 145px;
            max-height: 34px;
            object-fit: contain;
        }

        .bdcm-courier-logo-fallback {
            font-weight: 700;
            color: #0f172a;
        }

        .bdcm-fraud-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .bdcm-fraud-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            padding: 8px 13px;
            font-weight: 700;
            background: #edf2f7;
            color: #334155;
        }

        .bdcm-fraud-pill.green {
            background: #dcfce7;
            color: #15803d;
        }

        .bdcm-fraud-pill.red {
            background: #fee2e2;
            color: #b91c1c;
        }

        .bdcm-risk-box {
            display: flex;
            gap: 14px;
            align-items: center;
            border-radius: 10px;
            padding: 16px;
        }

        .bdcm-risk-box.safe {
            background: #ecfdf3;
            border: 1px solid #b7efc8;
            color: #166534;
        }

        .bdcm-risk-box.medium {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        .bdcm-risk-box.high {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .bdcm-risk-icon {
            width: 42px;
            height: 42px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, .65);
            flex: 0 0 auto;
            font-size: 22px;
        }

        .bdcm-risk-title {
            margin-bottom: 2px;
            font-size: 16px;
            font-weight: 700;
        }

        .bdcm-fraud-empty {
            padding: 18px;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            color: #64748b;
            text-align: center;
            background: #f8fafc;
        }

        .bdcm-fraud-details {
            border: 1px solid #e5eaf2;
            border-radius: 8px;
            padding: 10px 12px;
        }

        .bdcm-fraud-details summary {
            cursor: pointer;
            font-weight: 700;
            color: #475569;
        }

        .bdcm-plan-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }

        .bdcm-plan-card {
            padding: 14px;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            background: #f8fafc;
        }

        .bdcm-plan-card.highlight {
            background: #e7f0ff;
            border-color: #b7cff8;
        }

        .bdcm-plan-label {
            color: #64748b;
            font-size: 12px;
        }

        .bdcm-plan-value {
            margin-top: 5px;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }

        .bdcm-plan-progress {
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }

        .bdcm-plan-progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: #206bc4;
        }

        .bdcm-fraud-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .bdcm-fraud-mini {
            padding: 12px;
            border: 1px solid #e5eaf2;
            border-radius: 8px;
            background: #f8fafc;
        }

        .bdcm-fraud-mini span {
            display: block;
            color: #64748b;
            font-size: 12px;
        }

        .bdcm-fraud-mini strong {
            display: block;
            margin-top: 4px;
            font-size: 20px;
        }

        .bdcm-fraud-json {
            max-height: 280px;
            overflow: auto;
            padding: 12px;
            border-radius: 8px;
            background: #0f172a;
            color: #e5e7eb;
            font-size: 12px;
        }

        @media (max-width: 992px) {
            .bdcm-fraud-header,
            .bdcm-fraud-two {
                display: block;
            }

            .bdcm-fraud-grid,
            .bdcm-fraud-summary,
            .bdcm-fraud-form-grid,
            .bdcm-plan-grid {
                grid-template-columns: 1fr;
            }

            .bdcm-fraud-table {
                min-width: 620px;
            }

            .bdcm-fraud-table-wrap {
                overflow-x: auto;
            }

            .bdcm-fraud-two .bdcm-fraud-card + .bdcm-fraud-card {
                margin-top: 18px;
            }
        }
    </style>

    @php
        $isEnabled = (bool) ($config->bdcourier_API ?? false);
        $hasAuth = filled($config->bdcourier_auth ?? null);
        $usageOk = (bool) ($lastUsageResult['ok'] ?? false);
        $testOk = (bool) ($lastTestResult['ok'] ?? false);
        $normalizedResult = $lastTestResult['normalized'] ?? [];
        $normalized = $normalizedResult['summary'] ?? null;
        $courierReports = $normalizedResult['couriers'] ?? [];
        $fraudReports = $normalizedResult['reports'] ?? [];
        $successRatio = (float) ($normalized['success_ratio'] ?? 0);
        $riskTone = $successRatio >= 80 ? 'safe' : ($successRatio >= 50 ? 'medium' : 'high');
        $riskTitle = $riskTone === 'safe' ? 'High Success Rate' : ($riskTone === 'medium' ? 'Needs Review' : 'High Risk Customer');
        $riskMessage = $riskTone === 'safe'
            ? 'This customer appears safe based on previous delivery records.'
            : ($riskTone === 'medium'
                ? 'This customer has mixed delivery history. Review before sending to courier.'
                : 'This customer has a weak delivery record. Confirm manually before dispatch.');
        $riskIcon = $riskTone === 'safe' ? 'ti ti-shield-check' : ($riskTone === 'medium' ? 'ti ti-alert-triangle' : 'ti ti-shield-x');
        $planData = is_array($lastUsageResult['data'] ?? null) ? ($lastUsageResult['data']['data'] ?? $lastUsageResult['data']) : [];
        $paidLimit = (int) ($planData['paid_limit'] ?? 0);
        $paidCalls = (int) ($planData['paid_calls'] ?? 0);
        $apiCalls = (int) ($planData['api_calls'] ?? 0);
        $totalLimit = (int) (($planData['api_calls'] ?? 0) + ($planData['paid_limit'] ?? 0));
        $usedTotal = $apiCalls + $paidCalls;
        $usagePercent = $totalLimit > 0 ? min(100, round(($usedTotal / $totalLimit) * 100)) : 0;
    @endphp

    <div class="bdcm-fraud-page">
        <div class="bdcm-fraud-header">
            <div>
                <h1 class="bdcm-fraud-title">Fraud Check</h1>
                <div class="bdcm-fraud-subtitle">Configure bdcourier API, test customer risk, and check account usage status.</div>
            </div>
            <div class="btn-list">
                <form method="POST" action="{{ route('steadfast.fraud.usage') }}">
                    @csrf
                    <button class="btn btn-outline-primary" type="submit">
                        <x-core::icon name="ti ti-activity" />
                        Check Plan / Usage
                    </button>
                </form>
                <button class="btn btn-primary" type="submit" form="bdcm-fraud-settings-form">
                    <x-core::icon name="ti ti-device-floppy" />
                    Save Settings
                </button>
            </div>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="bdcm-fraud-grid">
            <div class="bdcm-fraud-kpi">
                <span class="bdcm-fraud-icon {{ $isEnabled ? 'green' : 'orange' }}">
                    <x-core::icon name="ti ti-shield-check" />
                </span>
                <div>
                    <div class="bdcm-fraud-kpi-label">API Status</div>
                    <div class="bdcm-fraud-kpi-value">{{ $isEnabled ? 'Enabled' : 'Disabled' }}</div>
                </div>
            </div>
            <div class="bdcm-fraud-kpi">
                <span class="bdcm-fraud-icon {{ $hasAuth ? 'green' : 'orange' }}">
                    <x-core::icon name="ti ti-key" />
                </span>
                <div>
                    <div class="bdcm-fraud-kpi-label">Auth Token</div>
                    <div class="bdcm-fraud-kpi-value">{{ $hasAuth ? 'Saved' : 'Missing' }}</div>
                </div>
            </div>
            <div class="bdcm-fraud-kpi">
                <span class="bdcm-fraud-icon {{ $usageOk ? 'green' : 'orange' }}">
                    <x-core::icon name="ti ti-chart-bar" />
                </span>
                <div>
                    <div class="bdcm-fraud-kpi-label">Plan / Usage</div>
                    <div class="bdcm-fraud-kpi-value">{{ $usageOk ? 'Available' : 'Check Needed' }}</div>
                </div>
            </div>
        </div>

        <div class="bdcm-fraud-two">
            <div class="bdcm-fraud-card">
                <div class="bdcm-fraud-card-header">
                    <h2 class="bdcm-fraud-card-title">API Configuration</h2>
                    <span class="badge {{ $isEnabled ? 'bg-success' : 'bg-warning' }}">{{ $isEnabled ? 'Active' : 'Inactive' }}</span>
                </div>
                <div class="bdcm-fraud-body">
                    <form id="bdcm-fraud-settings-form" method="POST" action="{{ route('steadfast.fraud.update') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-check form-switch">
                                <input type="hidden" name="bdcourier_API" value="0">
                                <input class="form-check-input" name="bdcourier_API" type="checkbox" value="1" @checked($isEnabled)>
                                <span class="form-check-label">Enable bdcourier fraud API</span>
                            </label>
                        </div>
                        <div>
                            <label class="form-label">bdcourier Auth Token</label>
                            <input class="form-control" name="bdcourier_auth" type="password" value="{{ old('bdcourier_auth', $config->bdcourier_auth) }}" autocomplete="off" placeholder="Bearer token from bdcourier">
                        </div>
                    </form>
                </div>
            </div>

            <div class="bdcm-fraud-card">
                <div class="bdcm-fraud-card-header">
                    <h2 class="bdcm-fraud-card-title">Test Fraud Check</h2>
                    <span class="badge bg-primary">Live API</span>
                </div>
                <div class="bdcm-fraud-body">
                    <form method="POST" action="{{ route('steadfast.fraud.test') }}">
                        @csrf
                        <div class="bdcm-fraud-form-grid">
                            <div>
                                <label class="form-label">Phone Number</label>
                                <input class="form-control" name="phone" value="{{ old('phone', $testPhone) }}" placeholder="01712345678">
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <x-core::icon name="ti ti-search" />
                                Run Fraud Check
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if ($lastUsageResult)
            <div class="bdcm-fraud-card">
                <div class="bdcm-fraud-card-header">
                    <h2 class="bdcm-fraud-card-title">Plan / Usage Status</h2>
                    <span class="badge {{ $usageOk ? 'bg-success' : 'bg-warning' }}">
                        {{ $usageOk ? 'Connected' : 'Not available' }}
                    </span>
                </div>
                <div class="bdcm-fraud-body bdcm-fraud-result">
                    <div>{{ $lastUsageResult['message'] ?? 'No message returned.' }}</div>
                    @if (! empty($lastUsageResult['endpoint']))
                        <div class="text-muted">Endpoint: {{ $lastUsageResult['endpoint'] }}</div>
                    @endif
                    @if ($usageOk && ! empty($planData))
                        <div class="bdcm-plan-grid">
                            <div class="bdcm-plan-card highlight">
                                <div class="bdcm-plan-label">Plan Name</div>
                                <div class="bdcm-plan-value">{{ $planData['plan_name'] ?? 'Unknown' }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Status</div>
                                <div class="bdcm-plan-value">{{ ucfirst($planData['status'] ?? 'unknown') }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Days Remaining</div>
                                <div class="bdcm-plan-value">{{ number_format((int) ($planData['days_remaining'] ?? 0)) }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Expires At</div>
                                <div class="bdcm-plan-value">{{ $planData['expires_at'] ?? ($planData['next_due_date'] ?? '-') }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Free Calls Used</div>
                                <div class="bdcm-plan-value">{{ number_format($apiCalls) }} / {{ number_format((int) ($planData['api_calls_limit'] ?? $apiCalls)) }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Paid Calls Used</div>
                                <div class="bdcm-plan-value">{{ number_format($paidCalls) }} / {{ number_format($paidLimit) }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Remaining Paid Calls</div>
                                <div class="bdcm-plan-value">{{ number_format((int) ($planData['remaining_paid_calls'] ?? 0)) }}</div>
                            </div>
                            <div class="bdcm-plan-card">
                                <div class="bdcm-plan-label">Price</div>
                                <div class="bdcm-plan-value">{{ number_format((float) ($planData['price'] ?? 0), 2) }}</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex justify-content-between mb-1">
                                <strong>Usage Progress</strong>
                                <span>{{ $usagePercent }}%</span>
                            </div>
                            <div class="bdcm-plan-progress"><span style="width: {{ $usagePercent }}%"></span></div>
                        </div>
                    @endif
                    <details class="bdcm-fraud-details">
                        <summary>Developer response</summary>
                        <pre class="bdcm-fraud-json mt-3">{{ json_encode($lastUsageResult['data'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    </details>
                </div>
            </div>
        @endif

        @if ($lastTestResult)
            <div class="bdcm-fraud-card">
                <div class="bdcm-fraud-card-header">
                    <h2 class="bdcm-fraud-card-title">Latest Fraud Test</h2>
                    <span class="badge {{ $testOk ? 'bg-success' : 'bg-danger' }}">
                        {{ $testOk ? 'Success' : 'Failed' }}
                    </span>
                </div>
                <div class="bdcm-fraud-body bdcm-fraud-result">
                    <div>{{ $lastTestResult['message'] ?? 'No message returned.' }}</div>
                    @if ($normalized)
                        <div class="bdcm-fraud-report-shell">
                            <div class="bdcm-fraud-report-head">
                                <div class="bdcm-fraud-phone">
                                    <x-core::icon name="ti ti-phone" />
                                    Phone Number: {{ $testPhone }}
                                </div>
                                <span class="badge {{ $riskTone === 'safe' ? 'bg-success' : ($riskTone === 'medium' ? 'bg-warning' : 'bg-danger') }}">
                                    {{ $riskTitle }}: {{ number_format($successRatio, 2) }}%
                                </span>
                            </div>

                            <div class="bdcm-fraud-report-body">
                                <div class="bdcm-fraud-api-title">From API</div>

                                <div class="bdcm-fraud-table-wrap">
                                    <table class="bdcm-fraud-table">
                                        <thead>
                                            <tr>
                                                <th>Courier</th>
                                                <th class="text-center">Total</th>
                                                <th class="text-center">Success</th>
                                                <th class="text-center">Cancel</th>
                                                <th class="text-end">Ratio</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($courierReports as $courier)
                                                <tr>
                                                    <td>
                                                        <span class="bdcm-courier-logo-box">
                                                            @if (! empty($courier['logo']))
                                                                <img src="{{ $courier['logo'] }}" alt="{{ $courier['name'] ?? 'Courier' }}">
                                                            @else
                                                                <span class="bdcm-courier-logo-fallback">{{ $courier['name'] ?? 'Courier' }}</span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="text-center">{{ number_format($courier['total_parcel'] ?? 0) }}</td>
                                                    <td class="text-center">{{ number_format($courier['success_parcel'] ?? 0) }}</td>
                                                    <td class="text-center">{{ number_format($courier['cancelled_parcel'] ?? 0) }}</td>
                                                    <td class="text-end">{{ number_format((float) ($courier['success_ratio'] ?? 0), 2) }}%</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5">
                                                        <div class="bdcm-fraud-empty">No courier data returned from API.</div>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="bdcm-fraud-pill-row">
                                    <span class="bdcm-fraud-pill">Total parcels: {{ number_format($normalized['total_parcel'] ?? 0) }}</span>
                                    <span class="bdcm-fraud-pill green">Success parcels: {{ number_format($normalized['success_parcel'] ?? 0) }}</span>
                                    <span class="bdcm-fraud-pill red">Cancel parcels: {{ number_format($normalized['cancelled_parcel'] ?? 0) }}</span>
                                </div>

                                <div class="bdcm-risk-box {{ $riskTone }}">
                                    <span class="bdcm-risk-icon">
                                        <x-core::icon :name="$riskIcon" />
                                    </span>
                                    <div>
                                        <div class="bdcm-risk-title">{{ $riskTitle }}: {{ number_format($successRatio, 2) }}%</div>
                                        <div>{{ $riskMessage }}</div>
                                    </div>
                                </div>

                                <div>
                                    <div class="bdcm-fraud-api-title mb-2">Fraud Reports</div>
                                    @if (! empty($fraudReports))
                                        <div class="bdcm-fraud-result">
                                            @foreach ($fraudReports as $report)
                                                <div class="bdcm-fraud-mini">
                                                    <span>{{ $report['courier_name'] ?? 'Courier report' }}</span>
                                                    <strong>{{ $report['name'] ?? 'Report' }}</strong>
                                                    @if (! empty($report['details']))
                                                        <div class="text-muted mt-1">{{ $report['details'] }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="bdcm-fraud-empty">No reports found</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                    <details class="bdcm-fraud-details">
                        <summary>Developer response</summary>
                        <pre class="bdcm-fraud-json mt-3">{{ json_encode($lastTestResult['data'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                    </details>
                </div>
            </div>
        @endif
    </div>
@endsection
