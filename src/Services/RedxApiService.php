<?php

namespace Khairulkabir\Steadfast\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\RedxLocation;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Support\RedxStatusMapper;

class RedxApiService
{
    protected SteadfastsConfig $config;

    protected string $baseUrl;

    public function __construct(protected RedxStatusMapper $statusMapper)
    {
        $this->config = SteadfastsConfig::query()->firstOrNew();
        $environment = $this->environment();
        $defaultBaseUrl = $environment === 'production'
            ? 'https://openapi.redx.com.bd/v1.0.0-beta'
            : 'https://sandbox.redx.com.bd/v1.0.0-beta';

        $this->baseUrl = rtrim(
            (string) ($this->config->redx_base_url ?: env('REDX_BASE_URL') ?: $defaultBaseUrl),
            '/'
        );
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->config->redx_enabled ?? false)
            && filled($this->apiToken());
    }

    public function placeOrder(array $data): array
    {
        if (! $this->isConfigured()) {
            return $this->failed('Please enable RedX and fill the API token.');
        }

        $payload = $this->payload($data);
        $endpoint = $this->parcelEndpoint($payload);
        $requestPayload = $endpoint === '/wordpress/parcel'
            ? $this->wordpressPayload($payload)
            : $payload;

        try {
            $response = $this->client()->post($this->baseUrl . $endpoint, $requestPayload);
        } catch (\Throwable $exception) {
            return $this->failed('RedX parcel create request failed: ' . $exception->getMessage());
        }

        return $this->normalizeCreateResponse($response->json(), $response->status(), $requestPayload, $response->body());
    }

    public function trackParcel(string|int $trackingId): array
    {
        return $this->get("/parcel/track/{$trackingId}");
    }

    public function getParcelInfo(string|int $trackingId): array
    {
        return $this->get("/parcel/info/{$trackingId}");
    }

    public function cancelParcel(string|int $trackingId, ?string $reason = null): array
    {
        try {
            $response = $this->client()->post($this->baseUrl . "/parcel/cancel/{$trackingId}", array_filter([
                'reason' => $reason,
            ]));
        } catch (\Throwable $exception) {
            return $this->failed('RedX parcel cancel request failed: ' . $exception->getMessage());
        }

        return $this->normalizeGenericResponse($response->json(), $response->status(), $response->body());
    }

    public function getAreas(array $filters = []): array
    {
        return $this->get('/areas', $filters);
    }

    public function getPickupStores(): array
    {
        return $this->get('/pickup/stores');
    }

    public function calculateCharge(array $data): array
    {
        return $this->get('/charge/charge_calculator', [
            'delivery_area_id' => $data['delivery_area_id'] ?? null,
            'pickup_area_id' => $data['pickup_area_id'] ?? $this->config->redx_default_pickup_area_id,
            'cash_collection_amount' => $data['cash_collection_amount'] ?? $data['cod_amount'] ?? null,
            'weight' => $data['weight'] ?? $this->defaultWeight(),
        ]);
    }

    public function checkDeliveryStatus(string|int $trackingId): array
    {
        $response = $this->getParcelInfo($trackingId);
        $decoded = $response['data'] ?? [];
        $rawStatus = $this->extractStatus($decoded) ?: $response['delivery_status'] ?? null;
        $normalized = $this->statusMapper->map($rawStatus);

        return [
            'status' => $response['status'] ?? 0,
            'ok' => (bool) ($response['ok'] ?? false),
            'delivery_status' => $normalized,
            'raw_delivery_status' => $rawStatus,
            'message' => $response['message'] ?? null,
            'data' => $decoded,
        ];
    }

    public function syncAreas(): array
    {
        $response = $this->getAreas();

        if (! ($response['ok'] ?? false)) {
            return $response;
        }

        $count = $this->storeCollection($response['data'], 'area');

        return [
            'ok' => true,
            'status' => 200,
            'message' => "RedX areas synced successfully ({$count}).",
            'count' => $count,
        ];
    }

    public function syncPickupStores(): array
    {
        $response = $this->getPickupStores();

        if (! ($response['ok'] ?? false)) {
            return $response;
        }

        $count = $this->storeCollection($response['data'], 'pickup_store');

        return [
            'ok' => true,
            'status' => 200,
            'message' => "RedX pickup stores synced successfully ({$count}).",
            'count' => $count,
        ];
    }

    public function payload(array $data): array
    {
        $invoice = (string) ($data['invoice'] ?? '');
        $codAmount = (float) ($data['cod_amount'] ?? 0);

        return array_filter([
            'customer_name' => (string) ($data['recipient_name'] ?? ''),
            'customer_phone' => (string) ($data['recipient_phone'] ?? ''),
            'delivery_area' => (string) ($data['recipient_area_name'] ?? $data['recipient_zone_name'] ?? ''),
            'delivery_area_id' => $data['delivery_area_id'] ?? $this->resolveDeliveryAreaId($data),
            'customer_address' => (string) ($data['recipient_address'] ?? ''),
            'merchant_invoice_id' => $invoice,
            'cash_collection_amount' => $codAmount,
            'parcel_weight' => $this->defaultWeight(),
            'instruction' => (string) ($data['note'] ?? ''),
            'value' => $codAmount,
            'pickup_store_id' => $this->pickupStoreId(),
            'parcel_details_json' => [
                [
                    'name' => 'Order ' . $invoice,
                    'quantity' => 1,
                    'value' => $codAmount,
                ],
            ],
        ], static fn ($value) => $value !== null && $value !== '');
    }

    protected function parcelEndpoint(array $payload): string
    {
        if (filled($payload['delivery_area_id'] ?? null) && filled($payload['pickup_store_id'] ?? null)) {
            return '/parcel';
        }

        return '/wordpress/parcel';
    }

    protected function wordpressPayload(array $payload): array
    {
        return Arr::only($payload, [
            'customer_name',
            'customer_phone',
            'customer_address',
            'merchant_invoice_id',
            'cash_collection_amount',
            'parcel_weight',
            'instruction',
            'value',
        ]);
    }

    protected function get(string $path, array $query = []): array
    {
        if (! filled($this->apiToken())) {
            return $this->failed('RedX API token is missing.');
        }

        try {
            $response = $this->client()->get($this->baseUrl . $path, array_filter($query, static fn ($value) => $value !== null && $value !== ''));
        } catch (\Throwable $exception) {
            return $this->failed('RedX request failed: ' . $exception->getMessage());
        }

        return $this->normalizeGenericResponse($response->json(), $response->status(), $response->body());
    }

    protected function client()
    {
        return Http::withHeaders([
            'API-ACCESS-TOKEN' => 'Bearer ' . $this->apiToken(),
        ])
            ->acceptJson()
            ->asJson()
            ->withoutVerifying();
    }

    protected function normalizeCreateResponse(?array $decoded, int $status, array $payload, ?string $rawBody): array
    {
        $decoded = $decoded ?: [];
        $data = $decoded['data'] ?? $decoded['parcel'] ?? $decoded;
        $trackingId = $this->extractTrackingId($data);

        if ($status >= 200 && $status < 300 && $trackingId) {
            return [
                'status' => 200,
                'ok' => true,
                'message' => $decoded['message'] ?? 'Order sent to RedX successfully.',
                'delivery_status' => $this->extractStatus($data) ?: CourierStatusEnum::SentToCourier->value,
                'consignment' => [
                    'invoice' => $data['merchant_invoice_id'] ?? $data['invoice_number'] ?? $payload['merchant_invoice_id'],
                    'tracking_code' => $trackingId,
                    'consignment_id' => $trackingId,
                    'cod_amount' => $payload['cash_collection_amount'],
                ],
                'raw_body' => $rawBody,
                'data' => $decoded,
            ];
        }

        return $this->failed($decoded['message'] ?? $decoded['error'] ?? 'RedX rejected the parcel.', $decoded, $status, $rawBody);
    }

    protected function normalizeGenericResponse(?array $decoded, int $status, ?string $rawBody): array
    {
        $decoded = $decoded ?: [];

        return [
            'status' => $status,
            'ok' => $status >= 200 && $status < 300,
            'message' => $decoded['message'] ?? null,
            'delivery_status' => $this->extractStatus($decoded),
            'raw_body' => $rawBody,
            'data' => $decoded,
        ];
    }

    protected function extractTrackingId(array $data): ?string
    {
        foreach ([
            'tracking_id',
            'tracking_number',
            'tracking_code',
            'consignment_id',
            'parcel.tracking_id',
            'parcel.tracking_number',
            'data.tracking_id',
            'data.tracking_number',
        ] as $key) {
            $value = Arr::get($data, $key);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    protected function extractStatus(array $data): ?string
    {
        foreach (['status', 'parcel_status', 'delivery_status', 'data.status', 'parcel.status'] as $key) {
            $value = Arr::get($data, $key);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    protected function storeCollection(array $decoded, string $type): int
    {
        $items = $decoded['data'] ?? $decoded['areas'] ?? $decoded['pickup_stores'] ?? $decoded;

        if (! is_array($items)) {
            return 0;
        }

        $count = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = $item['id'] ?? $item['area_id'] ?? $item['store_id'] ?? $item['pickup_store_id'] ?? null;
            $name = $item['name'] ?? $item['area_name'] ?? $item['store_name'] ?? $item['pickup_store_name'] ?? null;

            if (! filled($id) || ! filled($name)) {
                continue;
            }

            RedxLocation::query()->updateOrCreate(
                ['type' => $type, 'redx_id' => (string) $id],
                [
                    'parent_redx_id' => $item['parent_id'] ?? $item['district_id'] ?? null,
                    'name' => (string) $name,
                    'payload' => $item,
                    'synced_at' => now(),
                ]
            );

            $count++;
        }

        return $count;
    }

    protected function resolveDeliveryAreaId(array $data): ?string
    {
        $parts = array_filter([
            $data['recipient_area_name'] ?? null,
            $data['recipient_zone_name'] ?? null,
            $data['recipient_city_name'] ?? null,
            $data['recipient_address'] ?? null,
        ]);

        if ($parts === []) {
            return null;
        }

        $haystack = $this->normalizeLocationText(implode(' ', $parts));

        if ($haystack === '') {
            return null;
        }

        $areas = RedxLocation::query()
            ->where('type', 'area')
            ->orderByDesc('updated_at')
            ->get(['redx_id', 'name']);

        foreach ($areas as $area) {
            $name = $this->normalizeLocationText((string) $area->name);

            if ($name !== '' && $name === $haystack) {
                return (string) $area->redx_id;
            }
        }

        foreach ($areas as $area) {
            $name = $this->normalizeLocationText((string) $area->name);

            if (strlen($name) < 3) {
                continue;
            }

            if (Str::contains($haystack, $name) || Str::contains($name, $haystack)) {
                return (string) $area->redx_id;
            }
        }

        return null;
    }

    protected function normalizeLocationText(string $value): string
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^a-z0-9\x{0980}-\x{09FF}]+/u', ' ', $value) ?: '';

        return trim(preg_replace('/\s+/', ' ', $value) ?: '');
    }

    protected function pickupStoreId(): ?string
    {
        return $this->config->redx_default_pickup_store_id
            ?: $this->config->redx_store_id
            ?: env('REDX_DEFAULT_PICKUP_STORE_ID')
            ?: null;
    }

    protected function defaultWeight(): float
    {
        return (float) ($this->config->redx_default_parcel_weight ?: 0.5);
    }

    protected function apiToken(): ?string
    {
        return $this->config->redx_api_token ?: env('REDX_API_TOKEN');
    }

    protected function environment(): string
    {
        return strtolower((string) ($this->config->redx_environment ?: env('REDX_ENVIRONMENT') ?: 'sandbox'));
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
