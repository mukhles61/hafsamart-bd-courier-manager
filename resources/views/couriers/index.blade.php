@extends('core/base::layouts.master')

@section('content')
    <style>
        .bdcm-couriers-page {
            display: grid;
            gap: 18px;
        }

        .bdcm-couriers-header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
        }

        .bdcm-couriers-title {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
        }

        .bdcm-couriers-subtitle {
            color: #64748b;
            margin-top: 6px;
        }

        .bdcm-couriers-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .bdcm-courier-card {
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            padding: 18px;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.04);
        }

        .bdcm-courier-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .bdcm-courier-logo {
            width: 132px;
            height: 52px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            background: #fff;
            padding: 8px 12px;
        }

        .bdcm-courier-logo img {
            max-width: 108px;
            max-height: 34px;
            object-fit: contain;
        }

        .bdcm-courier-badge {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: #e7f0ff;
            color: #206bc4;
            font-size: 16px;
            font-weight: 700;
        }

        .bdcm-courier-name {
            margin-top: 14px;
            font-size: 18px;
            font-weight: 700;
        }

        .bdcm-courier-code {
            margin-top: 3px;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .03em;
        }

        .bdcm-courier-features {
            display: grid;
            gap: 8px;
            margin-top: 16px;
        }

        .bdcm-courier-feature {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            color: #475569;
        }

        .bdcm-courier-status {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .bdcm-courier-status.enabled {
            color: #047857;
            background: #dff7ea;
        }

        .bdcm-courier-status.disabled {
            color: #475569;
            background: #e2e8f0;
        }

        @media (max-width: 1200px) {
            .bdcm-couriers-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .bdcm-couriers-header {
                display: block;
            }

            .bdcm-couriers-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="bdcm-couriers-page">
        <div class="bdcm-couriers-header">
            <div>
                <h1 class="bdcm-couriers-title">Couriers</h1>
                <div class="bdcm-couriers-subtitle">Manage courier drivers and see which integrations are ready for dispatch.</div>
            </div>
            <a class="btn btn-outline-primary" href="{{ route('steadfast.steadfasts_configs') }}">
                <x-core::icon name="ti ti-settings" />
                Courier Settings
            </a>
        </div>

        <div class="bdcm-couriers-grid">
            @foreach ($drivers as $driver)
                <div class="bdcm-courier-card">
                    <div class="bdcm-courier-top">
                        <span class="bdcm-courier-logo">
                            @if (! empty($driver['logo']))
                                <img src="{{ $driver['logo'] }}" alt="{{ $driver['name'] }}">
                            @else
                                <span class="bdcm-courier-badge">{{ $driver['badge'] }}</span>
                            @endif
                        </span>
                        <span class="bdcm-courier-status {{ $driver['enabled'] ? 'enabled' : 'disabled' }}">
                            {{ $driver['enabled'] ? 'Enabled' : 'Coming Soon' }}
                        </span>
                    </div>
                    <div class="bdcm-courier-name">{{ $driver['name'] }}</div>
                    <div class="bdcm-courier-code">{{ $driver['code'] }}</div>

                    <div class="bdcm-courier-features">
                        <div class="bdcm-courier-feature">
                            <span>Balance</span>
                            <strong>{{ $driver['supports_balance'] ? 'Yes' : 'No' }}</strong>
                        </div>
                        <div class="bdcm-courier-feature">
                            <span>Bulk Order</span>
                            <strong>{{ $driver['supports_bulk_order'] ? 'Yes' : 'No' }}</strong>
                        </div>
                        <div class="bdcm-courier-feature">
                            <span>Status Tracking</span>
                            <strong>{{ $driver['supports_tracking'] ? 'Yes' : 'No' }}</strong>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
