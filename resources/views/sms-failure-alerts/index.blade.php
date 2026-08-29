@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    <style>
        .bd-courier-manager-page.bdcm-page { display: grid; gap: 18px; }
        .bd-courier-manager-page .bdcm-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .bd-courier-manager-page .bdcm-title { margin: 0; font-size: 24px; font-weight: 700; color: #0f172a; }
        .bd-courier-manager-page .bdcm-subtitle { margin-top: 6px; color: #64748b; max-width: 820px; }
        .bd-courier-manager-page .bdcm-card { background: #fff; border: 1px solid #dbe3ef; border-radius: 8px; box-shadow: 0 8px 24px rgba(15, 23, 42, .04); }
        .bd-courier-manager-page .bdcm-card-body { padding: 18px; }
        .bd-courier-manager-page .bdcm-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .bd-courier-manager-page .bdcm-setting { border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
        .bd-courier-manager-page .bdcm-setting strong { display: block; color: #0f172a; margin-bottom: 4px; }
        .bd-courier-manager-page .bdcm-muted { color: #64748b; }
        .bd-courier-manager-page .bdcm-field label { font-weight: 700; display: block; margin-bottom: 4px; color: #0f172a; }
        .bd-courier-manager-page .bdcm-help { border-left: 4px solid #2563eb; background: #eff6ff; padding: 12px 14px; border-radius: 6px; color: #1e3a8a; }
        .bd-courier-manager-page .bdcm-warning { border-left: 4px solid #d97706; background: #fffbeb; padding: 12px 14px; border-radius: 6px; color: #92400e; }
        .bd-courier-manager-page .bdcm-stat { display: flex; gap: 24px; flex-wrap: wrap; }
        .bd-courier-manager-page .bdcm-stat .k { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; display: block; }
        .bd-courier-manager-page .bdcm-stat .v { font-size: 20px; font-weight: 700; color: #0f172a; display: block; }
        @media (max-width: 767px) { .bd-courier-manager-page .bdcm-header, .bd-courier-manager-page .bdcm-grid { display: grid; grid-template-columns: 1fr; } .bd-courier-manager-page .btn { width: 100%; } }
    </style>

    <div class="bd-courier-manager-page bdcm-page">
        <div class="bdcm-header">
            <div>
                <h1 class="bdcm-title">SMS Failure Alerts</h1>
                <div class="bdcm-subtitle">
                    Email an admin when SMS sends start failing — a practical early warning for a depleted SMS
                    balance or a provider / credential outage. Listens to the SMS Gateways plugin's own
                    failure events; nothing in that plugin is modified.
                </div>
            </div>
            @if ($smsLogsUrl)
                <a class="btn btn-secondary" href="{{ $smsLogsUrl }}">SMS Logs</a>
            @endif
        </div>

        @if (! $gatewayAvailable)
            <div class="bdcm-warning">
                The <strong>SMS Gateways</strong> plugin is not active. These settings will save, but no alerts
                can fire until SMS Gateways is installed and enabled.
            </div>
        @endif

        <div class="bdcm-help">
            <strong>How detection works.</strong> The SMS Gateways plugin exposes no account-balance value, so
            balance trouble is inferred:
            <ul style="margin: 6px 0 0; padding-left: 18px;">
                <li>an alert fires after <strong>N SMS sends fail in a row</strong> with no success in between
                    (the threshold below); and</li>
                <li>an alert fires immediately if a single failure's provider error text mentions an
                    <em>insufficient balance / credit</em> problem.</li>
            </ul>
            Alerts are rate-limited by the cooldown so an outage cannot flood the inbox.
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-body">
                <div class="bdcm-stat">
                    <div>
                        <span class="k">Current failure streak</span>
                        <span class="v">{{ (int) $config->consecutive_failures }}</span>
                    </div>
                    <div>
                        <span class="k">Last alert sent</span>
                        <span class="v">{{ $config->last_alerted_at ? $config->last_alerted_at->format('d M Y, H:i') : '—' }}</span>
                    </div>
                    <div>
                        <span class="k">Status</span>
                        <span class="v">{{ $config->enabled ? 'Enabled' : 'Disabled' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('steadfast.sms-failure-alerts.update') }}" class="bdcm-card">
            @csrf
            <div class="bdcm-card-body bdcm-page">
                <label class="bdcm-setting">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1"
                           @checked(old('enabled', (bool) $config->enabled))>
                    <span>
                        <strong>Enable SMS failure alerts</strong>
                        <span class="bdcm-muted">Default off. When on, an alert email is required.</span>
                    </span>
                </label>

                <div class="bdcm-field">
                    <label for="alert_email">Alert email address</label>
                    <input type="email" class="form-control" id="alert_email" name="alert_email"
                           value="{{ old('alert_email', $config->alert_email) }}"
                           placeholder="ops@example.com">
                    @error('alert_email')
                        <div class="text-danger mt-1" style="font-size: 13px;">{{ $message }}</div>
                    @enderror
                </div>

                <div class="bdcm-grid">
                    <div class="bdcm-field">
                        <label for="failure_threshold">Consecutive failures before alerting</label>
                        <input type="number" class="form-control" id="failure_threshold" name="failure_threshold"
                               min="1" max="100"
                               value="{{ old('failure_threshold', (int) $config->failure_threshold) }}">
                        <div class="bdcm-muted mt-1" style="font-size: 13px;">
                            Proxy for a balance / service problem. 3 is a sensible default.
                        </div>
                        @error('failure_threshold')
                            <div class="text-danger mt-1" style="font-size: 13px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="bdcm-field">
                        <label for="cooldown_minutes">Cooldown between alerts (minutes)</label>
                        <input type="number" class="form-control" id="cooldown_minutes" name="cooldown_minutes"
                               min="1" max="1440"
                               value="{{ old('cooldown_minutes', (int) $config->cooldown_minutes) }}">
                        <div class="bdcm-muted mt-1" style="font-size: 13px;">
                            Further alerts are suppressed for this long after one is sent.
                        </div>
                        @error('cooldown_minutes')
                            <div class="text-danger mt-1" style="font-size: 13px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <button class="btn btn-primary" type="submit">Save SMS Failure Alert Settings</button>
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('steadfast.sms-failure-alerts.test') }}" class="bdcm-card">
            @csrf
            <div class="bdcm-card-body bdcm-page">
                <div class="bdcm-field">
                    <label for="test_email">Send a test alert</label>
                    <input type="email" class="form-control" id="test_email" name="test_email"
                           placeholder="{{ $config->alert_email ?: 'uses the saved alert email' }}">
                    <div class="bdcm-muted mt-1" style="font-size: 13px;">
                        Sends a sample alert email so you can confirm delivery. Leave blank to use the saved address.
                    </div>
                </div>
                <div>
                    <button class="btn btn-secondary" type="submit">Send test alert</button>
                </div>
            </div>
        </form>
    </div>
@endsection
