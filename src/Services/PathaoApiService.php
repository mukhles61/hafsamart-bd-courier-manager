<?php

namespace Khairulkabir\Steadfast\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Khairulkabir\Steadfast\Models\PathaoLocation;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;

class PathaoApiService
{
    protected SteadfastsConfig $config;

    protected string $baseUrl;

    public function __construct()
    {
        $this->config = SteadfastsConfig::query()->firstOrNew();
        $this->baseUrl = rtrim($this->config->pathao_base_url ?: 'https://api-hermes.pathao.com', '/');
    }

    public function isConfigured(): bool
    {
        return (bool) $this->config->pathao_enabled
            && filled($this->config->pathao_client_id)
            && filled($this->config->pathao_client_secret)
            && filled($this->config->pathao_username)
            && filled($this->config->pathao_password)
            && filled($this->config->pathao_store_id);
    }

    public function placeOrder(array $data): array
    {
        if (! $this->isConfigured()) {
            return $this->failed('Please enable Pathao and fill client, login, and store settings.');
        }

        $token = $this->accessToken();

        if (! $token['ok']) {
            return $token;
        }

        $payload = $this->payload($data);

        try {
            $response = Http::withToken($token['access_token'])
                ->acceptJson()
                ->asJson()
                ->withoutVerifying()
                ->post($this->baseUrl . '/aladdin/api/v1/orders', $payload);
        } catch (\Throwable $exception) {
            return $this->failed('Pathao create order request failed: ' . $exception->getMessage());
        }

        return $this->normalizeCreateOrderResponse($response->json(), $response->status(), $payload, $response->body());
    }

    public function accessToken(): array
    {
        $cacheKey = 'bdcm_pathao_access_token_' . md5(implode('|', [
            $this->baseUrl,
            $this->config->pathao_client_id,
            $this->config->pathao_username,
        ]));

        if ($cached = Cache::get($cacheKey)) {
            return ['ok' => true, 'access_token' => $cached];
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withoutVerifying()
                ->post($this->baseUrl . '/aladdin/api/v1/issue-token', [
                    'client_id' => $this->config->pathao_client_id,
                    'client_secret' => $this->config->pathao_client_secret,
                    'username' => $this->config->pathao_username,
                    'password' => $this->config->pathao_password,
                    'grant_type' => 'password',
                ]);
        } catch (\Throwable $exception) {
            return $this->failed('Pathao token request failed: ' . $exception->getMessage());
        }

        $decoded = $response->json();
        $accessToken = $decoded['access_token'] ?? $decoded['data']['access_token'] ?? null;
        $expiresIn = (int) ($decoded['expires_in'] ?? $decoded['data']['expires_in'] ?? 3600);

        if (! $response->successful() || ! $accessToken) {
            return $this->failed($decoded['message'] ?? 'Pathao token request was rejected.', $decoded, $response->status(), $response->body());
        }

        Cache::put($cacheKey, $accessToken, max(60, $expiresIn - 120));

        return ['ok' => true, 'access_token' => $accessToken];
    }

    public function syncLocations(): array
    {
        if (! $this->isCredentialReady()) {
            return $this->failed('Please fill Pathao base URL, client credentials, username, and password first.');
        }

        $token = $this->accessToken();

        if (! $token['ok']) {
            return $token;
        }

        $headers = ['Authorization' => 'Bearer ' . $token['access_token']];

        try {
            $stores = $this->getApiCollection('/aladdin/api/v1/stores', $headers, 'store_id', 'store_name', 'store');
            $cities = $this->getApiCollection('/aladdin/api/v1/countries/1/city-list', $headers, 'city_id', 'city_name', 'city');

            $cityId = (int) ($this->config->pathao_city_id ?: ($stores['first_city_id'] ?? 1));
            $zones = $this->getApiCollection("/aladdin/api/v1/cities/{$cityId}/zone-list", $headers, 'zone_id', 'zone_name', 'zone', $cityId);

            $zoneId = (int) ($this->config->pathao_zone_id ?: ($stores['first_zone_id'] ?? 0));
            $areas = $zoneId > 0
                ? $this->getApiCollection("/aladdin/api/v1/zones/{$zoneId}/area-list", $headers, 'area_id', 'area_name', 'area', $zoneId)
                : ['count' => 0];
        } catch (\Throwable $exception) {
            return $this->failed('Pathao location sync failed: ' . $exception->getMessage());
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => $stores['count'] > 0
                ? 'Pathao locations synced successfully.'
                : 'Pathao API returned an empty stores list. Check that the merchant account has an approved store and the base URL matches the credential environment.',
            'counts' => [
                'stores' => $stores['count'],
                'cities' => $cities['count'],
                'zones' => $zones['count'],
                'areas' => $areas['count'],
            ],
            'first_store_id' => $stores['first_store_id'] ?? null,
            'first_store_name' => $stores['first_store_name'] ?? null,
        ];
    }

