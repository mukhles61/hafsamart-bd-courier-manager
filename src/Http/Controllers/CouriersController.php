<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Models\PathaoLocation;
use Khairulkabir\Steadfast\Services\CourierManager;
use Khairulkabir\Steadfast\Services\PathaoApiService;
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
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enable_disable' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'pathao_enabled' => ['nullable', 'boolean'],
            'pathao_base_url' => ['nullable', 'url', 'max:255'],
            'pathao_client_id' => ['nullable', 'string', 'max:255'],
            'pathao_client_secret' => ['nullable', 'string', 'max:500'],
            'pathao_username' => ['nullable', 'string', 'max:255'],
            'pathao_password' => ['nullable', 'string', 'max:500'],
            'pathao_store_id' => ['nullable', 'string', 'max:255'],
            'pathao_city_id' => ['nullable', 'string', 'max:255'],
            'pathao_zone_id' => ['nullable', 'string', 'max:255'],
            'pathao_area_id' => ['nullable', 'string', 'max:255'],
            'pathao_delivery_type' => ['nullable', 'integer'],
            'pathao_item_type' => ['nullable', 'integer'],
            'pathao_item_weight' => ['nullable', 'numeric', 'min:0.1'],
            'redx_enabled' => ['nullable', 'boolean'],
            'redx_api_token' => ['nullable', 'string', 'max:500'],
            'redx_store_id' => ['nullable', 'string', 'max:255'],
            'ecourier_enabled' => ['nullable', 'boolean'],
            'ecourier_api_key' => ['nullable', 'string', 'max:500'],
            'ecourier_api_secret' => ['nullable', 'string', 'max:500'],
            'ecourier_user_id' => ['nullable', 'string', 'max:255'],
        ]);

        foreach (['enable_disable', 'notes', 'pathao_enabled', 'redx_enabled', 'ecourier_enabled'] as $field) {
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
            'pathao_city_id' => ['nullable', 'string', 'max:255'],
            'pathao_zone_id' => ['nullable', 'string', 'max:255'],
            'pathao_area_id' => ['nullable', 'string', 'max:255'],
            'pathao_delivery_type' => ['nullable', 'integer'],
            'pathao_item_type' => ['nullable', 'integer'],
            'pathao_item_weight' => ['nullable', 'numeric', 'min:0.1'],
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

    public function logo(string $driver): BinaryFileResponse
    {
        $driver = strtolower($driver);
        $allowedDrivers = ['steadfast', 'pathao', 'redx', 'ecourier'];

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
}
