@extends('core/base::layouts.master')

@section('content')
    @include('plugins/steadfast::partial.css')

    @php
        $statusMeta = [
            'ok' => ['label' => 'OK', 'class' => 'bdcm-status-ok', 'icon' => 'ti ti-circle-check'],
            'warning' => ['label' => 'Warning', 'class' => 'bdcm-status-warning', 'icon' => 'ti ti-alert-triangle'],
            'failed' => ['label' => 'Failed', 'class' => 'bdcm-status-failed', 'icon' => 'ti ti-circle-x'],
            'not_configured' => ['label' => 'Not configured', 'class' => 'bdcm-status-muted', 'icon' => 'ti ti-circle-dashed'],
        ];

        $badge = function (string $status) use ($statusMeta) {
            $meta = $statusMeta[$status] ?? $statusMeta['warning'];

            return '<span class="bdcm-health-badge ' . $meta['class'] . '"><i class="' . $meta['icon'] . '"></i>' . e($meta['label']) . '</span>';
        };
    @endphp

    <style>
        .bdcm-health-page { display: grid; gap: 18px; width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
        .bdcm-health-page * { box-sizing: border-box; min-width: 0; }
        .bdcm-health-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
        .bdcm-health-title { font-size: 24px; font-weight: 800; margin: 0 0 6px; color: #111827; }
        .bdcm-health-subtitle { color: #64748b; margin: 0; font-size: 14px; }
        .bdcm-health-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .bdcm-health-grid { display: grid; grid-template-columns: repeat(7, minmax(140px, 1fr)); gap: 12px; }
        .bdcm-health-card, .bdcm-health-section { background: #fff; border: 1px solid #dbe4f0; border-radius: 8px; box-shadow: 0 10px 24px rgba(15, 23, 42, .04); }
        .bdcm-health-card { padding: 16px; min-height: 96px; display: grid; align-content: space-between; }
        .bdcm-health-card span { color: #64748b; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .bdcm-health-card strong { display: block; margin-top: 10px; font-size: 22px; line-height: 1.1; color: #0f172a; }
        .bdcm-health-card.bdcm-status-ok { border-color: #bbf7d0; background: #f0fdf4; }
        .bdcm-health-card.bdcm-status-warning { border-color: #fde68a; background: #fffbeb; }
        .bdcm-health-card.bdcm-status-failed { border-color: #fecaca; background: #fef2f2; }
        .bdcm-health-card.bdcm-status-muted { border-color: #e2e8f0; background: #f8fafc; }
        .bdcm-health-section-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid #e5edf7; }
        .bdcm-health-section-title { margin: 0; font-size: 17px; font-weight: 800; color: #111827; }
        .bdcm-health-section-body { padding: 14px 18px 18px; display: grid; gap: 12px; }
        .bdcm-health-check { display: grid; grid-template-columns: 220px 150px 1fr; gap: 14px; align-items: start; padding: 12px; border: 1px solid #e6edf7; border-radius: 8px; background: #fbfdff; }
        .bdcm-health-check-name { font-weight: 800; color: #0f172a; }
        .bdcm-health-check-message { color: #475569; font-size: 13px; word-break: break-word; }
        .bdcm-health-details { margin-top: 10px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; }
        .bdcm-health-detail { background: #f8fafc; border: 1px solid #e5edf7; border-radius: 6px; padding: 8px 10px; }
        .bdcm-health-detail span { display: block; color: #64748b; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .bdcm-health-detail strong { display: block; color: #111827; margin-top: 3px; font-size: 13px; word-break: break-word; }
        .bdcm-health-badge { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 6px 10px; font-weight: 800; font-size: 12px; white-space: nowrap; }
        .bdcm-health-badge.bdcm-status-ok { background: #dcfce7; color: #15803d; }
        .bdcm-health-badge.bdcm-status-warning { background: #fef3c7; color: #b45309; }
        .bdcm-health-badge.bdcm-status-failed { background: #fee2e2; color: #b91c1c; }
        .bdcm-health-badge.bdcm-status-muted { background: #e2e8f0; color: #475569; }
        .bdcm-health-form { display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: end; }
        .bdcm-health-command { background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 12px 14px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere; }
        .bdcm-health-copy { border: 0; background: transparent; color: #1d4ed8; font-weight: 800; padding: 0; }
        .bdcm-health-meta { color: #64748b; font-size: 13px; }
        .bdcm-health-advisory { border-color: #e2e8f0; background: #f8fafc; }
        .bdcm-health-advisory-list { display: grid; gap: 10px; }
        .bdcm-health-advisory-item { display: grid; grid-template-columns: 180px 1fr auto; gap: 12px; align-items: start; padding: 12px; border: 1px solid #e5edf7; border-radius: 8px; background: #fff; }
        .bdcm-health-advisory-section { color: #64748b; font-size: 12px; font-weight: 800; text-transform: uppercase; }
        .bdcm-health-advisory-message strong { display: block; color: #111827; }
        .bdcm-health-advisory-message div { color: #475569; font-size: 13px; margin-top: 3px; }

        @media (max-width: 1200px) { .bdcm-health-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 768px) {
            .bdcm-health-header,
            .bdcm-health-section-header {
                display: grid;
                grid-template-columns: 1fr;
                width: 100%;
            }
            .bdcm-health-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .bdcm-health-check { grid-template-columns: 1fr; gap: 8px; }
            .bdcm-health-advisory-item { grid-template-columns: 1fr; gap: 8px; }
            .bdcm-health-form { grid-template-columns: 1fr; }
            .bdcm-health-actions .btn, .bdcm-health-form .btn { width: 100%; }
            .bdcm-health-actions {
                display: grid;
                grid-template-columns: 1fr;
                width: 100%;
            }
            .bdcm-health-section-body {
                padding: 14px;
            }
        }
        @media (max-width: 430px) {
            .bdcm-health-grid { grid-template-columns: 1fr; }
            .bdcm-health-title { font-size: 21px; }
        }
    </style>

    <div class="bd-courier-manager-page bdcm-health-page">
        <div class="bdcm-health-header">
            <div>
                <h1 class="bdcm-health-title">BD Courier Manager Health Check</h1>
                <p class="bdcm-health-subtitle">Check courier APIs, SMS, queue, cron, webhook, tracking pages, and system readiness.</p>
                <div class="bdcm-health-meta mt-2">
                    Last run:
                    <strong>{{ optional($report['generated_at'] ?? null)->format('d M Y, h:i A') ?: '-' }}</strong>
                    @if (! ($report['run_live_checks'] ?? false))
                        <span class="ms-2">Configuration-only preview. Click Run Health Check for live API checks.</span>
                    @endif
                </div>
            </div>
            <div class="bdcm-health-actions">
                <a href="{{ route('steadfast.health.index', ['run' => 1]) }}" class="btn btn-primary">
                    <i class="ti ti-refresh"></i> Run Health Check
                </a>
                <button type="button" class="btn btn-outline-primary" id="bdcmCopyReport">
                    <i class="ti ti-copy"></i> Copy Report
                </button>
            </div>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="bdcm-health-grid">
            @foreach ($report['summary']['cards'] as $card)
                @php $meta = $statusMeta[$card['status']] ?? $statusMeta['warning']; @endphp
                <div class="bdcm-health-card {{ $meta['class'] }}">
                    <span>{{ $card['label'] }}</span>
                    <strong>{{ $card['value'] }}</strong>
                </div>
            @endforeach
        </div>

        @if (! empty($report['summary']['advisory_checks']))
            <div class="bdcm-health-section bdcm-health-advisory">
                <div class="bdcm-health-section-header">
                    <h2 class="bdcm-health-section-title">Additional Advisory Checks</h2>
                    <span class="bdcm-health-meta">{{ $report['summary']['advisory_count'] ?? count($report['summary']['advisory_checks']) }} item(s)</span>
                </div>
                <div class="bdcm-health-section-body">
                    <div class="bdcm-health-advisory-list">
                        @foreach ($report['summary']['advisory_checks'] as $advisory)
                            <div class="bdcm-health-advisory-item">
                                <div class="bdcm-health-advisory-section">{{ $advisory['section'] }}</div>
                                <div class="bdcm-health-advisory-message">
                                    <strong>{{ $advisory['name'] }}: {{ $advisory['label'] }}</strong>
                                    <div>{{ $advisory['message'] }}</div>
                                </div>
                                <div>{!! $badge($advisory['status']) !!}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="bdcm-health-section">
            <div class="bdcm-health-section-header">
                <h2 class="bdcm-health-section-title">SMS Gateway Test</h2>
                {!! $badge($report['sections']['sms']['status'] ?? 'warning') !!}
            </div>
            <div class="bdcm-health-section-body">
                <form class="bdcm-health-form" method="POST" action="{{ route('steadfast.health.test-sms') }}">
                    @csrf
                    <div>
                        <label class="form-label">Phone number</label>
                        <input class="form-control" name="phone" value="{{ old('phone') }}" placeholder="017XXXXXXXX">
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i class="ti ti-send"></i> Send Test SMS
                    </button>
                </form>
            </div>
        </div>

        @foreach ($report['sections'] as $sectionKey => $section)
            <div class="bdcm-health-section" data-section="{{ $sectionKey }}">
                <div class="bdcm-health-section-header">
                    <h2 class="bdcm-health-section-title">{{ $section['title'] }}</h2>
                    {!! $badge($section['status']) !!}
                </div>
                <div class="bdcm-health-section-body">
                    @if (! empty($section['meta']['command']))
                        <div class="bdcm-health-command">{{ $section['meta']['command'] }}</div>
                    @endif

                    @foreach ($section['checks'] as $check)
                        <div class="bdcm-health-check">
                            <div class="bdcm-health-check-name">{{ $check['name'] }}</div>
                            <div>{!! $badge($check['status']) !!}</div>
                            <div class="bdcm-health-check-message">
                                <strong>{{ $check['label'] }}</strong>
                                <div>{{ $check['message'] }}</div>

                                @if (! empty($check['details']))
                                    <div class="bdcm-health-details">
                                        @foreach ($check['details'] as $label => $value)
                                            <div class="bdcm-health-detail">
                                                <span>{{ $label }}</span>
                                                <strong>
                                                    {{ $value }}
                                                    @if (strtoupper((string) $label) === 'URL' && $value !== 'Route missing')
                                                        <button type="button" class="bdcm-health-copy ms-1" data-copy="{{ $value }}">Copy</button>
                                                    @endif
                                                </strong>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <textarea id="bdcmHealthReport" class="d-none">@json($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</textarea>

    <script>
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', () => navigator.clipboard.writeText(button.dataset.copy || ''));
        });

        document.getElementById('bdcmCopyReport')?.addEventListener('click', () => {
            const value = document.getElementById('bdcmHealthReport')?.value || '';
            navigator.clipboard.writeText(value);
        });
    </script>
@endsection