    protected function payload(array $data): array
    {
        $payload = [
            'store_id' => (int) $this->config->pathao_store_id,
            'merchant_order_id' => (string) ($data['invoice'] ?? ''),
            'recipient_name' => (string) ($data['recipient_name'] ?? ''),
            'recipient_phone' => (string) ($data['recipient_phone'] ?? ''),
            'recipient_address' => (string) ($data['recipient_address'] ?? ''),
            'delivery_type' => (int) ($this->config->pathao_delivery_type ?: 48),
            'item_type' => (int) ($this->config->pathao_item_type ?: 2),
            'special_instruction' => (string) ($data['note'] ?? ''),
            'item_quantity' => 1,
            'item_weight' => (float) ($this->config->pathao_item_weight ?: 0.5),
            'amount_to_collect' => (int) round((float) ($data['cod_amount'] ?? 0)),
            'item_description' => 'Order ' . (string) ($data['invoice'] ?? ''),
        ];

        return array_filter($payload, static fn ($value) => $value !== null);
    }

    protected function resolveRecipientLocation(array $data, ?string $accessToken = null): array
    {
        $cityName = (string) ($data['recipient_city_name'] ?? '');
        $zoneName = (string) ($data['recipient_zone_name'] ?? '');
        $areaText = trim((string) (($data['recipient_area_name'] ?? '') . ' ' . ($data['recipient_address'] ?? '')));

        $city = $this->findPathaoLocation('city', $cityName);

        if (! $city && $accessToken) {
            $this->syncCities($accessToken);
            $city = $this->findPathaoLocation('city', $cityName);
        }

        if (! $city) {
            return [
                'ok' => false,
                'message' => "Pathao city was not matched from order address ({$cityName}). Sync Pathao locations and fix the order city before sending.",
            ];
        }

        $zone = $this->findPathaoLocation('zone', $zoneName, $city->pathao_id)
            ?: $this->findPathaoLocationFromText('zone', $areaText, $city->pathao_id);

        if (! $zone && $accessToken) {
            $this->syncZonesForCity($city->pathao_id, $accessToken);

            $zone = $this->findPathaoLocation('zone', $zoneName, $city->pathao_id)
                ?: $this->findPathaoLocationFromText('zone', $areaText, $city->pathao_id);
        }

        if (! $zone) {
            return [
                'ok' => false,
                'message' => "Pathao zone was not matched for {$city->name}. Fix the order zone/address before sending.",
            ];
        }

        $area = $this->findPathaoLocation('area', (string) ($data['recipient_area_name'] ?? ''), $zone->pathao_id)
            ?: $this->findPathaoLocationFromText('area', $areaText, $zone->pathao_id);

        if (! $area && $accessToken) {
            $this->syncAreasForZone($zone->pathao_id, $accessToken);

            $area = $this->findPathaoLocation('area', (string) ($data['recipient_area_name'] ?? ''), $zone->pathao_id)
                ?: $this->findPathaoLocationFromText('area', $areaText, $zone->pathao_id);
        }

        return [
            'ok' => true,
            'city_id' => $city->pathao_id,
            'zone_id' => $zone->pathao_id,
            'area_id' => $area?->pathao_id,
        ];
    }

    protected function syncCities(string $accessToken): void
    {
        try {
            $this->getApiCollection(
                '/aladdin/api/v1/countries/1/city-list',
                ['Authorization' => 'Bearer ' . $accessToken],
                'city_id',
                'city_name',
                'city'
            );
        } catch (\Throwable) {
            // The caller will return a readable "not matched" message.
        }
    }

    protected function syncZonesForCity(int $cityId, string $accessToken): void
    {
        try {
            $this->getApiCollection(
                "/aladdin/api/v1/cities/{$cityId}/zone-list",
                ['Authorization' => 'Bearer ' . $accessToken],
                'zone_id',
                'zone_name',
                'zone',
                $cityId
            );
        } catch (\Throwable) {
            // The caller will return a readable "not matched" message.
        }
    }

    protected function syncAreasForZone(int $zoneId, string $accessToken): void
    {
        try {
            $this->getApiCollection(
                "/aladdin/api/v1/zones/{$zoneId}/area-list",
                ['Authorization' => 'Bearer ' . $accessToken],
                'area_id',
                'area_name',
                'area',
                $zoneId
            );
        } catch (\Throwable) {
            // Area is optional for Pathao, so failure should not block zone-safe sending.
        }
    }

