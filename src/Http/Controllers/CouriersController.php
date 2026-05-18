<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\PathaoLocation;
use Khairulkabir\Steadfast\Models\RedxLocation;
use Khairulkabir\Steadfast\Services\CourierManager;
use Khairulkabir\Steadfast\Services\PathaoApiService;
use Khairulkabir\Steadfast\Services\RedxApiService;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CouriersController extends BaseController
{
    public function index(CourierManager $courierManager)
    {
        $this->pageTitle('Couriers');

        return view('plugins/steadfast::couriers.index', [
            'drivers' => $courierManager->drivers(),
            'config' => SteadfastsConfig::query()->first() ?: new SteadfastsConfig(),
            'pathaoStores' => $this->pathaoLocations('store'),
            'pathaoCities' => $this->pathaoLocations('city'),
            'pathaoZones' => $this->pathaoLocations('zone'),
            'pathaoAreas' => $this->pathaoLocations('area'),
            'redxPickupStores' => $this->redxLocations('pickup_store'),
            'redxAreas' => $this->redxLocations('area'),
        ]);
    }

    public function update(Request $request)
    {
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
            'ecourier_enabled' => ['nullable', 'boolean'],
            'ecourier_api_key' => ['nullable', 'string', 'max:500'],
            'ecourier_api_secret' => ['nullable', 'string', 'max:500'],
            'ecourier_user_id' => ['nullable', 'string', 'max:255'],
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

        foreach (['enable_disable', 'notes', 'steadfast_webhook_enabled', 'pathao_enabled', 'pathao_webhook_enabled', 'redx_enabled', 'redx_webhook_enabled', 'ecourier_enabled', 'public_tracking_enabled', 'tracking_show_address', 'tracking_show_cod_amount'] as $field) {
            $data[$field] = (bool) ($data[$field] ?? false);
        }

        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $config->fill($data)->save();

        return redirect()->route('steadfast.couriers.index')->with('success_msg', 'Courier API settings saved successfully.');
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
        $message = sprintf(
            'Pathao locations synced: %d stores, %d cities, %d zones, %d areas.',
            $counts['stores'] ?? 0,
            $counts['cities'] ?? 0,
            $counts['zones'] ?? 0,
            $counts['areas'] ?? 0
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
        $allowedDrivers = ['steadfast', 'pathao', 'redx', 'ecourier', 'carrybee'];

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
            $data[$field] = (bool) ($data[$field] ?? false);
        }

        SteadfastsConfig::query()->firstOrNew(['id' => 1])->fill($data)->save();
    }

    protected function redxSyncResponse(array $result, string $fallbackError)
    {
        if (! ($result['ok'] ?? false)) {
            return redirect()->route('steadfast.couriers.index')->with('error_msg', $result['message'] ?? $fallbackError);
        }

        return redirect()->route('steadfast.couriers.index')->with('success_msg', $result['message'] ?? 'RedX data synced successfully.');
    }
}
