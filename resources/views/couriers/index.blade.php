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

        .bdcm-courier-settings {
            background: #fff;
            border: 1px solid #dbe3ef;
            border-radius: 8px;
            box-shadow: 0 8px 26px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .bdcm-courier-settings-head {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            align-items: center;
            padding: 16px 18px;
            border-bottom: 1px solid #e5eaf2;
        }

        .bdcm-courier-settings-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .bdcm-courier-accordion {
            display: grid;
        }

        .bdcm-courier-panel {
            border-bottom: 1px solid #edf1f7;
        }

        .bdcm-courier-panel:last-child {
            border-bottom: 0;
        }

        .bdcm-courier-panel summary {
            cursor: pointer;
            list-style: none;
            padding: 16px 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .bdcm-courier-panel summary::-webkit-details-marker {
            display: none;
        }

        .bdcm-courier-panel-body {
            padding: 0 18px 18px;
        }

        .bdcm-courier-form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .bdcm-courier-form-grid .full {
            grid-column: 1 / -1;
        }

        .bdcm-courier-note {
            border: 1px solid #fde68a;
            border-radius: 8px;
            background: #fffbeb;
            color: #92400e;
            padding: 10px 12px;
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

            .bdcm-courier-form-grid {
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
                General Courier Settings
            </a>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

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

        <form class="bdcm-courier-settings" method="POST" action="{{ route('steadfast.couriers.update') }}">
            @csrf
            <div class="bdcm-courier-settings-head">
                <h2 class="bdcm-courier-settings-title">Courier API Settings</h2>
                <button class="btn btn-primary" type="submit">
                    <x-core::icon name="ti ti-device-floppy" />
                    Save Courier Settings
                </button>
            </div>

            <div class="bdcm-courier-accordion">
                <details class="bdcm-courier-panel" open>
                    <summary>
                        <span>SteadFast Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        <div class="bdcm-courier-form-grid">
                            <label class="form-check form-switch full">
                                <input type="hidden" name="enable_disable" value="0">
                                <input class="form-check-input" name="enable_disable" type="checkbox" value="1" @checked((bool) $config->enable_disable)>
                                <span class="form-check-label">Enable SteadFast API</span>
                            </label>
                            <label class="form-check form-switch full">
                                <input type="hidden" name="notes" value="0">
                                <input class="form-check-input" name="notes" type="checkbox" value="1" @checked((bool) $config->notes)>
                                <span class="form-check-label">Send order notes to SteadFast</span>
                            </label>
                            <div>
                                <label class="form-label">API Key</label>
                                <input class="form-control" name="api_key" value="{{ old('api_key', $config->api_key) }}">
                            </div>
                            <div>
                                <label class="form-label">Secret Key</label>
                                <input class="form-control" name="secret_key" type="password" value="{{ old('secret_key', $config->secret_key) }}" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </details>

                <details class="bdcm-courier-panel">
                    <summary>
                        <span>Pathao Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        <div class="bdcm-courier-form-grid">
                            <label class="form-check form-switch full">
                                <input type="hidden" name="pathao_enabled" value="0">
                                <input class="form-check-input" name="pathao_enabled" type="checkbox" value="1" @checked((bool) $config->pathao_enabled)>
                                <span class="form-check-label">Enable Pathao API credentials</span>
                            </label>
                            <div>
                                <label class="form-label">API Base URL</label>
                                <input class="form-control" name="pathao_base_url" value="{{ old('pathao_base_url', $config->pathao_base_url ?: 'https://api-hermes.pathao.com') }}">
                            </div>
                            <div>
                                <label class="form-label">Client ID</label>
                                <input class="form-control" name="pathao_client_id" value="{{ old('pathao_client_id', $config->pathao_client_id) }}">
                            </div>
                            <div>
                                <label class="form-label">Client Secret</label>
                                <input class="form-control" name="pathao_client_secret" type="password" value="{{ old('pathao_client_secret', $config->pathao_client_secret) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Username</label>
                                <input class="form-control" name="pathao_username" value="{{ old('pathao_username', $config->pathao_username) }}">
                            </div>
                            <div>
                                <label class="form-label">Password</label>
                                <input class="form-control" name="pathao_password" type="password" value="{{ old('pathao_password', $config->pathao_password) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Store</label>
                                <select class="form-select" name="pathao_store_id">
                                    <option value="">Select store</option>
                                    @if($config->pathao_store_id && ! $pathaoStores->contains('pathao_id', (int) $config->pathao_store_id))
                                        <option value="{{ $config->pathao_store_id }}" selected>Saved store #{{ $config->pathao_store_id }}</option>
                                    @endif
                                    @foreach($pathaoStores as $store)
                                        <option value="{{ $store->pathao_id }}" @selected((string) old('pathao_store_id', $config->pathao_store_id) === (string) $store->pathao_id)>
                                            {{ $store->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Default City</label>
                                <select class="form-select" name="pathao_city_id">
                                    <option value="">Select city</option>
                                    @if($config->pathao_city_id && ! $pathaoCities->contains('pathao_id', (int) $config->pathao_city_id))
                                        <option value="{{ $config->pathao_city_id }}" selected>Saved city #{{ $config->pathao_city_id }}</option>
                                    @endif
                                    @foreach($pathaoCities as $city)
                                        <option value="{{ $city->pathao_id }}" @selected((string) old('pathao_city_id', $config->pathao_city_id) === (string) $city->pathao_id)>
                                            {{ $city->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Default Zone</label>
                                <select class="form-select" name="pathao_zone_id">
                                    <option value="">Select zone</option>
                                    @if($config->pathao_zone_id && ! $pathaoZones->contains('pathao_id', (int) $config->pathao_zone_id))
                                        <option value="{{ $config->pathao_zone_id }}" selected>Saved zone #{{ $config->pathao_zone_id }}</option>
                                    @endif
                                    @foreach($pathaoZones as $zone)
                                        <option value="{{ $zone->pathao_id }}" @selected((string) old('pathao_zone_id', $config->pathao_zone_id) === (string) $zone->pathao_id)>
                                            {{ $zone->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Default Area</label>
                                <select class="form-select" name="pathao_area_id">
                                    <option value="">Select area</option>
                                    @if($config->pathao_area_id && ! $pathaoAreas->contains('pathao_id', (int) $config->pathao_area_id))
                                        <option value="{{ $config->pathao_area_id }}" selected>Saved area #{{ $config->pathao_area_id }}</option>
                                    @endif
                                    @foreach($pathaoAreas as $area)
                                        <option value="{{ $area->pathao_id }}" @selected((string) old('pathao_area_id', $config->pathao_area_id) === (string) $area->pathao_id)>
                                            {{ $area->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Delivery Type</label>
                                <input class="form-control" name="pathao_delivery_type" value="{{ old('pathao_delivery_type', $config->pathao_delivery_type ?: 48) }}">
                            </div>
                            <div>
                                <label class="form-label">Item Type</label>
                                <input class="form-control" name="pathao_item_type" value="{{ old('pathao_item_type', $config->pathao_item_type ?: 2) }}">
                            </div>
                            <div>
                                <label class="form-label">Item Weight</label>
                                <input class="form-control" name="pathao_item_weight" value="{{ old('pathao_item_weight', $config->pathao_item_weight ?: 0.5) }}">
                            </div>
                            <div class="full d-flex flex-wrap gap-2 align-items-center">
                                <button
                                    class="btn btn-info"
                                    type="submit"
                                    formaction="{{ route('steadfast.couriers.pathao.sync-locations') }}"
                                    formmethod="POST"
                                >
                                    <x-core::icon name="ti ti-cloud-download" />
                                    Sync Pathao Locations
                                </button>
                                <span class="bdcm-courier-note flex-grow-1">
                                    Sync pulls stores, cities, zones, and areas from Pathao so you do not need to type raw IDs.
                                </span>
                            </div>
                        </div>
                    </div>
                </details>

                <details class="bdcm-courier-panel">
                    <summary>
                        <span>RedX Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        <div class="bdcm-courier-form-grid">
                            <label class="form-check form-switch full">
                                <input type="hidden" name="redx_enabled" value="0">
                                <input class="form-check-input" name="redx_enabled" type="checkbox" value="1" @checked((bool) $config->redx_enabled)>
                                <span class="form-check-label">Enable RedX API credentials</span>
                            </label>
                            <div>
                                <label class="form-label">API Token</label>
                                <input class="form-control" name="redx_api_token" type="password" value="{{ old('redx_api_token', $config->redx_api_token) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Store ID / Business ID</label>
                                <input class="form-control" name="redx_store_id" value="{{ old('redx_store_id', $config->redx_store_id) }}">
                            </div>
                            <div class="bdcm-courier-note full">RedX credentials are saved now. Real API sending will be connected in the RedX phase.</div>
                        </div>
                    </div>
                </details>

                <details class="bdcm-courier-panel">
                    <summary>
                        <span>eCourier Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        <div class="bdcm-courier-form-grid">
                            <label class="form-check form-switch full">
                                <input type="hidden" name="ecourier_enabled" value="0">
                                <input class="form-check-input" name="ecourier_enabled" type="checkbox" value="1" @checked((bool) $config->ecourier_enabled)>
                                <span class="form-check-label">Enable eCourier API credentials</span>
                            </label>
                            <div>
                                <label class="form-label">API Key</label>
                                <input class="form-control" name="ecourier_api_key" value="{{ old('ecourier_api_key', $config->ecourier_api_key) }}">
                            </div>
                            <div>
                                <label class="form-label">API Secret</label>
                                <input class="form-control" name="ecourier_api_secret" type="password" value="{{ old('ecourier_api_secret', $config->ecourier_api_secret) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">User ID</label>
                                <input class="form-control" name="ecourier_user_id" value="{{ old('ecourier_user_id', $config->ecourier_user_id) }}">
                            </div>
                            <div class="bdcm-courier-note full">eCourier credentials are saved now. Real API sending will be connected in the eCourier phase.</div>
                        </div>
                    </div>
                </details>
            </div>
        </form>
    </div>
@endsection