    protected function findPathaoLocation(string $type, string $name, ?int $parentId = null): ?PathaoLocation
    {
        $normalized = $this->normalizeLocationText($name);

        if ($normalized === '') {
            return null;
        }

        return PathaoLocation::query()
            ->where('type', $type)
            ->when($parentId, fn ($query) => $query->where('parent_pathao_id', $parentId))
            ->get()
            ->first(fn (PathaoLocation $location) => $this->normalizeLocationText($location->name) === $normalized);
    }

    protected function findPathaoLocationFromText(string $type, string $text, ?int $parentId = null): ?PathaoLocation
    {
        $normalized = $this->normalizeLocationText($text);

        if ($normalized === '') {
            return null;
        }

        return PathaoLocation::query()
            ->where('type', $type)
            ->when($parentId, fn ($query) => $query->where('parent_pathao_id', $parentId))
            ->get()
            ->sortByDesc(fn (PathaoLocation $location) => strlen($this->normalizeLocationText($location->name)))
            ->first(function (PathaoLocation $location) use ($normalized) {
                $locationName = $this->normalizeLocationText($location->name);

                return $locationName !== '' && str_contains($normalized, $locationName);
            });
    }

    protected function normalizeLocationText(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text) ?: '';

        return trim(preg_replace('/\s+/', ' ', $text) ?: '');
    }

    protected function isCredentialReady(): bool
    {
        return filled($this->config->pathao_base_url)
            && filled($this->config->pathao_client_id)
            && filled($this->config->pathao_client_secret)
            && filled($this->config->pathao_username)
            && filled($this->config->pathao_password);
    }

    protected function getApiCollection(string $path, array $headers, string $idKey, string $nameKey, string $type, ?int $parentId = null): array
    {
        $response = Http::withHeaders($headers)
            ->acceptJson()
            ->withoutVerifying()
            ->get($this->baseUrl . $path);

        $decoded = $response->json();

        if (! $response->successful()) {
            throw new \RuntimeException($decoded['message'] ?? "Pathao {$type} request was rejected.");
        }

        $items = $decoded['data']['data'] ?? $decoded['data'] ?? [];
        $count = 0;
        $firstCityId = null;
        $firstZoneId = null;
        $firstStoreId = null;
        $firstStoreName = null;

        foreach ($items as $item) {
            $pathaoId = (int) ($item[$idKey] ?? 0);
            $name = trim((string) ($item[$nameKey] ?? ''));

            if (! $pathaoId || $name === '') {
                continue;
            }

            PathaoLocation::query()->updateOrCreate(
                ['type' => $type, 'pathao_id' => $pathaoId],
                [
                    'parent_pathao_id' => $parentId,
                    'name' => $name,
                    'payload' => $item,
                    'synced_at' => now(),
                ]
            );

            if ($type === 'store') {
                $firstStoreId ??= $pathaoId;
                $firstStoreName ??= $name;
                $firstCityId ??= (int) ($item['city_id'] ?? 0) ?: null;
                $firstZoneId ??= (int) ($item['zone_id'] ?? 0) ?: null;
            }

            $count++;
        }

        return [
            'count' => $count,
            'first_city_id' => $firstCityId,
            'first_zone_id' => $firstZoneId,
            'first_store_id' => $firstStoreId,
            'first_store_name' => $firstStoreName,
        ];
    }

    protected function normalizeCreateOrderResponse(?array $decoded, int $status, array $payload, ?string $rawBody): array
    {
        $decoded = $decoded ?: [];
        $data = $decoded['data'] ?? [];
        $consignmentId = $data['consignment_id'] ?? $data['tracking_number'] ?? null;

        if ($status >= 200 && $status < 300 && $consignmentId) {
            return [
                'status' => 200,
                'ok' => true,
                'message' => $decoded['message'] ?? 'Order sent to Pathao successfully.',
                'delivery_status' => $data['order_status'] ?? 'pending',
                'consignment' => [
                    'invoice' => $data['merchant_order_id'] ?? $payload['merchant_order_id'],
                    'tracking_code' => $data['tracking_number'] ?? $consignmentId,
                    'consignment_id' => $consignmentId,
                    'cod_amount' => $payload['amount_to_collect'],
                ],
                'raw_body' => $rawBody,
                'data' => $decoded,
            ];
        }

        return $this->failed($decoded['message'] ?? 'Pathao rejected the order.', $decoded, $status, $rawBody);
    }

    protected function failed(string $message, ?array $data = null, int $status = 0, ?string $rawBody = null): array
    {
        return [
            'status' => $status,
            'ok' => false,
            'message' => $message,
            'raw_body' => $rawBody,
            'data' => $data,
        ];
    }
}
