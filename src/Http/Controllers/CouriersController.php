<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\PathaoLocation;
use Khairulkabir\Steadfast\Models\RedxLocation;
use Khairulkabir\Steadfast\Services\CourierManager;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeCourierService;
use Khairulkabir\Steadfast\Services\PathaoApiService;
use Khairulkabir\Steadfast\Services\RedxApiService;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CouriersController extends BaseController
{
    public function index(CourierManager $courierManager)
    {
        $this->pageTitle('Couriers');
        $config = SteadfastsConfig::query()->first() ?: new SteadfastsConfig();

        return view('plugins/steadfast::couriers.index', [
            'drivers' => $courierManager->drivers(),
            'config' => $config,
            'pathaoStores' => $this->pathaoLocations('store'),
            'pathaoCities' => $this->pathaoLocations('city'),
            'pathaoZones' => $this->pathaoLocations('zone'),
            'pathaoAreas' => $this->pathaoLocations('area'),
            'redxPickupStores' => $this->redxLocations('pickup_store'),
            'redxAreas' => $this->redxLocations('area'),
            'carrybeeStores' => session('carrybee_stores', []),
            'selectedCarrybeeStoreId' => old('carrybee_selected_store_id', $config->carrybee_store_id ?: session('carrybee_recommended_store_id', '')),
        ]);
    }

    public function update(Request $request)
    {
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $data = $request->validate([
            'enable_disable' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'steadfast_webhook_enabled' => ['nullable', 'boolean'],
            'steadfast_webhook_secret' => ['nullable', 'string', 'max:500'],
            'pathao_enabled' => ['nullable', 'boolean'],
            'pathao_base_url' => ['nullable', 'url', 'max:255'],
            'pathao_client_id' => ['nullable', 'string', 'max:255'],
            'pathao_client_secret' => ['nullable', 'string', 'max:500'],
            'pathao_username' => ['nullable', 'string', 'max:255'],
            'pathao_password' => ['nullable', 'string', 'max:500'],
            'pathao_store_id' => ['nullable', 'string', 'max:255'],
            'pathao_webhook_enabled' => ['nullable', 'boolean'],
            'pathao_webhook_secret' => ['nullable', 'string', 'max:500'],
            'pathao_webhook_integration_secret' => ['nullable', 'string', 'max:500'],
            'redx_enabled' => ['nullable', 'boolean'],
            'redx_environment' => ['nullable', 'in:sandbox,production'],
            'redx_base_url' => ['nullable', 'url', 'max:255'],
            'redx_api_token' => ['nullable', 'string', 'max:500'],
            'redx_store_id' => ['nullable', 'string', 'max:255'],
            'redx_default_pickup_store_id' => ['nullable', 'string', 'max:255'],
            'redx_default_pickup_area_id' => ['nullable', 'string', 'max:255'],
            'redx_default_parcel_weight' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'redx_webhook_enabled' => ['nullable', 'boolean'],
            'redx_webhook_token' => ['nullable', 'string', 'max:500'],
            'carrybee_enabled' => ['nullable', 'boolean'],
            'carrybee_environment' => ['nullable', 'in:sandbox,production'],
            'carrybee_sandbox_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_production_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_client_id' => ['nullable', 'string', 'max:255'],
            'carrybee_client_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_client_context' => ['nullable', 'string', 'max:500'],
            'carrybee_webhook_enabled' => ['nullable', 'boolean'],
            'carrybee_webhook_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_default_pickup_address' => ['nullable', 'string', 'max:1000'],
            'carrybee_test_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_create_order_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_status_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_stores_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_address_details_endpoint_path' => ['nullable', 'string', 'max:255'],
            'public_tracking_enabled' => ['nullable', 'boolean'],
            'tracking_page_slug' => ['nullable', 'string', 'max:120'],
            'tracking_otp_expiry_minutes' => ['nullable', 'integer', 'min:1', 'max:30'],
            'tracking_otp_resend_cooldown' => ['nullable', 'integer', 'min:15', 'max:600'],
            'tracking_support_phone' => ['nullable', 'string', 'max:50'],
            'tracking_whatsapp_link' => ['nullable', 'string', 'max:255'],
            'tracking_shop_name' => ['nullable', 'string', 'max:120'],
            'tracking_show_address' => ['nullable', 'boolean'],
            'tracking_show_cod_amount' => ['nullable', 'boolean'],
        ]);

        foreach (['enable_disable', 'notes', 'steadfast_webhook_enabled', 'pathao_enabled', 'pathao_webhook_enabled', 'redx_enabled', 'redx_webhook_enabled', 'carrybee_enabled', 'carrybee_webhook_enabled', 'public_tracking_enabled', 'tracking_show_address', 'tracking_show_cod_amount'] as $field) {
            if ($request->has($field)) {
                $data[$field] = (bool) ($data[$field] ?? false);
            }
        }

        $data = $this->sanitizeSettingsData($data, $config);
        $oldData = $config->getAttributes();

        $config->fill($data)->save();

        $logger = app(CourierActivityLogger::class);
        $logger->log('update_courier_settings', 'settings', $config, $logger->changedFields($oldData, $config->fresh()->getAttributes()));

        return redirect()->route('steadfast.couriers.index')->with('success_msg', 'Courier API settings saved successfully.');
    }

    public function testCarryBeeConnection(Request $request)
    {
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $data = $request->validate([
            'carrybee_enabled' => ['nullable', 'boolean'],
            'carrybee_environment' => ['nullable', 'in:sandbox,production'],
            'carrybee_sandbox_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_production_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_client_id' => ['nullable', 'string', 'max:255'],
            'carrybee_client_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_client_context' => ['nullable', 'string', 'max:500'],
            'carrybee_webhook_enabled' => ['nullable', 'boolean'],
            'carrybee_webhook_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_default_pickup_address' => ['nullable', 'string', 'max:1000'],
            'carrybee_test_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_create_order_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_status_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_stores_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_address_details_endpoint_path' => ['nullable', 'string', 'max:255'],
        ]);

        foreach (['carrybee_enabled', 'carrybee_webhook_enabled'] as $field) {
            if ($request->has($field)) {
                $data[$field] = (bool) ($data[$field] ?? false);
            }
        }

        $config->fill($this->sanitizeSettingsData($data, $config))->save();

        $result = app(CarryBeeCourierService::class)->testConnection();

        app(CourierActivityLogger::class)->log('test_courier_connection', 'couriers', $config, [
            'courier' => 'carrybee',
            'status' => ($result['ok'] ?? false) ? 'success' : 'fail',
            'message' => $result['message'] ?? null,
        ]);

        if (! ($result['ok'] ?? false)) {
            return redirect()->route('steadfast.couriers.index')->with('error_msg', $result['message'] ?? 'CarryBee connection test failed.');
        }

        return redirect()->route('steadfast.couriers.index')->with('success_msg', $result['message'] ?? 'CarryBee API endpoint is reachable.');
    }

    public function fetchCarryBeeStores(Request $request)
    {
        $this->saveCarryBeeRequestData($request);

        $carryBeeService = app(CarryBeeCourierService::class);
        $result = $carryBeeService->stores(true);

        if (! ($result['ok'] ?? false)) {
            return redirect()->route('steadfast.couriers.index')->with('error_msg', $result['message'] ?? 'CarryBee stores request failed.');
        }

        $stores = $carryBeeService->normalizeStores($result['data']['response'] ?? []);
        $validStores = array_values(array_filter($stores, fn (array $store) => $this->isValidCarryBeeStore($store)));
        $recommended = $this->recommendedCarryBeeStore($validStores);
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $savedStoreId = (string) ($config->carrybee_store_id ?: '');
        $savedStoreExists = $savedStoreId !== '' && collect($stores)->contains(fn (array $store) => (string) ($store['id'] ?? '') === $savedStoreId);

        if (! $validStores) {
            $firstStore = $stores[0] ?? null;
            $message = $firstStore
                ? $carryBeeService->storeNotSelectableMessage($firstStore)
                : 'No CarryBee pickup store found. Confirm the API environment/base URL and create a pickup store in CarryBee.';

            return redirect()
                ->route('steadfast.couriers.index')
                ->with('carrybee_stores', $stores)
                ->with('error_msg', $message);
        }

        $autoSavedStoreId = null;
        if (count($validStores) === 1 && (string) ($validStores[0]['id'] ?? '') !== $savedStoreId) {
            $oldStoreId = $savedStoreId;
            $autoSavedStoreId = (string) ($validStores[0]['id'] ?? '');
            $config->carrybee_store_id = $autoSavedStoreId;
            $config->save();

            app(CourierActivityLogger::class)->log('update_carrybee_default_store', 'couriers', $config, [
                'old_store_id' => $oldStoreId ?: null,
                'new_store_id' => $autoSavedStoreId,
                'source' => 'fetch_stores',
            ]);

            $savedStoreId = $autoSavedStoreId;
            $savedStoreExists = true;
        }

        $redirect = redirect()
            ->route('steadfast.couriers.index')
            ->with('carrybee_stores', $stores)
            ->with('carrybee_recommended_store_id', $recommended['id'] ?? null)
            ->with('success_msg', $autoSavedStoreId
                ? sprintf('CarryBee stores fetched. Default Store ID %s is approved and ready for parcel creation.', $autoSavedStoreId)
                : sprintf('CarryBee stores fetched. Found %d approved store(s).', count($validStores)));

        app(CourierActivityLogger::class)->log('fetch_courier_stores', 'couriers', [
            'courier' => 'carrybee',
        ], [
            'courier' => 'carrybee',
            'store_count' => count($stores),
            'approved_store_count' => count($validStores),
            'selected_store' => $autoSavedStoreId ?: ($savedStoreId ?: null),
        ]);

        if ($savedStoreId !== '' && ! $savedStoreExists) {
            $redirect->with('carrybee_store_warning', 'Current saved Store ID is not available in CarryBee stores list.');
        }

        return $redirect;
    }

    public function setCarryBeeDefaultStore(Request $request)
    {
        $this->saveCarryBeeRequestData($request);

        $data = $request->validate([
            'carrybee_selected_store_id' => ['nullable', 'string', 'max:100'],
            'carrybee_manual_store_id' => ['nullable', 'string', 'max:100'],
        ]);

        $selectedStoreId = trim((string) ($data['carrybee_selected_store_id'] ?? ''));
        $manualStoreId = trim((string) ($data['carrybee_manual_store_id'] ?? ''));
        $storeId = $selectedStoreId !== '' ? $selectedStoreId : $manualStoreId;

        if ($storeId === '') {
            return redirect()
                ->route('steadfast.couriers.index')
                ->with('error_msg', 'Default CarryBee Store ID is missing. Click Set Default Store and choose or manually add your approved CarryBee store ID.');
        }

        if ($selectedStoreId !== '') {
            $storeValidation = $this->validateCarryBeeStoreSelection($selectedStoreId);

            if (! ($storeValidation['ok'] ?? false)) {
                return redirect()
                    ->route('steadfast.couriers.index')
                    ->with('carrybee_stores', $storeValidation['stores'] ?? [])
                    ->with('carrybee_store_warning', 'Selected CarryBee Store ID is invalid or not approved/selectable.')
                    ->with('error_msg', 'Selected CarryBee Store ID is invalid or not approved.');
            }
        }

        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $oldStoreId = (string) ($config->carrybee_store_id ?: '');
        $config->carrybee_store_id = (string) $storeId;
        $config->save();

        app(CourierActivityLogger::class)->log('update_carrybee_default_store', 'couriers', $config, [
            'old_store_id' => $oldStoreId ?: null,
            'new_store_id' => (string) $storeId,
        ]);

        return redirect()
            ->route('steadfast.couriers.index')
            ->with('success_msg', 'Default CarryBee Store ID saved: ' . (string) $storeId);
    }

    public function syncPathaoLocations(Request $request)
    {
        $data = $request->validate([
            'pathao_enabled' => ['nullable', 'boolean'],
            'pathao_base_url' => ['required', 'url', 'max:255'],
            'pathao_client_id' => ['required', 'string', 'max:255'],
            'pathao_client_secret' => ['required', 'string', 'max:500'],
            'pathao_username' => ['required', 'string', 'max:255'],
            'pathao_password' => ['required', 'string', 'max:500'],
            'pathao_store_id' => ['nullable', 'string', 'max:255'],
        ]);

        $data['pathao_enabled'] = (bool) ($data['pathao_enabled'] ?? false);

        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $config->fill($data)->save();

        $result = app(PathaoApiService::class)->syncLocations();

        if (! ($result['ok'] ?? false)) {
            return redirect()->route('steadfast.couriers.index')->with('error_msg', $result['message'] ?? 'Pathao location sync failed.');
        }

        $counts = $result['counts'] ?? [];

        if (($counts['stores'] ?? 0) < 1) {
            return redirect()
                ->route('steadfast.couriers.index')
                ->with('error_msg', $result['message'] ?? 'Pathao API returned an empty stores list. Check credentials, approved stores, and base URL environment.');
        }

        if (! filled($config->pathao_store_id) && filled($result['first_store_id'] ?? null)) {
            $config->pathao_store_id = (string) $result['first_store_id'];
            $config->save();
        }

        $message = sprintf(
            'Pathao locations synced: %d stores, %d cities, %d zones, %d areas. %s',
            $counts['stores'] ?? 0,
            $counts['cities'] ?? 0,
            $counts['zones'] ?? 0,
            $counts['areas'] ?? 0,
            filled($config->pathao_store_id) ? 'Store ID ' . $config->pathao_store_id . ' is selected.' : 'Select a store and save settings.'
        );

        return redirect()->route('steadfast.couriers.index')->with('success_msg', $message);
    }

    public function syncRedxAreas(Request $request)
    {
        $this->saveRedxRequestData($request);

        $result = app(RedxApiService::class)->syncAreas();

        return $this->redxSyncResponse($result, 'RedX areas sync failed.');
    }

    public function syncRedxPickupStores(Request $request)
    {
        $this->saveRedxRequestData($request);

        $result = app(RedxApiService::class)->syncPickupStores();

        return $this->redxSyncResponse($result, 'RedX pickup store sync failed.');
    }

    public function logo(string $driver): BinaryFileResponse
    {
        $driver = strtolower($driver);
        $allowedDrivers = ['steadfast', 'pathao', 'redx', 'carrybee'];

        abort_unless(in_array($driver, $allowedDrivers, true), 404);

        $path = dirname(__DIR__, 3) . "/resources/images/couriers/{$driver}.png";

        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    private function pathaoLocations(string $type)
    {
        return PathaoLocation::query()
            ->where('type', $type)
            ->orderBy('name')
            ->get();
    }

    private function redxLocations(string $type)
    {
        return RedxLocation::query()
            ->where('type', $type)
            ->orderBy('name')
            ->get();
    }

    protected function saveRedxRequestData(Request $request): void
    {
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $data = $request->validate([
            'redx_enabled' => ['nullable', 'boolean'],
            'redx_environment' => ['nullable', 'in:sandbox,production'],
            'redx_base_url' => ['nullable', 'url', 'max:255'],
            'redx_api_token' => ['nullable', 'string', 'max:500'],
            'redx_store_id' => ['nullable', 'string', 'max:255'],
            'redx_default_pickup_store_id' => ['nullable', 'string', 'max:255'],
            'redx_default_pickup_area_id' => ['nullable', 'string', 'max:255'],
            'redx_default_parcel_weight' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'redx_webhook_enabled' => ['nullable', 'boolean'],
            'redx_webhook_token' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (['redx_enabled', 'redx_webhook_enabled'] as $field) {
            if ($request->has($field)) {
                $data[$field] = (bool) ($data[$field] ?? false);
            }
        }

        $config->fill($this->sanitizeSettingsData($data, $config))->save();
    }

    protected function saveCarryBeeRequestData(Request $request): void
    {
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $data = $request->validate([
            'carrybee_enabled' => ['nullable', 'boolean'],
            'carrybee_environment' => ['nullable', 'in:sandbox,production'],
            'carrybee_sandbox_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_production_base_url' => ['nullable', 'url', 'max:255'],
            'carrybee_client_id' => ['nullable', 'string', 'max:255'],
            'carrybee_client_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_client_context' => ['nullable', 'string', 'max:500'],
            'carrybee_webhook_enabled' => ['nullable', 'boolean'],
            'carrybee_webhook_secret' => ['nullable', 'string', 'max:500'],
            'carrybee_default_pickup_address' => ['nullable', 'string', 'max:1000'],
            'carrybee_test_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_create_order_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_status_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_stores_endpoint_path' => ['nullable', 'string', 'max:255'],
            'carrybee_address_details_endpoint_path' => ['nullable', 'string', 'max:255'],
        ]);

        foreach (['carrybee_enabled', 'carrybee_webhook_enabled'] as $field) {
            if ($request->has($field)) {
                $data[$field] = (bool) ($data[$field] ?? false);
            }
        }

        $config->fill($this->sanitizeSettingsData($data, $config))->save();
    }

    protected function sanitizeSettingsData(array $data, SteadfastsConfig $config): array
    {
        foreach ($data as $field => $value) {
            if (! is_string($value) || ! $this->isTemplateValue($value)) {
                continue;
            }

            $existing = $config->getAttribute($field);
            $data[$field] = is_string($existing) && $this->isTemplateValue($existing) ? null : $existing;
        }

        foreach (['redx_default_pickup_store_id', 'redx_default_pickup_area_id', 'redx_webhook_token'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            if ($data[$field] === '') {
                $data[$field] = null;
            }
        }

        $data['redx_default_parcel_weight'] = $this->safeRedxParcelWeight(
            $data['redx_default_parcel_weight'] ?? null,
            $config->redx_default_parcel_weight
        );

        return $data;
    }

    protected function safeRedxParcelWeight(mixed $value, mixed $existing): float
    {
        if (is_string($value) && $this->isTemplateValue($value)) {
            $value = null;
        }

        if ($value === null || $value === '') {
            $value = is_string($existing) && $this->isTemplateValue($existing) ? null : $existing;
        }

        if (! is_numeric($value) || (float) $value <= 0) {
            return 0.5;
        }

        return (float) $value;
    }

    protected function isTemplateValue(string $value): bool
    {
        return str_contains($value, '{{')
            || str_contains($value, '}}')
            || str_contains($value, '<?php')
            || str_contains($value, '@php');
    }

    protected function redxSyncResponse(array $result, string $fallbackError)
    {
        if (! ($result['ok'] ?? false)) {
            return redirect()->route('steadfast.couriers.index')->with('error_msg', $result['message'] ?? $fallbackError);
        }

        return redirect()->route('steadfast.couriers.index')->with('success_msg', $result['message'] ?? 'RedX data synced successfully.');
    }

    protected function recommendedCarryBeeStore(array $stores): ?array
    {
        foreach ($stores as $store) {
            if ($this->isValidCarryBeeStore($store) && ($store['default'] ?? false)) {
                return $store;
            }
        }

        foreach ($stores as $store) {
            if ($this->isValidCarryBeeStore($store)) {
                return $store;
            }
        }

        return $stores[0] ?? null;
    }

    protected function validateCarryBeeStoreSelection(string $storeId): array
    {
        $service = app(CarryBeeCourierService::class);
        $result = $service->stores(false);

        if (! ($result['ok'] ?? false)) {
            return [
                'ok' => false,
                'message' => $result['message'] ?? 'CarryBee stores request failed.',
                'stores' => [],
            ];
        }

        $stores = $service->normalizeStores($result['data']['response'] ?? []);
        $matched = null;

        foreach ($stores as $store) {
            if ((string) ($store['id'] ?? '') === $storeId) {
                $matched = $store;
                break;
            }
        }

        return [
            'ok' => (bool) ($matched && $this->isValidCarryBeeStore($matched)),
            'matched_store' => $matched,
            'stores' => $stores,
        ];
    }

    protected function isValidCarryBeeStore(array $store): bool
    {
        return (bool) ($store['valid_for_create'] ?? false);
    }
}
