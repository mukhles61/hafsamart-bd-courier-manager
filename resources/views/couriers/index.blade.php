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

        .bdcm-store-table-wrap {
            overflow-x: auto;
        }

        .bdcm-store-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e5eaf2;
        }

        .bdcm-store-table th,
        .bdcm-store-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #e5eaf2;
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
        }

        .bdcm-store-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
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
                Settings
            </a>
        </div>

        @if (session('success_msg'))
            <div class="alert alert-success">{{ session('success_msg') }}</div>
        @endif

        @if (session('error_msg'))
            <div class="alert alert-danger">{{ session('error_msg') }}</div>
        @endif

        @if (session('carrybee_store_warning'))
            <div class="alert alert-warning">{{ session('carrybee_store_warning') }}</div>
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
                            {{ $driver['enabled'] ? 'Enabled' : 'Not configured' }}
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
                        <span>SteadFast Courier Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        @php
                            $cleanSettingsValue = static function ($value, $fallback = '') {
                                $value = (string) ($value ?? '');

                                if (str_contains($value, '{{') || str_contains($value, '}}') || str_contains($value, '<?php') || str_contains($value, '@php')) {
                                    return $fallback;
                                }

                                return $value;
                            };
                            $savedRedxStore = $cleanSettingsValue(old('redx_default_pickup_store_id', $config->redx_default_pickup_store_id ?: $config->redx_store_id));
                            $savedRedxArea = $cleanSettingsValue(old('redx_default_pickup_area_id', $config->redx_default_pickup_area_id));
                            $redxParcelWeight = $cleanSettingsValue(old('redx_default_parcel_weight', $config->redx_default_parcel_weight), '0.50') ?: '0.50';
                            $redxWebhookToken = $cleanSettingsValue(old('redx_webhook_token', $config->redx_webhook_token));
                        @endphp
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
                            <label class="form-check form-switch full">
                                <input type="hidden" name="steadfast_webhook_enabled" value="0">
                                <input class="form-check-input" name="steadfast_webhook_enabled" type="checkbox" value="1" @checked((bool) $config->steadfast_webhook_enabled)>
                                <span class="form-check-label">Enable SteadFast webhook</span>
                            </label>
                            <div>
                                <label class="form-label">Webhook Callback URL</label>
                                <div class="input-group">
                                    <input class="form-control" value="{{ route('steadfast.webhooks.steadfast') }}" readonly>
                                    <button class="btn btn-outline-secondary bdcm-copy-webhook" type="button" data-copy="{{ route('steadfast.webhooks.steadfast') }}">
                                        <x-core::icon name="ti ti-copy" />
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Webhook Secret (optional)</label>
                                <input class="form-control" name="steadfast_webhook_secret" type="password" value="{{ old('steadfast_webhook_secret', $config->steadfast_webhook_secret) }}" autocomplete="off">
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
                            <label class="form-check form-switch full">
                                <input type="hidden" name="pathao_webhook_enabled" value="0">
                                <input class="form-check-input" name="pathao_webhook_enabled" type="checkbox" value="1" @checked((bool) $config->pathao_webhook_enabled)>
                                <span class="form-check-label">Enable Pathao webhook</span>
                            </label>
                            <div>
                                <label class="form-label">Webhook Callback URL</label>
                                <div class="input-group">
                                    <input class="form-control" value="{{ route('steadfast.webhooks.pathao') }}" readonly>
                                    <button class="btn btn-outline-secondary bdcm-copy-webhook" type="button" data-copy="{{ route('steadfast.webhooks.pathao') }}">
                                        <x-core::icon name="ti ti-copy" />
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Webhook Secret</label>
                                <input class="form-control" name="pathao_webhook_secret" type="password" value="{{ old('pathao_webhook_secret', $config->pathao_webhook_secret) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Integration Verification Secret</label>
                                <input class="form-control" name="pathao_webhook_integration_secret" type="password" value="{{ old('pathao_webhook_integration_secret', $config->pathao_webhook_integration_secret) }}" autocomplete="off">
                            </div>
                            <div class="full d-flex flex-wrap gap-2">
                                <button class="btn btn-info" type="submit" formaction="{{ route('steadfast.couriers.pathao.sync-locations') }}">
                                    <x-core::icon name="ti ti-building-store" />
                                    Fetch Pathao Stores
                                </button>
                            </div>
                            <div class="bdcm-courier-note full">Fetch Pathao Stores authenticates with the saved credentials, loads available stores, and selects the first store automatically when no Store ID is saved. If the API returns no stores, check store approval and the base URL environment.</div>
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
                                <label class="form-label">Environment</label>
                                <select class="form-select" name="redx_environment">
                                    <option value="sandbox" @selected(old('redx_environment', $config->redx_environment ?: 'sandbox') === 'sandbox')>Sandbox</option>
                                    <option value="production" @selected(old('redx_environment', $config->redx_environment) === 'production')>Production</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">API Base URL</label>
                                <input class="form-control" name="redx_base_url" value="{{ old('redx_base_url', $config->redx_base_url ?: 'https://sandbox.redx.com.bd/v1.0.0-beta') }}">
                            </div>
                            <div>
                                <label class="form-label">API Token</label>
                                <input class="form-control" name="redx_api_token" type="password" value="{{ old('redx_api_token', $config->redx_api_token) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Legacy Store ID</label>
                                <input class="form-control" name="redx_store_id" value="{{ old('redx_store_id', $config->redx_store_id) }}">
                            </div>
                            <div>
                                <label class="form-label">Default Pickup Store ID</label>
                                <select class="form-select" name="redx_default_pickup_store_id">
                                    <option value="">Select pickup store</option>
                                    @if($savedRedxStore && ! $redxPickupStores->contains('redx_id', (string) $savedRedxStore))
                                        <option value="{{ $savedRedxStore }}" selected>Saved store #{{ $savedRedxStore }}</option>
                                    @endif
                                    @foreach($redxPickupStores as $store)
                                        <option value="{{ $store->redx_id }}" @selected((string) $savedRedxStore === (string) $store->redx_id)>
                                            {{ $store->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Default Pickup Area ID</label>
                                <select class="form-select" name="redx_default_pickup_area_id">
                                    <option value="">Select pickup area</option>
                                    @if($savedRedxArea && ! $redxAreas->contains('redx_id', (string) $savedRedxArea))
                                        <option value="{{ $savedRedxArea }}" selected>Saved area #{{ $savedRedxArea }}</option>
                                    @endif
                                    @foreach($redxAreas as $area)
                                        <option value="{{ $area->redx_id }}" @selected((string) $savedRedxArea === (string) $area->redx_id)>
                                            {{ $area->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Default Parcel Weight</label>
                                <input class="form-control" name="redx_default_parcel_weight" type="number" min="0.1" step="0.1" value="{{ $redxParcelWeight }}">
                            </div>
                            <label class="form-check form-switch full">
                                <input type="hidden" name="redx_webhook_enabled" value="0">
                                <input class="form-check-input" name="redx_webhook_enabled" type="checkbox" value="1" @checked((bool) $config->redx_webhook_enabled)>
                                <span class="form-check-label">Enable RedX webhook</span>
                            </label>
                            <div>
                                <label class="form-label">Webhook Callback URL</label>
                                <div class="input-group">
                                    <input class="form-control" value="{{ route('steadfast.webhooks.redx') }}" readonly>
                                    <button class="btn btn-outline-secondary bdcm-copy-webhook" type="button" data-copy="{{ route('steadfast.webhooks.redx') }}">
                                        <x-core::icon name="ti ti-copy" />
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Webhook Token</label>
                                <input class="form-control" name="redx_webhook_token" type="password" value="{{ $redxWebhookToken }}" autocomplete="off">
                            </div>
                            <div class="full d-flex flex-wrap gap-2">
                                <button class="btn btn-info" type="submit" formaction="{{ route('steadfast.couriers.redx.sync-areas') }}">
                                    <x-core::icon name="ti ti-cloud-download" />
                                    Sync RedX Areas
                                </button>
                                <button class="btn btn-info" type="submit" formaction="{{ route('steadfast.couriers.redx.sync-pickup-stores') }}">
                                    <x-core::icon name="ti ti-building-store" />
                                    Sync RedX Pickup Stores
                                </button>
                            </div>
                            <div class="bdcm-courier-note full">RedX create parcel, status sync, and webhook support are connected. Connected — No balance API.</div>
                        </div>
                    </div>
                </details>

                <details class="bdcm-courier-panel">
                    <summary>
                        <span>CarryBee Settings</span>
                        <x-core::icon name="ti ti-chevron-down" />
                    </summary>
                    <div class="bdcm-courier-panel-body">
                        @php
                            $carrybeeStores = $carrybeeStores ?? session('carrybee_stores', []);
                            $selectedCarrybeeStoreId = $selectedCarrybeeStoreId ?? old('carrybee_selected_store_id', $config->carrybee_store_id ?: session('carrybee_recommended_store_id', ''));
                            $savedCarrybeeStoreId = (string) ($config->carrybee_store_id ?: '');
                            $validCarrybeeStores = array_values(array_filter($carrybeeStores, static fn ($store) => (bool) data_get($store, 'valid_for_create')));
                            $currentCarrybeeStoreReturned = $selectedCarrybeeStoreId && collect($carrybeeStores)->contains(fn ($store) => (string) data_get($store, 'id') === (string) $selectedCarrybeeStoreId);
                            $selectedCarrybeeStore = $selectedCarrybeeStoreId ? collect($carrybeeStores)->first(fn ($store) => (string) data_get($store, 'id') === (string) $selectedCarrybeeStoreId) : null;
                        @endphp
                        <div class="bdcm-courier-form-grid">
                            <label class="form-check form-switch full">
                                <input type="hidden" name="carrybee_enabled" value="0">
                                <input class="form-check-input" name="carrybee_enabled" type="checkbox" value="1" @if ((bool) old('carrybee_enabled', $config->carrybee_enabled)) checked @endif>
                                <span class="form-check-label">Enable CarryBee API credentials</span>
                            </label>
                            <div>
                                <label class="form-label">Environment</label>
                                <select class="form-select" name="carrybee_environment">
                                    <option value="sandbox" @if (old('carrybee_environment', $config->carrybee_environment ?: 'sandbox') === 'sandbox') selected @endif>Sandbox</option>
                                    <option value="production" @if (old('carrybee_environment', $config->carrybee_environment ?: 'sandbox') === 'production') selected @endif>Production</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Sandbox Base URL</label>
                                <input class="form-control" name="carrybee_sandbox_base_url" value="{{ old('carrybee_sandbox_base_url', $config->carrybee_sandbox_base_url ?: 'https://sandbox.carrybee.com') }}">
                            </div>
                            <div>
                                <label class="form-label">Production Base URL</label>
                                <input class="form-control" name="carrybee_production_base_url" value="{{ old('carrybee_production_base_url', $config->carrybee_production_base_url) }}">
                            </div>
                            <div>
                                <label class="form-label">Client ID</label>
                                <input class="form-control" name="carrybee_client_id" type="password" value="{{ old('carrybee_client_id', $config->carrybee_client_id) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Client Secret</label>
                                <input class="form-control" name="carrybee_client_secret" type="password" value="{{ old('carrybee_client_secret', $config->carrybee_client_secret) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Client Context</label>
                                <input class="form-control" name="carrybee_client_context" type="password" value="{{ old('carrybee_client_context', $config->carrybee_client_context) }}" autocomplete="off">
                            </div>
                            <label class="form-check form-switch full">
                                <input type="hidden" name="carrybee_webhook_enabled" value="0">
                                <input class="form-check-input" name="carrybee_webhook_enabled" type="checkbox" value="1" @if ((bool) old('carrybee_webhook_enabled', $config->carrybee_webhook_enabled)) checked @endif>
                                <span class="form-check-label">Enable CarryBee webhook</span>
                            </label>
                            <div>
                                <label class="form-label">Webhook Callback URL</label>
                                <div class="input-group">
                                    <input class="form-control" value="{{ route('steadfast.webhooks.carrybee') }}" readonly>
                                    <button class="btn btn-outline-secondary bdcm-copy-webhook" type="button" data-copy="{{ route('steadfast.webhooks.carrybee') }}">
                                        <x-core::icon name="ti ti-copy" />
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Webhook Secret</label>
                                <input class="form-control" name="carrybee_webhook_secret" type="password" value="{{ old('carrybee_webhook_secret', $config->carrybee_webhook_secret) }}" autocomplete="off">
                            </div>
                            <div>
                                <label class="form-label">Default CarryBee Store ID</label>
                                <input class="form-control" value="{{ $savedCarrybeeStoreId ? 'Default CarryBee Store ID: ' . $savedCarrybeeStoreId : 'Default CarryBee Store ID is missing' }}" readonly>
                                @if (! $savedCarrybeeStoreId)
                                    <div class="text-warning small mt-1">Default CarryBee Store ID is missing. Click Set Default Store and choose or manually add your approved CarryBee store ID.</div>
                                @endif
                            </div>
                            @if ($selectedCarrybeeStoreId && ! $currentCarrybeeStoreReturned && ! empty($carrybeeStores))
                                <div class="alert alert-warning full mb-0">Current saved Store ID is not available in CarryBee stores list.</div>
                            @endif
                            @if ($selectedCarrybeeStore && ! data_get($selectedCarrybeeStore, 'valid_for_create'))
                                <div class="alert alert-warning full mb-0">CarryBee store found but not approved/selectable for API parcel creation. Contact CarryBee support to approve Store ID {{ data_get($selectedCarrybeeStore, 'id') }}.</div>
                            @endif
                            <div class="full d-flex flex-wrap gap-2">
                                <button class="btn btn-info" type="submit" formaction="{{ route('steadfast.couriers.carrybee.test-connection') }}">
                                    <x-core::icon name="ti ti-plug-connected" />
                                    Test CarryBee Connection
                                </button>
                                <button class="btn btn-info" type="submit" formaction="{{ route('steadfast.couriers.carrybee.fetch-stores') }}">
                                    <x-core::icon name="ti ti-building-store" />
                                    Fetch Stores
                                </button>
                            </div>
                            <div class="bdcm-courier-note full">
                                Use Set Default Store to update Store ID safely. Default Pickup Address is separate and is not used as Store ID.
                            </div>
                            <div class="full bdcm-courier-panel" style="padding: 14px; border-radius: 8px;">
                                <div class="bdcm-courier-settings-head" style="padding: 0 0 12px; border-bottom: 0;">
                                    <div>
                                        <h3 class="bdcm-courier-settings-title" style="font-size: 15px;">Set Default Store</h3>
                                        <div class="bdcm-courier-note">Choose an approved active store from Fetch Stores, or manually enter the Store ID if fetching fails.</div>
                                    </div>
                                </div>
                                <div class="bdcm-courier-form-grid">
                                    <div>
                                        <label class="form-label">Approved Store</label>
                                        <select class="form-select" name="carrybee_selected_store_id">
                                            <option value="">Select approved fetched store</option>
                                            @foreach ($validCarrybeeStores as $store)
                                                <option value="{{ data_get($store, 'id') }}" @if ((string) old('carrybee_selected_store_id', $selectedCarrybeeStoreId) === (string) data_get($store, 'id')) selected @endif>
                                                    #{{ data_get($store, 'id') }} - {{ data_get($store, 'name', data_get($store, 'id')) }}{{ data_get($store, 'default', false) ? ' - Default pickup' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">Manual Store ID</label>
                                        <input class="form-control" name="carrybee_manual_store_id" value="{{ old('carrybee_manual_store_id') }}" placeholder="14265">
                                    </div>
                                    <div class="full">
                                        <button class="btn btn-primary" type="submit" formaction="{{ route('steadfast.couriers.carrybee.default-store') }}">
                                            <x-core::icon name="ti ti-check" />
                                            Set Default Store
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @if (! empty($carrybeeStores))
                                <div class="full bdcm-store-table-wrap">
                                    <table class="bdcm-store-table">
                                        <thead>
                                            <tr>
                                                <th>Store ID</th>
                                                <th>Name</th>
                                                <th>Address</th>
                                                <th>Status</th>
                                                <th>Set</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($carrybeeStores as $store)
                                                @php($isSelectableCarrybeeStore = (bool) data_get($store, 'valid_for_create'))
                                                <tr>
                                                    <td>{{ data_get($store, 'id') }}</td>
                                                    <td>{{ data_get($store, 'name', '-') }}</td>
                                                    <td>{{ data_get($store, 'address', '-') ?: '-' }}</td>
                                                    <td>
                                                        {{ data_get($store, 'status', data_get($store, 'approved') ? 'approved' : '-') }}
                                                        / {{ data_get($store, 'active') ? 'Active' : 'Inactive' }}
                                                        / {{ data_get($store, 'selectable') ? 'Selectable' : 'Not selectable' }}
                                                    </td>
                                                    <td>
                                                        @if($isSelectableCarrybeeStore)
                                                            <button class="btn btn-sm btn-outline-primary" type="submit" name="carrybee_selected_store_id" value="{{ data_get($store, 'id') }}" formaction="{{ route('steadfast.couriers.carrybee.default-store') }}">
                                                                Set Default Store
                                                            </button>
                                                        @else
                                                            <span class="text-muted">Not approved</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                            <details class="full bdcm-courier-panel">
                                <summary>
                                    <span>Advanced API Endpoint Settings</span>
                                    <x-core::icon name="ti ti-chevron-down" />
                                </summary>
                                <div class="bdcm-courier-panel-body">
                                    <div class="bdcm-courier-form-grid">
                                        <div>
                                            <label class="form-label">Default Pickup Address</label>
                                            <input class="form-control" name="carrybee_default_pickup_address" value="{{ old('carrybee_default_pickup_address', $config->carrybee_default_pickup_address) }}">
                                        </div>
                                        <div>
                                            <label class="form-label">Test Endpoint Path</label>
                                            <input class="form-control" name="carrybee_test_endpoint_path" value="{{ old('carrybee_test_endpoint_path', $config->carrybee_test_endpoint_path ?: '/api/v2/cities') }}" placeholder="/api/v2/cities">
                                        </div>
                                        <div>
                                            <label class="form-label">Create Parcel Endpoint Path</label>
                                            <input class="form-control" name="carrybee_create_order_endpoint_path" value="{{ old('carrybee_create_order_endpoint_path', $config->carrybee_create_order_endpoint_path ?: '/api/v2/orders') }}" placeholder="/api/v2/orders">
                                        </div>
                                        <div>
                                            <label class="form-label">Status Endpoint Path</label>
                                            <input class="form-control" name="carrybee_status_endpoint_path" value="{{ old('carrybee_status_endpoint_path', $config->carrybee_status_endpoint_path ?: '/api/v2/orders/{tracking}/details') }}" placeholder="/api/v2/orders/{tracking}/details">
                                        </div>
                                        <div>
                                            <label class="form-label">Stores Endpoint Path</label>
                                            <input class="form-control" name="carrybee_stores_endpoint_path" value="{{ old('carrybee_stores_endpoint_path', $config->carrybee_stores_endpoint_path ?: '/api/v2/stores') }}" placeholder="/api/v2/stores">
                                        </div>
                                        <div>
                                            <label class="form-label">Address Details Endpoint Path</label>
                                            <input class="form-control" name="carrybee_address_details_endpoint_path" value="{{ old('carrybee_address_details_endpoint_path', $config->carrybee_address_details_endpoint_path ?: '/api/v2/address-details') }}" placeholder="/api/v2/address-details">
                                        </div>
                                    </div>
                                </div>
                            </details>
                            <div class="bdcm-courier-note full">CarryBee API credentials can be connected while parcel sending is blocked by store approval. A store must be active, approved, and selectable before it can be used for parcel creation.</div>
                        </div>
                    </div>
                </details>
            </div>
        </form>
    </div>
    <script>
        document.querySelectorAll('.bdcm-copy-webhook').forEach((button) => {
            button.addEventListener('click', () => {
                navigator.clipboard.writeText(button.dataset.copy || '').then(() => {
                    if (window.Botble) {
                        Botble.showSuccess('Webhook URL copied.');
                    }
                });
            });
        });
    </script>
@endsection
