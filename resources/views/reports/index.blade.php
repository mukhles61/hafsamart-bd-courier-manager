@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    @php
        $money = fn ($amount) => $amount === null ? 'Not available' : 'TK ' . number_format((float) $amount, 2);
        $number = fn ($value) => number_format((float) $value);
        $percent = fn ($value) => number_format((float) $value, 2) . '%';
        $query = request()->query();
        $canExport = auth()->user()?->hasPermission('steadfast.reports.export');
        $statusBadge = function (?string $status) {
            $status = strtolower((string) $status);
            $tone = match ($status) {
                'delivered', 'completed', 'sent' => 'green',
                'returned', 'failed', 'cancelled', 'canceled' => 'red',
                'pending', 'on_hold', 'hold', 'queued' => 'orange',
                'sent_to_courier', 'picked', 'hub_received', 'in_transit', 'out_for_delivery', 'running' => 'blue',
                default => 'gray',
            };

            return '<span class="bdcm-report-badge ' . $tone . '">' . e(ucwords(str_replace('_', ' ', $status ?: '-'))) . '</span>';
        };
    @endphp

    <style>
        .bdcm-reports { --bdcm-blue:#206bc4; --bdcm-border:#dbe4f0; --bdcm-muted:#64748b; --bdcm-text:#10203f; color:var(--bdcm-text); width:100%; max-width:100%; min-width:0; overflow-x:hidden; }
        .bdcm-reports * { box-sizing:border-box; }
        .bdcm-page-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
        .bdcm-page-title { margin:0; font-size:28px; line-height:1.15; font-weight:800; letter-spacing:0; color:#0f172a; }
        .bdcm-page-subtitle { margin:6px 0 0; color:var(--bdcm-muted); font-size:14px; }
        .bdcm-actions { display:flex; gap:8px; flex-wrap:wrap; }
        .bdcm-card { background:#fff; border:1px solid var(--bdcm-border); border-radius:10px; box-shadow:0 10px 24px rgba(15,23,42,.04); margin-bottom:16px; overflow:hidden; }
        .bdcm-card-head { padding:14px 16px; border-bottom:1px solid #edf2f7; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
        .bdcm-card-title { margin:0; font-size:17px; font-weight:800; color:#0f172a; }
        .bdcm-card-body { padding:16px; }
        .bdcm-filter-grid { display:grid; grid-template-columns:repeat(6,minmax(120px,1fr)); gap:12px; align-items:end; }
        .bdcm-field label { display:block; font-size:12px; font-weight:700; margin-bottom:6px; color:#334155; }
        .bdcm-field .form-control, .bdcm-field .form-select { min-height:40px; border-radius:8px; }
        .bdcm-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(158px,1fr)); gap:12px; margin-bottom:16px; }
        .bdcm-kpi { border:1px solid var(--bdcm-border); border-radius:10px; background:#fff; padding:14px; min-height:112px; display:grid; gap:8px; }
        .bdcm-kpi-top { display:flex; align-items:center; justify-content:space-between; gap:8px; }
        .bdcm-kpi-icon { width:38px; height:38px; border-radius:10px; display:grid; place-items:center; color:#206bc4; background:#eaf2ff; }
        .bdcm-kpi-icon.green { color:#15803d; background:#dcfce7; }
        .bdcm-kpi-icon.red { color:#dc2626; background:#fee2e2; }
        .bdcm-kpi-icon.orange { color:#d97706; background:#fef3c7; }
        .bdcm-kpi-icon.purple { color:#6d28d9; background:#ede9fe; }
        .bdcm-kpi-icon.gray { color:#475569; background:#e2e8f0; }
        .bdcm-kpi-value { font-size:26px; line-height:1; font-weight:900; color:#0f172a; }
        .bdcm-kpi-label { color:var(--bdcm-muted); font-size:13px; font-weight:650; }
        .bdcm-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
        .bdcm-mini-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:10px; }
        .bdcm-metric { border:1px solid #e6edf7; border-radius:9px; padding:12px; background:#fbfdff; }
        .bdcm-metric span { display:block; color:#64748b; font-size:12px; font-weight:700; margin-bottom:6px; }
        .bdcm-metric strong { display:block; color:#0f172a; font-size:20px; line-height:1.1; }
        .bdcm-table-wrap { width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
        .bdcm-table { width:100%; min-width:860px; margin:0; }
        .bdcm-table th { font-size:11px; color:#52627a; text-transform:uppercase; white-space:nowrap; background:#f8fafc; }
        .bdcm-table td { vertical-align:middle; white-space:nowrap; }
        .bdcm-report-badge { display:inline-flex; align-items:center; border-radius:999px; padding:5px 9px; font-size:12px; font-weight:800; white-space:nowrap; }
        .bdcm-report-badge.green { color:#047857; background:#dcfce7; }
        .bdcm-report-badge.red { color:#b91c1c; background:#fee2e2; }
        .bdcm-report-badge.orange { color:#a16207; background:#fef3c7; }
        .bdcm-report-badge.blue { color:#1d4ed8; background:#dbeafe; }
        .bdcm-report-badge.gray { color:#475569; background:#e2e8f0; }
        .bdcm-note { color:#64748b; font-size:12px; margin-top:8px; }
        .bdcm-section-actions { display:flex; gap:8px; flex-wrap:wrap; }

        @media (max-width: 1200px) { .bdcm-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } .bdcm-grid { grid-template-columns:1fr; } }
        @media (max-width: 768px) {
            .bdcm-filter-grid { grid-template-columns:1fr; }
            .bdcm-actions .btn, .bdcm-section-actions .btn { width:100%; justify-content:center; }
            .bdcm-card-body { padding:12px; }
            .bdcm-page-head, .bdcm-card-head { display:grid; grid-template-columns:1fr; }
            .bdcm-table-wrap { max-width:100%; }
        }
        @media (max-width: 430px) {
            .bdcm-page-title { font-size:23px; }
            .bdcm-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .bdcm-kpi { min-height:104px; padding:12px; }
            .bdcm-kpi-value { font-size:22px; }
        }
    </style>

    <div class="bdcm-reports">
        <div class="bdcm-page-head">
            <div>
                <h1 class="bdcm-page-title">Reports</h1>
                <p class="bdcm-page-subtitle">Courier performance, COD, SMS cost, campaign cost, and return analytics.</p>
            </div>
            <div class="bdcm-actions">
                @if ($canExport)
                    <a class="btn btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'all'])) }}">
                        <i class="ti ti-download me-1"></i> Export CSV
                    </a>
                @endif
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-head">
                <h2 class="bdcm-card-title">Filters</h2>
            </div>
            <div class="bdcm-card-body">
                <form method="GET" action="{{ route('steadfast.reports.index') }}">
                    <div class="bdcm-filter-grid">
                        <div class="bdcm-field">
                            <label>Date From</label>
                            <input type="date" class="form-control" name="date_from" value="{{ $filters['date_from'] }}">
                        </div>
                        <div class="bdcm-field">
                            <label>Date To</label>
                            <input type="date" class="form-control" name="date_to" value="{{ $filters['date_to'] }}">
                        </div>
                        <div class="bdcm-field">
                            <label>Courier</label>
                            <select class="form-select" name="courier">
                                <option value="">All Couriers</option>
                                @foreach ($couriers as $code => $label)
                                    <option value="{{ $code }}" @selected($filters['courier'] === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="bdcm-field">
                            <label>Order Status</label>
                            <select class="form-select" name="order_status">
                                <option value="">All Order Status</option>
                                @foreach ($orderStatuses as $code => $label)
                                    <option value="{{ $code }}" @selected($filters['order_status'] === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="bdcm-field">
                            <label>Courier Status</label>
                            <select class="form-select" name="courier_status">
                                <option value="">All Courier Status</option>
                                @foreach ($courierStatuses as $code => $label)
                                    <option value="{{ $code }}" @selected($filters['courier_status'] === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="bdcm-field">
                            <label>District / Area</label>
                            <input class="form-control" name="district" value="{{ $filters['district'] }}" placeholder="Dhaka, Jamalpur...">
                        </div>
                    </div>
                    <div class="bdcm-actions mt-3">
                        <button class="btn btn-primary" type="submit"><i class="ti ti-filter me-1"></i> Apply Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route('steadfast.reports.index') }}"><i class="ti ti-refresh me-1"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="bdcm-kpis">
            @foreach ([
                ['label' => 'Total Orders', 'value' => $number($summary['total_orders']), 'icon' => 'ti ti-package', 'tone' => ''],
                ['label' => 'Sent to Courier', 'value' => $number($summary['sent_to_courier']), 'icon' => 'ti ti-send', 'tone' => ''],
                ['label' => 'Delivered', 'value' => $number($summary['delivered']), 'icon' => 'ti ti-circle-check', 'tone' => 'green'],
                ['label' => 'Returned', 'value' => $number($summary['returned']), 'icon' => 'ti ti-arrow-back-up', 'tone' => 'orange'],
                ['label' => 'Failed', 'value' => $number($summary['failed']), 'icon' => 'ti ti-circle-x', 'tone' => 'red'],
                ['label' => 'Pending COD', 'value' => $money($summary['pending_cod']), 'icon' => 'ti ti-clock-dollar', 'tone' => 'orange'],
                ['label' => 'Delivered COD', 'value' => $money($summary['delivered_cod']), 'icon' => 'ti ti-cash', 'tone' => 'green'],
                ['label' => 'SMS Cost', 'value' => $money($summary['sms_cost']), 'icon' => 'ti ti-message-dollar', 'tone' => 'purple'],
            ] as $card)
                <div class="bdcm-kpi">
                    <div class="bdcm-kpi-top">
                        <span class="bdcm-kpi-icon {{ $card['tone'] }}"><i class="{{ $card['icon'] }}"></i></span>
                    </div>
                    <div class="bdcm-kpi-value">{{ $card['value'] }}</div>
                    <div class="bdcm-kpi-label">{{ $card['label'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="bdcm-grid">
            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">Courier Performance</h2>
                    @if ($canExport)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'courier-performance'])) }}">Export</a>
                    @endif
                </div>
                <div class="bdcm-table-wrap">
                    <table class="table bdcm-table">
                        <thead>
                            <tr>
                                <th>Courier</th>
                                <th>Total Sent</th>
                                <th>Delivered</th>
                                <th>In Transit</th>
                                <th>Out for Delivery</th>
                                <th>Returned</th>
                                <th>Failed</th>
                                <th>Delivery Rate</th>
                                <th>Return Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($courierPerformance as $row)
                                <tr>
                                    <td><strong>{{ $row['courier'] }}</strong></td>
                                    <td>{{ $number($row['total_sent']) }}</td>
                                    <td>{{ $number($row['delivered']) }}</td>
                                    <td>{{ $number($row['in_transit']) }}</td>
                                    <td>{{ $number($row['out_for_delivery']) }}</td>
                                    <td>{{ $number($row['returned']) }}</td>
                                    <td>{{ $number($row['failed']) }}</td>
                                    <td>{{ $percent($row['delivery_rate']) }}</td>
                                    <td>{{ $percent($row['return_rate']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">COD / Payout Summary</h2>
                    @if ($canExport)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'cod-summary'])) }}">Export</a>
                    @endif
                </div>
                <div class="bdcm-card-body">
                    <div class="bdcm-mini-grid">
                        @foreach ([
                            'Total COD Amount' => $codSummary['total_cod'],
                            'Delivered COD' => $codSummary['delivered_cod'],
                            'Pending COD' => $codSummary['pending_cod'],
                            'Returned COD' => $codSummary['returned_cod'],
                            'Failed COD' => $codSummary['failed_cod'],
                            'Partial Delivered COD' => $codSummary['partial_delivered_cod'],
                            'Courier Charge' => $codSummary['courier_charge'],
                            'Net Receivable' => $codSummary['net_receivable'],
                        ] as $label => $value)
                            <div class="bdcm-metric">
                                <span>{{ $label }}</span>
                                <strong>{{ $money($value) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-grid">
            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">SMS Cost Report</h2>
                    @if ($canExport)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'sms-cost'])) }}">Export</a>
                    @endif
                </div>
                <div class="bdcm-card-body">
                    <div class="bdcm-mini-grid">
                        @foreach ([
                            'Total SMS Sent' => $number($smsReport['total_sms_sent']),
                            'Courier SMS Sent' => $number($smsReport['courier_sms_sent']),
                            'Tracking OTP SMS Sent' => $number($smsReport['tracking_otp_sms_sent']),
                            'Campaign SMS Sent' => $number($smsReport['campaign_sms_sent']),
                            'SMS Failed' => $number($smsReport['sms_failed']),
                            'SMS Segments' => $number($smsReport['segments']),
                            'Estimated SMS Cost' => $money($smsReport['estimated_cost']),
                            'Cost Per Segment' => $money($costPerSegment),
                        ] as $label => $value)
                            <div class="bdcm-metric">
                                <span>{{ $label }}</span>
                                <strong>{{ $value }}</strong>
                            </div>
                        @endforeach
                    </div>
                    <div class="bdcm-note">{{ $smsReport['segment_note'] }}</div>
                </div>
            </div>

            <div class="bdcm-card">
                <div class="bdcm-card-head">
                    <h2 class="bdcm-card-title">SMS Campaign Summary</h2>
                    @if ($canExport)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'campaigns'])) }}">Export</a>
                    @endif
                </div>
                <div class="bdcm-card-body">
                    <div class="bdcm-mini-grid">
                        @foreach ([
                            'Total Campaigns' => $number($campaignSummary['total_campaigns']),
                            'Running Campaigns' => $number($campaignSummary['running_campaigns']),
                            'Completed Campaigns' => $number($campaignSummary['completed_campaigns']),
                            'Total Recipients' => $number($campaignSummary['total_recipients']),
                            'Campaign SMS Sent' => $number($campaignSummary['campaign_sms_sent']),
                            'Campaign SMS Failed' => $number($campaignSummary['campaign_sms_failed']),
                            'Campaign Cost' => $money($campaignSummary['campaign_cost']),
                        ] as $label => $value)
                            <div class="bdcm-metric">
                                <span>{{ $label }}</span>
                                <strong>{{ $value }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-head">
                <h2 class="bdcm-card-title">Campaign Performance</h2>
            </div>
            <div class="bdcm-table-wrap">
                <table class="table bdcm-table">
                    <thead>
                        <tr>
                            <th>Campaign Name</th>
                            <th>Recipients</th>
                            <th>Sent</th>
                            <th>Failed</th>
                            <th>Pending</th>
                            <th>Skipped</th>
                            <th>Estimated Cost</th>
                            <th>Status</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($campaigns as $campaign)
                            <tr>
                                <td><strong>{{ $campaign->name }}</strong></td>
                                <td>{{ $number($campaign->total_recipients) }}</td>
                                <td>{{ $number($campaign->sent_count) }}</td>
                                <td>{{ $number($campaign->failed_count) }}</td>
                                <td>{{ $number($campaign->pending_count) }}</td>
                                <td>{{ $number($campaign->skipped_count) }}</td>
                                <td>{{ $money($campaign->estimated_cost) }}</td>
                                <td>{!! $statusBadge($campaign->status) !!}</td>
                                <td>{{ optional($campaign->created_at)->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No campaign data found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bdcm-card">
            <div class="bdcm-card-head">
                <h2 class="bdcm-card-title">Return / Failed Delivery Report</h2>
                @if ($canExport)
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('steadfast.reports.export', array_merge($query, ['section' => 'returns'])) }}">Export</a>
                @endif
            </div>
            <div class="bdcm-table-wrap">
                <table class="table bdcm-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Courier</th>
                            <th>Tracking ID</th>
                            <th>Status</th>
                            <th>COD Amount</th>
                            <th>Last Update</th>
                            <th>Reason / Message</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($returnFailedOrders as $row)
                            <tr>
                                <td><strong>{{ $row->order?->code ?: '#' . $row->order_id }}</strong></td>
                                <td>{{ $row->report_name ?: '-' }}</td>
                                <td>{{ $row->report_phone ?: '-' }}</td>
                                <td>{{ $row->report_courier_name ?: '-' }}</td>
                                <td>{{ $row->tracking_code ?: $row->steadfast_consignment_id ?: '-' }}</td>
                                <td>{!! $statusBadge($row->courier_status) !!}</td>
                                <td>{{ $money((float) ($row->steadfast_amount ?: $row->order?->amount ?: 0)) }}</td>
                                <td>{{ optional($row->updated_at)->format('d M Y, h:i A') }}</td>
                                <td style="max-width:280px; white-space:normal;">{{ $row->report_reason }}</td>
                                <td>
                                    <div class="bdcm-section-actions">
                                        @if ($row->report_order_url)
                                            <a class="btn btn-sm btn-outline-primary" href="{{ $row->report_order_url }}" target="_blank"><i class="ti ti-eye"></i></a>
                                        @endif
                                        @if ($row->report_phone)
                                            <a class="btn btn-sm btn-outline-success" href="tel:{{ $row->report_phone }}"><i class="ti ti-phone"></i></a>
                                            <a class="btn btn-sm btn-outline-success" href="https://wa.me/88{{ ltrim($row->report_phone, '+') }}" target="_blank"><i class="ti ti-brand-whatsapp"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">No returned or failed courier orders found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="bdcm-card-body">
                {{ $returnFailedOrders->links() }}
            </div>
        </div>
    </div>
@endsection
