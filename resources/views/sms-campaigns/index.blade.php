@extends('core/base::layouts.master')

@section('content')
    <style>
        .bdcm-campaigns { --bdcm-blue:#206bc4; --bdcm-border:#dbe4f0; --bdcm-muted:#64748b; --bdcm-text:#10203f; color:var(--bdcm-text); }
        .bdcm-campaigns * { box-sizing:border-box; }
        .bdcm-page-head { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; margin-bottom:18px; }
        .bdcm-page-title { margin:0; font-size:28px; font-weight:800; letter-spacing:0; }
        .bdcm-page-subtitle { margin:6px 0 0; color:var(--bdcm-muted); }
        .bdcm-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(158px,1fr)); gap:12px; margin-bottom:16px; }
        .bdcm-kpi { border:1px solid var(--bdcm-border); border-radius:10px; background:#fff; padding:14px; display:grid; gap:8px; min-height:116px; }
        .bdcm-kpi-top { display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .bdcm-kpi-icon { width:38px; height:38px; border-radius:10px; display:grid; place-items:center; color:#206bc4; background:#eaf2ff; }
        .bdcm-kpi-icon.green { color:#15803d; background:#dcfce7; }
        .bdcm-kpi-icon.red { color:#dc2626; background:#fee2e2; }
        .bdcm-kpi-icon.orange { color:#d97706; background:#fef3c7; }
        .bdcm-kpi-icon.purple { color:#6d28d9; background:#ede9fe; }
        .bdcm-kpi-icon.gray { color:#475569; background:#e2e8f0; }
        .bdcm-kpi-icon i { font-size:18px; line-height:1; }
        .bdcm-kpi-value { font-size:28px; line-height:1; font-weight:900; }
        .bdcm-kpi-label { color:var(--bdcm-muted); font-size:13px; font-weight:650; }
        .bdcm-card { background:#fff; border:1px solid var(--bdcm-border); border-radius:10px; box-shadow:0 10px 28px rgba(15,23,42,.04); margin-bottom:16px; overflow:hidden; }
        .bdcm-card-head { padding:14px 16px; border-bottom:1px solid #edf2f7; display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .bdcm-card-title { margin:0; font-size:17px; font-weight:800; }
        .bdcm-card-body { padding:16px; }
        .bdcm-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
        .bdcm-tab { border:1px solid var(--bdcm-border); background:#fff; color:#0f172a; padding:9px 12px; border-radius:8px; font-weight:700; display:inline-flex; align-items:center; gap:7px; }
        .bdcm-tab.active { color:#fff; background:var(--bdcm-blue); border-color:var(--bdcm-blue); }
        .bdcm-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
        .bdcm-grid.three { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .bdcm-field label { font-weight:700; font-size:13px; margin-bottom:6px; display:block; }
        .bdcm-input, .bdcm-select, .bdcm-textarea { width:100%; border:1px solid var(--bdcm-border); border-radius:8px; min-height:40px; padding:8px 10px; background:#fff; color:#0f172a; }
        .bdcm-textarea { min-height:120px; resize:vertical; }
        .bdcm-help { color:var(--bdcm-muted); font-size:12px; margin-top:5px; }
        .bdcm-badge { display:inline-flex; align-items:center; gap:5px; border-radius:999px; padding:5px 9px; font-size:12px; font-weight:800; white-space:nowrap; }
        .bdcm-badge.draft { color:#475569; background:#e2e8f0; }
        .bdcm-badge.scheduled { color:#6d28d9; background:#ede9fe; }
        .bdcm-badge.running { color:#1d4ed8; background:#dbeafe; }
        .bdcm-badge.completed, .bdcm-badge.sent { color:#047857; background:#dcfce7; }
        .bdcm-badge.failed, .bdcm-badge.cancelled { color:#b91c1c; background:#fee2e2; }
        .bdcm-badge.paused, .bdcm-badge.pending, .bdcm-badge.queued { color:#a16207; background:#fef3c7; }
        .bdcm-actions { display:flex; gap:6px; flex-wrap:wrap; }
        .bdcm-table-wrap { width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
        .bdcm-table { width:100%; min-width:980px; margin:0; }
        .bdcm-table th { font-size:11px; color:#52627a; text-transform:uppercase; white-space:nowrap; }
        .bdcm-table td { vertical-align:middle; white-space:nowrap; }
        .bdcm-campaign-table-wrap { overflow-x:auto; overflow-y:visible; scrollbar-gutter:stable both-edges; max-width:100%; }
        .bdcm-campaign-table { min-width:1180px; table-layout:auto; }
        .bdcm-campaign-table th:first-child, .bdcm-campaign-table td:first-child { min-width:280px; max-width:340px; white-space:normal; }
        .bdcm-campaign-table .bdcm-help { max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .bdcm-sticky-actions {
            position: static;
            right: auto;
            z-index: auto;
            background: transparent;
            box-shadow: none;
            min-width: 132px;
        }
        .bdcm-campaign-table thead .bdcm-sticky-actions { z-index:auto; background:#f8fafc; }
        .bdcm-campaign-actions {
            display:flex;
            flex-wrap:wrap;
            gap:6px;
            justify-content:flex-end;
            align-items:center;
            min-width:118px;
        }
        .bdcm-campaign-actions form { margin:0; }
        .bdcm-icon-action {
            width:32px;
            height:32px;
            min-width:32px;
            padding:0 !important;
            display:inline-flex !important;
            align-items:center;
            justify-content:center;
            border-radius:7px;
            line-height:1;
        }
        .bdcm-icon-action i { margin:0; font-size:13px; line-height:1; }
        .bdcm-preview { display:grid; grid-template-columns:1.2fr .8fr; gap:16px; }
        .bdcm-preview-tools { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; margin-top:14px; }
        .bdcm-preview-tools .bdcm-input { max-width:260px; }
        .bdcm-preview-summary { display:grid; grid-template-columns:repeat(auto-fit,minmax(128px,1fr)); gap:10px; margin-bottom:14px; }
        .bdcm-preview-summary-item { border:1px solid var(--bdcm-border); border-radius:9px; padding:10px 12px; background:#f8fafc; }
        .bdcm-preview-summary-item strong { display:block; font-size:20px; line-height:1.1; }
        .bdcm-message-preview { background:#0f172a; color:#e5edf8; border-radius:10px; padding:14px; white-space:pre-wrap; min-height:116px; }
        @media(max-width:991px) { .bdcm-grid, .bdcm-grid.three, .bdcm-preview { grid-template-columns:1fr; } .bdcm-page-head { flex-direction:column; } }
        @media(max-width:575px) { .bdcm-campaigns { margin-inline:-4px; } .bdcm-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } .bdcm-kpi { min-height:104px; padding:12px; } .bdcm-kpi-value { font-size:24px; } .bdcm-card-body { padding:12px; } .bdcm-tabs { overflow-x:auto; flex-wrap:nowrap; padding-bottom:4px; } .bdcm-tab { white-space:nowrap; } .bdcm-actions .btn { width:100%; justify-content:center; } .bdcm-campaign-actions .btn { width:32px; } }
    </style>

    @php
        $kpiCards = [
            ['label' => 'Total Campaigns', 'value' => $stats['total_campaigns'], 'icon' => 'fa fa-bullhorn', 'tone' => ''],
            ['label' => 'Draft Campaigns', 'value' => $stats['draft'], 'icon' => 'fa fa-edit', 'tone' => 'gray'],
            ['label' => 'Scheduled', 'value' => $stats['scheduled'], 'icon' => 'fa fa-calendar', 'tone' => 'purple'],
            ['label' => 'Running', 'value' => $stats['running'], 'icon' => 'fa fa-play', 'tone' => ''],
            ['label' => 'Sent Campaigns', 'value' => $stats['completed'], 'icon' => 'fa fa-check-circle', 'tone' => 'green'],
            ['label' => 'Total Recipients', 'value' => $stats['recipients'], 'icon' => 'fa fa-users', 'tone' => ''],
            ['label' => 'SMS Sent', 'value' => $stats['sent'], 'icon' => 'fa fa-envelope-open-text', 'tone' => 'green'],
            ['label' => 'SMS Failed', 'value' => $stats['failed'], 'icon' => 'fa fa-times-circle', 'tone' => 'red'],
            ['label' => 'Pending / Queued', 'value' => $stats['pending'], 'icon' => 'fa fa-clock', 'tone' => 'orange'],
            ['label' => 'Estimated Cost', 'value' => 'TK ' . number_format((float) $stats['cost'], 2), 'icon' => 'fa fa-calculator', 'tone' => 'purple'],
        ];
        $tabs = [
            'campaigns' => ['label' => 'Campaigns', 'icon' => 'fa fa-bullhorn'],
            'create' => ['label' => 'Create Campaign', 'icon' => 'fa fa-plus'],
            'templates' => ['label' => 'Templates', 'icon' => 'fa fa-file-alt'],
            'contacts' => ['label' => 'Offline Contacts', 'icon' => 'fa fa-address-book'],
            'export' => ['label' => 'Export', 'icon' => 'fa fa-download'],
        ];
    @endphp

    <div class="bdcm-campaigns">
        <div class="bdcm-page-head">
            <div>
                <h1 class="bdcm-page-title">SMS Campaigns</h1>
                <p class="bdcm-page-subtitle">Offer, marketing, and remarketing SMS using your existing SMS Gateway plugin.</p>
            </div>
            <div class="bdcm-actions">
                <a class="btn btn-primary" href="{{ route('steadfast.health.index') }}"><i class="fa fa-heartbeat me-1"></i> Health Check</a>
                <form method="POST" action="{{ route('steadfast.sms-campaigns.test') }}" class="d-flex gap-2 flex-wrap">
                    @csrf
                    <input class="bdcm-input" style="width:160px;" name="phone" placeholder="017XXXXXXXX">
                    <input type="hidden" name="message" value="BD Courier Manager SMS test successful.">
                    <button class="btn btn-outline-primary" type="submit"><i class="fa fa-paper-plane me-1"></i> Send Test</button>
                </form>
            </div>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif
        @if (session('error_msg'))
            <div class="alert alert-danger">{{ session('error_msg') }}</div>
        @endif
        @if (! $smsGatewayAvailable)
            <div class="alert alert-warning"><strong>SMS Gateway not ready.</strong> Campaign sending is blocked until the SMS Gateway plugin/provider is configured.</div>
        @endif

        <div class="bdcm-kpis">
            @foreach($kpiCards as $card)
                <div class="bdcm-kpi">
                    <div class="bdcm-kpi-top">
                        <span class="bdcm-kpi-icon {{ $card['tone'] }}"><i class="{{ $card['icon'] }}"></i></span>
                    </div>
                    <div class="bdcm-kpi-value">{{ is_numeric($card['value']) ? number_format($card['value']) : $card['value'] }}</div>
                    <div class="bdcm-kpi-label">{{ $card['label'] }}</div>
                </div>
            @endforeach
        </div>

        <nav class="bdcm-tabs">
            @foreach($tabs as $key => $tab)
                <a class="bdcm-tab {{ $activeTab === $key ? 'active' : '' }}" href="{{ route('steadfast.sms-campaigns.index', ['tab' => $key]) }}">
                    <i class="{{ $tab['icon'] }}"></i> {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>

        @if($activeTab === 'create')
            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">Create Campaign</h2>
                    <span class="bdcm-badge draft">Preview required before send</span>
                </div>
                <div class="bdcm-card-body">
                    <form method="POST" action="{{ route('steadfast.sms-campaigns.store') }}" id="bdcm-campaign-form">
                        @csrf
                        <input type="hidden" name="excluded_phones" id="bdcm-excluded-phones" value="{{ implode(',', $preview['data']['filters_json']['excluded_phones'] ?? []) }}">
                        <div class="bdcm-grid">
                            <div class="bdcm-field">
                                <label>Campaign Name</label>
                                <input class="bdcm-input" name="name" value="{{ old('name', $preview['data']['name'] ?? '') }}" required>
                            </div>
                            <div class="bdcm-field">
                                <label>Target Audience</label>
                                <select class="bdcm-select" name="target_type" required>
                                    @foreach($targetTypes as $key => $label)
                                        <option value="{{ $key }}" @selected(($preview['data']['target_type'] ?? old('target_type')) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="bdcm-field">
                                <label>Date From</label>
                                <input class="bdcm-input" type="date" name="date_from" value="{{ $preview['data']['filters_json']['date_from'] ?? old('date_from') }}">
                            </div>
                            <div class="bdcm-field">
                                <label>Date To</label>
                                <input class="bdcm-input" type="date" name="date_to" value="{{ $preview['data']['filters_json']['date_to'] ?? old('date_to') }}">
                            </div>
                            <div class="bdcm-field">
                                <label>District / Area</label>
                                <input class="bdcm-input" name="district" value="{{ $preview['data']['filters_json']['district'] ?? old('district') }}" placeholder="Dhaka, Jamalpur...">
                            </div>
                            <div class="bdcm-field">
                                <label>Courier</label>
                                <select class="bdcm-select" name="courier">
                                    <option value="">Any courier</option>
                                    @foreach(['steadfast' => 'SteadFast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'ecourier' => 'eCourier', 'carrybee' => 'CarryBee'] as $key => $label)
                                        <option value="{{ $key }}" @selected(($preview['data']['filters_json']['courier'] ?? old('courier')) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="bdcm-field">
                                <label>Minimum Amount</label>
                                <input class="bdcm-input" type="number" step="0.01" name="min_amount" value="{{ $preview['data']['filters_json']['min_amount'] ?? old('min_amount') }}">
                            </div>
                            <div class="bdcm-field">
                                <label>Maximum Amount</label>
                                <input class="bdcm-input" type="number" step="0.01" name="max_amount" value="{{ $preview['data']['filters_json']['max_amount'] ?? old('max_amount') }}">
                            </div>
                            <div class="bdcm-field">
                                <label>Message Template</label>
                                <select class="bdcm-select" name="template_id" id="bdcm-template-select">
                                    <option value="">No template</option>
                                    @foreach($templates as $template)
                                        <option value="{{ $template->getKey() }}" data-message="{{ e($template->message) }}">{{ $template->name }} ({{ ucfirst(str_replace('_', ' ', $template->category)) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="bdcm-field">
                                <label>Sending Mode</label>
                                <select class="bdcm-select" name="sending_mode" id="bdcm-mode">
                                    @foreach($sendingModes as $key => $mode)
                                        <option value="{{ $key }}" data-delay="{{ $mode['delay'] }}" data-batch="{{ $mode['batch'] }}" data-batch-delay="{{ $mode['batch_delay'] }}" data-max="{{ $mode['max_per_minute'] }}" @selected(($preview['data']['sending_mode'] ?? 'safe') === $key)>{{ $mode['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="bdcm-field" style="margin-top:14px;">
                            <label>Message Body</label>
                            <textarea class="bdcm-textarea" name="message" id="bdcm-message" required>{{ old('message', $preview['data']['message'] ?? '') }}</textarea>
                            <div class="bdcm-help">
                                Variables: {customer_name}, {phone}, {shop_name}, {last_order_id}, {last_order_amount}, {coupon_code}, {website_url}
                                <span id="bdcm-counter" class="ms-2"></span>
                            </div>
                        </div>

                        <div class="bdcm-grid three" style="margin-top:14px;">
                            <div class="bdcm-field">
                                <label>Delay Between SMS</label>
                                <input class="bdcm-input" type="number" name="delay_between_sms_seconds" id="bdcm-delay" value="{{ $preview['data']['delay_between_sms_seconds'] ?? 2 }}" min="0">
                            </div>
                            <div class="bdcm-field">
                                <label>Batch Size</label>
                                <input class="bdcm-input" type="number" name="batch_size" id="bdcm-batch" value="{{ $preview['data']['batch_size'] ?? 20 }}" min="1">
                            </div>
                            <div class="bdcm-field">
                                <label>Delay Between Batches</label>
                                <input class="bdcm-input" type="number" name="delay_between_batches_seconds" id="bdcm-batch-delay" value="{{ $preview['data']['delay_between_batches_seconds'] ?? 30 }}" min="0">
                            </div>
                            <div class="bdcm-field">
                                <label>Max SMS Per Minute</label>
                                <input class="bdcm-input" type="number" name="max_sms_per_minute" id="bdcm-max" value="{{ $preview['data']['max_sms_per_minute'] ?? 30 }}" min="1">
                            </div>
                            <div class="bdcm-field">
                                <label>Exclude Contacted Days</label>
                                <input class="bdcm-input" type="number" name="exclude_contacted_days" value="{{ $preview['data']['filters_json']['exclude_contacted_days'] ?? '' }}" placeholder="Optional">
                            </div>
                            <div class="bdcm-field">
                                <label>Max Recipients</label>
                                <input class="bdcm-input" type="number" name="max_recipients" value="{{ $preview['data']['filters_json']['max_recipients'] ?? $settings->sms_campaign_max_recipients ?? 5000 }}">
                            </div>
                        </div>

                        <div class="bdcm-actions" style="margin-top:16px;">
                            <button class="btn btn-outline-primary" formaction="{{ route('steadfast.sms-campaigns.preview') }}"><i class="fa fa-eye me-1"></i> Preview Recipients</button>
                            <button class="btn btn-primary"><i class="fa fa-save me-1"></i> Save Draft</button>
                        </div>
                    </form>
                </div>
            </div>

            @if($preview)
                @php
                    $previewSummary = [
                        ['label' => 'Total matched', 'value' => $preview['total_matched'] ?? $preview['total']],
                        ['label' => 'Duplicates removed', 'value' => $preview['duplicates_removed'] ?? 0],
                        ['label' => 'Invalid skipped', 'value' => $preview['invalid_skipped'] ?? 0],
                        ['label' => 'Opt-out skipped', 'value' => $preview['opt_out_skipped'] ?? 0],
                        ['label' => 'Manually excluded', 'value' => $preview['manual_excluded'] ?? 0, 'id' => 'bdcm-manual-excluded-count'],
                        ['label' => 'Final recipients', 'value' => $preview['total'], 'id' => 'bdcm-final-recipient-count'],
                    ];
                @endphp
                <div class="bdcm-card">
                    <div class="bdcm-card-head">
                        <h2 class="bdcm-card-title">Recipient Preview</h2>
                        <span class="bdcm-badge running"><span id="bdcm-preview-badge-count">{{ number_format($preview['total']) }}</span> recipients</span>
                    </div>
                    <div class="bdcm-card-body bdcm-preview">
                        <div>
                            <div class="bdcm-preview-summary">
                                @foreach($previewSummary as $item)
                                    <div class="bdcm-preview-summary-item">
                                        <span class="bdcm-kpi-label">{{ $item['label'] }}</span>
                                        <strong @if(isset($item['id'])) id="{{ $item['id'] }}" @endif>{{ number_format($item['value']) }}</strong>
                                    </div>
                                @endforeach
                            </div>
                            <div class="bdcm-grid three">
                                <div><span class="bdcm-kpi-label">Segments</span><strong class="d-block fs-4">{{ $preview['segments'] }}</strong></div>
                                <div><span class="bdcm-kpi-label">Estimated Cost</span><strong class="d-block fs-4" id="bdcm-preview-cost">TK {{ number_format($preview['estimated_cost'], 2) }}</strong></div>
                                <div><span class="bdcm-kpi-label">Completion Time</span><strong class="d-block fs-4" id="bdcm-preview-time">{{ $preview['estimated_time'] }}</strong></div>
                            </div>
                            <div class="bdcm-preview-tools">
                                <input class="bdcm-input" id="bdcm-preview-search" placeholder="Search preview by name or phone...">
                                <div class="bdcm-actions">
                                    <button class="btn btn-sm btn-outline-danger" type="button" id="bdcm-remove-selected-recipients"><i class="fa fa-user-minus me-1"></i> Remove Selected</button>
                                    <button class="btn btn-sm btn-outline-secondary" type="button" id="bdcm-reset-preview-exclusions"><i class="fa fa-refresh me-1"></i> Clear Exclusions</button>
                                </div>
                            </div>
                            <p class="bdcm-help">Removing a recipient here only excludes them from this campaign. It does not delete the customer/contact.</p>
                            <div class="bdcm-table-wrap mt-3">
                                <table class="table bdcm-table">
                                    <thead><tr><th><input type="checkbox" id="bdcm-preview-check-all"></th><th>Name</th><th>Phone</th><th>Source</th><th>District</th><th>Action</th></tr></thead>
                                    <tbody>
                                        @foreach($preview['first_20'] as $recipient)
                                            <tr class="bdcm-preview-row" data-phone="{{ $recipient['phone'] }}" data-name="{{ Str::lower($recipient['name'] ?: '') }}">
                                                <td><input type="checkbox" class="bdcm-preview-check" value="{{ $recipient['phone'] }}"></td>
                                                <td>{{ $recipient['name'] ?: '-' }}</td>
                                                <td>{{ $recipient['phone'] }}</td>
                                                <td>{{ $recipient['source'] }}</td>
                                                <td>{{ $recipient['district'] ?: '-' }}</td>
                                                <td><button class="btn btn-sm btn-outline-danger bdcm-exclude-recipient" type="button" data-phone="{{ $recipient['phone'] }}"><i class="fa fa-times me-1"></i> Remove</button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div>
                            <h3 class="bdcm-card-title mb-2">Message Preview</h3>
                            <div class="bdcm-message-preview">{{ $preview['message'] }}</div>
                            <p class="bdcm-help">Unicode: {{ $preview['unicode'] ? 'Yes' : 'No' }}. First 20 recipients shown only.</p>
                        </div>
                    </div>
                </div>
            @endif
        @elseif($activeTab === 'templates')
            <div class="bdcm-card">
                <div class="bdcm-card-head"><h2 class="bdcm-card-title">Campaign Templates</h2></div>
                <div class="bdcm-card-body">
                    <form method="POST" action="{{ route('steadfast.sms-campaigns.templates.store') }}" class="mb-4">
                        @csrf
                        <div class="bdcm-grid">
                            <div class="bdcm-field"><label>Template Name</label><input class="bdcm-input" name="name" required></div>
                            <div class="bdcm-field"><label>Category</label><select class="bdcm-select" name="category">@foreach($templateCategories as $category)<option value="{{ $category }}">{{ ucfirst(str_replace('_', ' ', $category)) }}</option>@endforeach</select></div>
                        </div>
                        <div class="bdcm-field mt-3"><label>Message</label><textarea class="bdcm-textarea" name="message" required></textarea></div>
                        <label class="mt-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                        <button class="btn btn-primary mt-3"><i class="fa fa-save me-1"></i> Save Template</button>
                    </form>
                    <div class="bdcm-table-wrap">
                        <table class="table bdcm-table">
                            <thead><tr><th>Name</th><th>Category</th><th>Preview</th><th>Status</th></tr></thead>
                            <tbody>@foreach($templates as $template)<tr><td>{{ $template->name }}</td><td>{{ ucfirst(str_replace('_', ' ', $template->category)) }}</td><td>{{ Str::limit($template->message, 90) }}</td><td><span class="bdcm-badge {{ $template->is_active ? 'sent' : 'draft' }}">{{ $template->is_active ? 'Active' : 'Inactive' }}</span></td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </div>
            </div>
        @elseif($activeTab === 'contacts')
            <div class="bdcm-card">
                <div class="bdcm-card-head"><h2 class="bdcm-card-title">Offline Contacts</h2></div>
                <div class="bdcm-card-body">
                    <div class="bdcm-grid">
                        <form method="POST" action="{{ route('steadfast.sms-campaigns.contacts.store') }}">
                            @csrf
                            <h3 class="bdcm-card-title mb-3">Add Contact</h3>
                            <div class="bdcm-field mb-2"><label>Name</label><input class="bdcm-input" name="name"></div>
                            <div class="bdcm-field mb-2"><label>Phone</label><input class="bdcm-input" name="phone" placeholder="017XXXXXXXX" required></div>
                            <div class="bdcm-field mb-2"><label>District</label><input class="bdcm-input" name="district"></div>
                            <div class="bdcm-field mb-2"><label>Tags</label><input class="bdcm-input" name="tags" placeholder="vip, wholesale"></div>
                            <div class="bdcm-field mb-2"><label>Notes</label><textarea class="bdcm-textarea" name="notes" style="min-height:78px;"></textarea></div>
                            <button class="btn btn-primary"><i class="fa fa-plus me-1"></i> Add Contact</button>
                        </form>
                        <form method="POST" action="{{ route('steadfast.sms-campaigns.contacts.import') }}" enctype="multipart/form-data">
                            @csrf
                            <h3 class="bdcm-card-title mb-3">Bulk Import</h3>
                            <div class="bdcm-field mb-2"><label>Batch Name</label><input class="bdcm-input" name="batch_name"></div>
                            <div class="bdcm-field mb-2"><label>Default District</label><input class="bdcm-input" name="district"></div>
                            <div class="bdcm-field mb-2"><label>CSV / TXT File</label><input class="bdcm-input" type="file" name="file" accept=".csv,.txt"></div>
                            <div class="bdcm-field"><label>Paste contacts</label><textarea class="bdcm-textarea" name="contacts" placeholder="017XXXXXXXX&#10;Rahim,017XXXXXXXX,Dhaka,vip,notes"></textarea></div>
                            <p class="bdcm-help">Supports file upload or paste list: phone only, name+phone, or CSV columns: name, phone, district, tags, notes.</p>
                            <button class="btn btn-primary"><i class="fa fa-upload me-1"></i> Import Contacts</button>
                        </form>
                    </div>
                    <div class="bdcm-table-wrap mt-4">
                        <table class="table bdcm-table">
                            <thead><tr><th>Name</th><th>Phone</th><th>District</th><th>Source</th><th>Tags</th><th>Opt-out</th></tr></thead>
                            <tbody>@foreach($contacts as $contact)<tr><td>{{ $contact->name ?: '-' }}</td><td>{{ $contact->phone }}</td><td>{{ $contact->district ?: '-' }}</td><td>{{ $contact->source }}</td><td>{{ implode(', ', $contact->tags ?: []) }}</td><td>{{ $contact->opted_out_at ? 'Yes' : 'No' }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                    {{ $contacts->withQueryString()->links() }}
                </div>
            </div>
        @elseif($activeTab === 'export')
            <div class="bdcm-card">
                <div class="bdcm-card-head"><h2 class="bdcm-card-title">Export Customers</h2></div>
                <div class="bdcm-card-body">
                    <form method="GET" action="{{ route('steadfast.sms-campaigns.export') }}">
                        <div class="bdcm-grid">
                            <div class="bdcm-field"><label>Target</label><select class="bdcm-select" name="target_type">@foreach($targetTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
                            <div class="bdcm-field"><label>District</label><input class="bdcm-input" name="district"></div>
                            <div class="bdcm-field"><label>Courier</label><select class="bdcm-select" name="courier"><option value="">Any courier</option><option value="steadfast">SteadFast</option><option value="pathao">Pathao</option><option value="redx">RedX</option></select></div>
                            <div class="bdcm-field"><label>Max Recipients</label><input class="bdcm-input" type="number" name="max_recipients" value="{{ $settings->sms_campaign_max_recipients ?? 5000 }}"></div>
                        </div>
                        <button class="btn btn-primary mt-3"><i class="fa fa-download me-1"></i> Export Filtered Customers</button>
                    </form>
                </div>
            </div>
        @else
            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">Campaign List</h2>
                    <a class="btn btn-primary" href="{{ route('steadfast.sms-campaigns.index', ['tab' => 'create']) }}"><i class="fa fa-plus me-1"></i> Create Campaign</a>
                </div>
                <div class="bdcm-table-wrap bdcm-campaign-table-wrap">
                    <table class="table bdcm-table bdcm-campaign-table">
                        <thead>
                            <tr><th>Campaign</th><th>Target</th><th>Recipients</th><th>Sent</th><th>Failed</th><th>Pending</th><th>Skipped</th><th>Cost</th><th>Status</th><th>Created</th><th class="bdcm-sticky-actions">Actions</th></tr>
                        </thead>
                        <tbody>
                            @forelse($campaigns as $campaign)
                                <tr>
                                    <td><strong>{{ $campaign->name }}</strong><div class="bdcm-help">{{ Str::limit($campaign->message, 64) }}</div></td>
                                    <td>{{ $targetTypes[$campaign->target_type] ?? $campaign->target_type }}</td>
                                    <td>{{ number_format($campaign->total_recipients) }}</td>
                                    <td>{{ number_format($campaign->sent_count) }}</td>
                                    <td>{{ number_format($campaign->failed_count) }}</td>
                                    <td>{{ number_format($campaign->pending_count) }}</td>
                                    <td>{{ number_format($campaign->skipped_count) }}</td>
                                    <td>TK {{ number_format((float) $campaign->estimated_cost, 2) }}</td>
                                    <td><span class="bdcm-badge {{ $campaign->status }}">{{ ucfirst($campaign->status) }}</span></td>
                                    <td>{{ optional($campaign->created_at)->format('d M Y') }}</td>
                                    <td class="bdcm-sticky-actions">
                                        <div class="bdcm-campaign-actions">
                                            <a class="btn btn-sm btn-outline-primary bdcm-icon-action" href="{{ route('steadfast.sms-campaigns.index', ['campaign' => $campaign->getKey()]) }}" title="View campaign logs" aria-label="View campaign logs"><i class="fa fa-eye"></i></a>
                                            @if(in_array($campaign->status, ['draft', 'paused', 'failed'], true))
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.send', $campaign) }}">@csrf<button class="btn btn-sm btn-success bdcm-icon-action" title="Start campaign" aria-label="Start campaign"><i class="fa fa-play"></i></button></form>
                                            @endif
                                            @if($campaign->status === 'running')
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.action', [$campaign, 'pause']) }}">@csrf<button class="btn btn-sm btn-warning bdcm-icon-action" title="Pause campaign" aria-label="Pause campaign"><i class="fa fa-pause"></i></button></form>
                                            @endif
                                            @if($campaign->status === 'paused')
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.action', [$campaign, 'resume']) }}">@csrf<button class="btn btn-sm btn-primary bdcm-icon-action" title="Resume campaign" aria-label="Resume campaign"><i class="fa fa-play"></i></button></form>
                                            @endif
                                            @if($campaign->failed_count > 0)
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.action', [$campaign, 'retry']) }}">@csrf<button class="btn btn-sm btn-outline-primary bdcm-icon-action" title="Retry failed SMS" aria-label="Retry failed SMS"><i class="fa fa-refresh"></i></button></form>
                                            @endif
                                            @if(in_array($campaign->status, ['running', 'paused'], true))
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.action', [$campaign, 'cancel']) }}">@csrf<button class="btn btn-sm btn-outline-danger bdcm-icon-action" title="Cancel campaign" aria-label="Cancel campaign"><i class="fa fa-ban"></i></button></form>
                                            @endif
                                            <form method="POST" action="{{ route('steadfast.sms-campaigns.action', [$campaign, 'duplicate']) }}">@csrf<button class="btn btn-sm btn-outline-secondary bdcm-icon-action" title="Duplicate campaign" aria-label="Duplicate campaign"><i class="fa fa-copy"></i></button></form>
                                            @if(in_array($campaign->status, ['draft', 'cancelled', 'failed'], true))
                                                <form method="POST" action="{{ route('steadfast.sms-campaigns.destroy', $campaign) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger bdcm-icon-action" title="Delete campaign" aria-label="Delete campaign"><i class="fa fa-trash"></i></button></form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center text-muted py-4">No campaigns yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="bdcm-card-body">{{ $campaigns->links() }}</div>
            </div>

            @if($selectedCampaign)
                <div class="bdcm-card">
                    <div class="bdcm-card-head">
                        <h2 class="bdcm-card-title">Campaign Logs: {{ $selectedCampaign->name }}</h2>
                        <span class="bdcm-badge {{ $selectedCampaign->status }}">{{ ucfirst($selectedCampaign->status) }}</span>
                    </div>
                    <div class="bdcm-table-wrap">
                        <table class="table bdcm-table">
                            <thead><tr><th>Time</th><th>Name</th><th>Phone</th><th>Message</th><th>Status</th><th>Gateway</th><th>Error</th></tr></thead>
                            <tbody>
                                @foreach($selectedCampaign->logs()->latest()->limit(100)->get() as $log)
                                    <tr><td>{{ optional($log->sent_at ?: $log->scheduled_at ?: $log->created_at)->format('d M Y H:i') }}</td><td>{{ $log->customer_name ?: '-' }}</td><td>{{ $log->phone }}</td><td>{{ Str::limit($log->message, 70) }}</td><td><span class="bdcm-badge {{ $log->status }}">{{ ucfirst($log->status) }}</span></td><td>{{ $log->gateway_log_id ?: '-' }}</td><td>{{ Str::limit($log->error_message, 70) ?: '-' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>

    <script>
        (function () {
            var message = document.getElementById('bdcm-message');
            var counter = document.getElementById('bdcm-counter');
            var template = document.getElementById('bdcm-template-select');
            var mode = document.getElementById('bdcm-mode');
            var delay = document.getElementById('bdcm-delay');
            var batch = document.getElementById('bdcm-batch');
            var batchDelay = document.getElementById('bdcm-batch-delay');
            var max = document.getElementById('bdcm-max');
            var form = document.getElementById('bdcm-campaign-form');
            var excludedPhones = document.getElementById('bdcm-excluded-phones');
            var previewSearch = document.getElementById('bdcm-preview-search');
            var previewCheckAll = document.getElementById('bdcm-preview-check-all');
            var removeSelected = document.getElementById('bdcm-remove-selected-recipients');
            var resetExclusions = document.getElementById('bdcm-reset-preview-exclusions');
            var finalCount = document.getElementById('bdcm-final-recipient-count');
            var manualExcludedCount = document.getElementById('bdcm-manual-excluded-count');
            var previewBadgeCount = document.getElementById('bdcm-preview-badge-count');
            var previewCost = document.getElementById('bdcm-preview-cost');
            var previewTime = document.getElementById('bdcm-preview-time');
            var initialFinalCount = {{ (int) ($preview['total'] ?? 0) }};
            var initialManualExcluded = {{ (int) ($preview['manual_excluded'] ?? 0) }};
            var previewSegments = {{ (int) ($preview['segments'] ?? 1) }};
            var previewCostPerSegment = {{ (float) ($preview['cost_per_segment'] ?? 0) }};

            function refreshCounter() {
                if (!message || !counter) return;
                var text = message.value || '';
                var unicode = /[^\x00-\x7F]/.test(text);
                var limit = unicode ? 70 : 160;
                var segments = Math.max(1, Math.ceil(text.length / limit));
                counter.textContent = text.length + ' chars, ' + segments + ' segment' + (segments > 1 ? 's' : '') + (unicode ? ', Unicode' : ', GSM');
            }

            if (message) message.addEventListener('input', refreshCounter);
            if (template) template.addEventListener('change', function () {
                var selected = template.options[template.selectedIndex];
                if (selected && selected.dataset.message && message && !message.value) {
                    message.value = selected.dataset.message;
                    refreshCounter();
                }
            });
            if (mode) mode.addEventListener('change', function () {
                var selected = mode.options[mode.selectedIndex];
                if (!selected || mode.value === 'custom') return;
                delay.value = selected.dataset.delay;
                batch.value = selected.dataset.batch;
                batchDelay.value = selected.dataset.batchDelay;
                max.value = selected.dataset.max;
            });

            function excludedList() {
                if (!excludedPhones || !excludedPhones.value) return [];
                return excludedPhones.value.split(',').map(function (phone) { return phone.trim(); }).filter(Boolean);
            }

            function setExcludedList(list) {
                if (!excludedPhones) return;
                excludedPhones.value = Array.from(new Set(list)).join(',');
            }

            function humanDuration(seconds) {
                seconds = Math.max(0, Math.round(seconds || 0));
                if (seconds < 60) return seconds + ' seconds';
                if (seconds < 3600) return Math.ceil(seconds / 60) + ' minutes';
                return (Math.round((seconds / 3600) * 10) / 10) + ' hours';
            }

            function estimatedSeconds(count) {
                var smsDelay = Math.max(0, parseInt(delay && delay.value ? delay.value : 0, 10));
                var size = Math.max(1, parseInt(batch && batch.value ? batch.value : 1, 10));
                var batchWait = Math.max(0, parseInt(batchDelay && batchDelay.value ? batchDelay.value : 0, 10));
                var maxPerMinute = Math.max(1, parseInt(max && max.value ? max.value : 1, 10));
                var delaySeconds = Math.max(0, count - 1) * smsDelay;
                var batchSeconds = Math.max(0, Math.floor(Math.max(0, count - 1) / size)) * batchWait;
                var rateSeconds = Math.ceil(count / maxPerMinute) * 60;

                return Math.max(delaySeconds + batchSeconds, rateSeconds);
            }

            function refreshPreviewStats() {
                if (!excludedPhones || !finalCount) return;
                var hiddenRows = document.querySelectorAll('.bdcm-preview-row[data-excluded="1"]').length;
                var currentFinal = Math.max(0, initialFinalCount - hiddenRows);
                var currentManual = initialManualExcluded + hiddenRows;
                var cost = currentFinal * previewSegments * previewCostPerSegment;

                finalCount.textContent = currentFinal.toLocaleString();
                if (manualExcludedCount) manualExcludedCount.textContent = currentManual.toLocaleString();
                if (previewBadgeCount) previewBadgeCount.textContent = currentFinal.toLocaleString();
                if (previewCost) previewCost.textContent = 'TK ' + cost.toFixed(2);
                if (previewTime) previewTime.textContent = humanDuration(estimatedSeconds(currentFinal));
            }

            function excludePhone(phone) {
                if (!phone) return;
                var list = excludedList();
                list.push(phone);
                setExcludedList(list);

                document.querySelectorAll('.bdcm-preview-row').forEach(function (row) {
                    if (row.dataset.phone !== phone) return;
                    row.dataset.excluded = '1';
                    row.style.display = 'none';
                    var checkbox = row.querySelector('.bdcm-preview-check');
                    if (checkbox) checkbox.checked = false;
                });

                refreshPreviewStats();
            }

            document.querySelectorAll('.bdcm-exclude-recipient').forEach(function (button) {
                button.addEventListener('click', function () {
                    excludePhone(button.dataset.phone);
                });
            });

            if (removeSelected) {
                removeSelected.addEventListener('click', function () {
                    document.querySelectorAll('.bdcm-preview-check:checked').forEach(function (checkbox) {
                        excludePhone(checkbox.value);
                    });
                    if (previewCheckAll) previewCheckAll.checked = false;
                });
            }

            if (resetExclusions) {
                resetExclusions.addEventListener('click', function () {
                    setExcludedList([]);
                    if (form) {
                        form.action = '{{ route('steadfast.sms-campaigns.preview') }}';
                        form.submit();
                    }
                });
            }

            if (previewCheckAll) {
                previewCheckAll.addEventListener('change', function () {
                    document.querySelectorAll('.bdcm-preview-row:not([data-excluded="1"]) .bdcm-preview-check').forEach(function (checkbox) {
                        checkbox.checked = previewCheckAll.checked;
                    });
                });
            }

            if (previewSearch) {
                previewSearch.addEventListener('input', function () {
                    var term = previewSearch.value.trim().toLowerCase();
                    document.querySelectorAll('.bdcm-preview-row').forEach(function (row) {
                        if (row.dataset.excluded === '1') return;
                        var haystack = (row.dataset.name || '') + ' ' + (row.dataset.phone || '');
                        row.style.display = !term || haystack.indexOf(term) !== -1 ? '' : 'none';
                    });
                });
            }

            refreshCounter();
            refreshPreviewStats();
        })();
    </script>
@endsection
