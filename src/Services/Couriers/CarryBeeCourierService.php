<?php

namespace Khairulkabir\Steadfast\Services\Couriers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;

class CarryBeeCourierService
{
    protected SteadfastsConfig $config;

    protected string $baseUrl;

    public function __construct(protected CarryBeeStatusMapper $statusMapper)
    {
        $this->config = SteadfastsConfig::query()->firstOrNew();
        $this->baseUrl = rtrim($this->configuredBaseUrl(), '/');
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->config->carrybee_enabled ?? false)
            && filled($this->clientId())
            && filled($this->clientSecret())
            && filled($this->clientContext())
            && filled($this->baseUrl);
    }

    public function testConnection(bool $debug = false): array
    {
        if (! $this->isConfigured()) {
            return $this->failed(
                'Enable CarryBee and fill base URL, client ID, client secret, and client context first.',
                $debug ? $this->debugRequest('test') : null
            );
        }

        $url = $this->endpointUrl('test');

        if (! $url) {
            return $this->failed(
                'CarryBee endpoint path required from docs.',
                $debug ? $this->debugRequest('test') : null
            );
        }

        try {
            $response = $this->client()->get($url);
        } catch (\Throwable $exception) {
            return $this->failed(
                'CarryBee connection test failed: ' . $exception->getMessage(),
                $debug ? $this->debugRequest('test') : null
            );
        }

        $debugData = $debug ? $this->debugResponse('test', $response->status(), $response->body()) : [];

        if ($response->successful()) {
            return [
                'ok' => true,
                'status' => $response->status(),
                'message' => 'CarryBee API endpoint authenticated successfully. Balance endpoint is not implemented.',
                'data' => array_filter([
                    'response' => $this->safeJson($response->json()),
                    'debug' => $debugData ?: null,
                ]),
            ];
        }

        return $this->failed(
            'CarryBee API endpoint returned an error.',
            array_filter([
                'response' => $this->safeJson($response->json()),
                'debug' => $debugData ?: null,
            ]),
            $response->status(),
            $debug ? $response->body() : null
        );
    }

    public function placeOrder(array $data): array
    {
        if (! $this->isConfigured()) {
            return $this->failed('Please enable CarryBee and fill credentials before sending orders.');
        }

        $prepared = $this->prepareCreatePayload($data);
        $payload = $prepared['payload'];
        $warnings = $prepared['validation_warnings'];

        if ($warnings) {
            return $this->failed('CarryBee order payload is not ready to send.', [
                'debug' => $this->debugRequest('create', $payload),
                'address_resolution' => $prepared['address_resolution'],
                'validation_warnings' => $warnings,
            ]);
        }

        $url = $this->endpointUrl('create');

        if (! $url) {
            return $this->failed('CarryBee endpoint path required from docs.', $this->debugRequest('create', $payload));
        }

        $storeValidation = $this->validateSelectedStore();

        if (! ($storeValidation['ok'] ?? false)) {
            return $this->failed($storeValidation['message'] ?? 'Selected CarryBee Store ID is invalid or not approved.', array_filter([
                'store_validation' => config('app.debug') ? $storeValidation : [
                    'saved_store_id' => $storeValidation['saved_store_id'] ?? null,
                    'matched_store' => $storeValidation['matched_store'] ?? null,
                    'message' => $storeValidation['message'] ?? null,
                ],
                'debug' => config('app.debug') ? $this->debugRequest('create', $payload) : null,
            ]));
        }

        try {
            $response = $this->client()->post($url, $payload);
        } catch (\Throwable $exception) {
            return $this->failed('CarryBee create order request failed: ' . $exception->getMessage(), [
                'debug' => $this->debugRequest('create', $payload),
            ]);
        }

        return $this->normalizeCreateResponse($response->json(), $response->status(), $payload, $response->body(), $response->headers());
    }

    public function createOrderEndpoint(): ?string
    {
        return $this->endpointUrl('create');
    }

    public function debugRequest(string $type, ?array $payload = null, array $replacements = []): array
    {
        $debug = [
            'environment' => $this->environment(),
            'base_url' => $this->baseUrl ?: null,
            'endpoint_path' => $this->endpointPath($type),
            'final_url' => $this->endpointUrl($type, $replacements),
            'method' => in_array($type, ['create', 'address_details'], true) ? 'POST' : 'GET',
            'headers' => $this->maskedHeaders(),
        ];

        if ($payload) {
            $debug['payload_preview'] = $this->maskSensitive($payload);
            $debug['validation_warnings'] = $this->validationWarnings($payload);
            $debug['phone_format_candidates'] = $this->phoneFormatCandidates((string) ($payload['recipient_phone'] ?? ''));

            if ($type === 'create' && filled($payload['store_id'] ?? null) && $this->isConfigured()) {
                $debug['store_validation'] = $this->validateSelectedStore();
            }
        }

        return $debug;
    }

    public function validateSelectedStore(): array
    {
        $storeId = (string) ($this->config->carrybee_store_id ?: env('CARRYBEE_STORE_ID', ''));

        if ($storeId === '') {
            return [
                'ok' => false,
                'message' => 'Default CarryBee Store ID is missing. Click Set Default Store and choose or manually add your approved CarryBee store ID.',
                'saved_store_id' => '',
            ];
        }

        $result = $this->stores(true);

        if (! ($result['ok'] ?? false)) {
            return [
                'ok' => true,
                'message' => 'CarryBee stores lookup failed, so saved Store ID will be used without remote store-list validation.',
                'saved_store_id' => $storeId,
                'stores_response' => $result,
            ];
        }

        $stores = $this->normalizeStores($result['data']['response'] ?? []);
        $matched = null;

        foreach ($stores as $store) {
            if ((string) ($store['id'] ?? '') === $storeId) {
                $matched = $store;
                break;
            }
        }

        if (! $matched) {
            return [
                'ok' => false,
                'message' => sprintf('Store ID %s was not found in this CarryBee %s account.', $storeId, ucfirst($this->environment())),
                'saved_store_id' => $storeId,
                'matched_store' => null,
                'summary' => $this->storesSummary($stores),
                'stores' => $this->debugStores($stores),
                'debug' => $result['data']['debug'] ?? null,
            ];
        }

        return [
            'ok' => (bool) (! $matched || ($matched['valid_for_create'] ?? false)),
            'message' => $matched
                ? (($matched['valid_for_create'] ?? false)
                    ? 'Saved CarryBee Store ID is valid for this CarryBee account.'
                    : $this->storeNotSelectableMessage($matched))
                    : 'Saved CarryBee Store ID was not found in CarryBee stores response.',
            'saved_store_id' => $storeId,
            'matched_store' => $matched,
            'summary' => $this->storesSummary($stores),
            'stores' => $this->debugStores($stores),
            'debug' => $result['data']['debug'] ?? null,
        ];
    }

    public function stores(bool $debug = false): array
    {
        if (! $this->isConfigured()) {
            return $this->failed('Enable CarryBee and fill credentials first.', $debug ? $this->debugRequest('stores') : null);
        }

        $url = $this->endpointUrl('stores');

        if (! $url) {
            return $this->failed('CarryBee stores endpoint path required from docs.', $debug ? $this->debugRequest('stores') : null);
        }

        try {
            $response = $this->client()->get($url);
        } catch (\Throwable $exception) {
            return $this->failed('CarryBee stores request failed: ' . $exception->getMessage(), $debug ? $this->debugRequest('stores') : null);
        }

        $data = array_filter([
            'response' => $this->safeJson($response->json()),
            'debug' => $debug ? $this->debugResponse('stores', $response->status(), $response->body()) : null,
        ]);

        return $response->successful()
            ? ['ok' => true, 'status' => $response->status(), 'message' => 'CarryBee stores endpoint responded.', 'data' => $data]
            : $this->failed('CarryBee stores endpoint returned an error.', $data, $response->status(), $debug ? $response->body() : null);
    }

    public function checkDeliveryStatus(string|int $trackingId): array
    {
        if (! $this->isConfigured()) {
            return $this->failed('CarryBee credentials are not configured.');
        }

        try {
            $url = $this->endpointUrl('status', ['tracking' => (string) $trackingId]);

            if (! $url) {
                return $this->failed('CarryBee endpoint path required from docs.', $this->debugRequest('status', null, ['tracking' => (string) $trackingId]));
            }

            $response = $this->client()->get($url);
        } catch (\Throwable $exception) {
            return $this->failed('CarryBee status request failed: ' . $exception->getMessage());
        }

        $decoded = $response->json() ?: [];
        $rawStatus = $this->extractStatus($decoded);

        return [
            'status' => $response->status(),
            'ok' => $response->successful(),
            'delivery_status' => $this->statusMapper->map($rawStatus),
            'raw_delivery_status' => $rawStatus,
            'message' => $decoded['message'] ?? null,
            'data' => $decoded,
        ];
    }

    public function payload(array $data): array
    {
        $invoice = (string) ($data['invoice'] ?? '');
        $codAmount = (float) ($data['cod_amount'] ?? 0);

        $merchantOrderId = mb_substr('order-' . preg_replace('/[^A-Za-z0-9_-]/', '', $invoice), 0, 49);

        return array_filter([
            'store_id' => (string) ($this->config->carrybee_store_id ?: env('CARRYBEE_STORE_ID', '')),
            'merchant_order_id' => $merchantOrderId,
            'delivery_type' => 1,
            'product_type' => 1,
            'recipient_phone' => (string) ($data['recipient_phone'] ?? ''),
            'recipient_secendary_phone' => $data['recipient_secondary_phone'] ?? null,
            'reference' => $invoice,
            'recipient_name' => (string) ($data['recipient_name'] ?? ''),
            'recipient_address' => (string) ($data['recipient_address'] ?? ''),
            'city_id' => $data['city_id'] ?? null,
            'zone_id' => $data['zone_id'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'special_instruction' => (string) ($data['note'] ?? ''),
            'product_description' => (string) ($data['product_description'] ?? $data['item_description'] ?? ('Order ' . $invoice)),
            'item_weight' => (int) ($data['item_weight'] ?? $data['weight'] ?? env('CARRYBEE_DEFAULT_ITEM_WEIGHT_GRAMS', 500)),
            'item_quantity' => (int) ($data['item_quantity'] ?? $data['quantity'] ?? 1),
            'collectable_amount' => (int) round($codAmount),
            'is_closed_box' => false,
            'is_exchange' => false,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    public function prepareCreatePayload(array $data): array
    {
        $payload = $this->payload($data);
        $warnings = $this->validationWarnings($payload);
        $addressResolution = [
            'attempted' => false,
            'endpoint' => $this->endpointUrl('address_details'),
            'resolved' => [],
        ];

        if (in_array('CarryBee city_id and zone_id are required. Please map address/city/zone before sending.', $warnings, true)) {
            $addressResolution['attempted'] = true;
            $resolved = $this->resolveAddressIds((string) ($payload['recipient_address'] ?? ''));
            $addressResolution['resolved'] = array_filter($resolved, static fn ($value) => $value !== null && $value !== '');

            if ($addressResolution['resolved']) {
                $payload = array_merge($payload, $addressResolution['resolved']);
                $warnings = $this->validationWarnings($payload);
            }
        }

        return [
            'payload' => $payload,
            'validation_warnings' => $warnings,
            'address_resolution' => $addressResolution,
        ];
    }

    protected function normalizeCreateResponse(?array $decoded, int $status, array $payload, ?string $rawBody, array $headers = []): array
    {
        $decoded = $decoded ?: [];
        $data = $decoded['data'] ?? $decoded['order'] ?? $decoded['parcel'] ?? $decoded;
        $trackingId = $this->extractTrackingId($data);

        if ($status >= 200 && $status < 300 && $trackingId) {
            return [
                'status' => 200,
                'ok' => true,
                'message' => $decoded['message'] ?? 'Order sent to CarryBee successfully.',
                'delivery_status' => $this->extractStatus($data) ?: CourierStatusEnum::SentToCourier->value,
                'consignment' => [
                    'invoice' => $data['merchant_order_id'] ?? $payload['merchant_order_id'],
                    'tracking_code' => $trackingId,
                    'consignment_id' => $trackingId,
                    'cod_amount' => $payload['collectable_amount'] ?? null,
                ],
                'raw_body' => $rawBody,
                'data' => $this->safeJson($decoded),
            ];
        }

        $message = $decoded['message'] ?? $decoded['error'] ?? 'CarryBee rejected the parcel.';

        if ($status === 400) {
            $message = 'CarryBee rejected the request with generic 400. Check store approval, phone format, and address city/zone.';
        }

        $debug = array_merge($this->debugRequest('create', $payload), [
            'payload_sent' => $this->maskSensitive($payload),
            'response_status' => $status,
            'response_body' => $rawBody,
            'response_json' => $this->safeJson($decoded),
            'response_headers' => $this->safeHeaders($headers),
        ]);

        Log::warning('[bd-courier-manager] CarryBee create order rejected', $debug);

        return $this->failed($message, [
            'debug' => $debug,
        ], $status, $rawBody);
    }

    protected function extractTrackingId(array $data): ?string
    {
        foreach (['data.order.consignment_id', 'order.consignment_id', 'tracking_id', 'tracking_code', 'tracking_number', 'consignment_id', 'order_id', 'id', 'parcel_id'] as $key) {
            $value = Arr::get($data, $key);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    protected function extractStatus(array $data): ?string
    {
        foreach (['transfer_status', 'data.order.transfer_status', 'order.transfer_status', 'status', 'event', 'event_name', 'delivery_status', 'order_status', 'current_status'] as $key) {
            $value = Arr::get($data, $key);

            if (filled($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    protected function client(): PendingRequest
    {
        return Http::withHeaders($this->headers())
            ->acceptJson()
            ->asJson()
            ->withoutVerifying();
    }

    protected function headers(): array
    {
        return [
            'Client-ID' => $this->clientId(),
            'Client-Secret' => $this->clientSecret(),
            'Client-Context' => $this->clientContext(),
        ];
    }

    protected function maskedHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Client-ID' => $this->maskValue($this->clientId()),
            'Client-Secret' => $this->maskValue($this->clientSecret()),
            'Client-Context' => $this->maskValue($this->clientContext()),
        ];
    }

    protected function endpointPath(string $type): ?string
    {
        $path = match ($type) {
            'test' => $this->config->carrybee_test_endpoint_path ?: env('CARRYBEE_TEST_ENDPOINT_PATH', '/api/v2/cities'),
            'create' => $this->config->carrybee_create_order_endpoint_path ?: env('CARRYBEE_CREATE_ORDER_ENDPOINT_PATH', '/api/v2/orders'),
            'status' => $this->config->carrybee_status_endpoint_path ?: env('CARRYBEE_STATUS_ENDPOINT_PATH', '/api/v2/orders/{tracking}/details'),
            'stores' => $this->config->carrybee_stores_endpoint_path ?: env('CARRYBEE_STORES_ENDPOINT_PATH', '/api/v2/stores'),
            'address_details' => $this->config->carrybee_address_details_endpoint_path ?: env('CARRYBEE_ADDRESS_DETAILS_ENDPOINT_PATH', '/api/v2/address-details'),
            default => null,
        };

        $path = trim((string) $path);

        return $path !== '' ? $path : null;
    }

    protected function endpointUrl(string $type, array $replacements = []): ?string
    {
        $path = $this->endpointPath($type);

        if (! $path || $this->baseUrl === '') {
            return null;
        }

        foreach ($replacements as $key => $value) {
            $path = str_replace('{' . $key . '}', rawurlencode((string) $value), $path);
        }

        if ($type === 'status' && ! str_contains($path, '{tracking}') && isset($replacements['tracking']) && ! str_contains($path, rawurlencode((string) $replacements['tracking']))) {
            $path = rtrim($path, '/') . '/' . rawurlencode((string) $replacements['tracking']);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    protected function debugResponse(string $type, int $status, string $body): array
    {
        return array_merge($this->debugRequest($type), [
            'response_status' => $status,
            'response_body' => mb_substr($body, 0, 2000),
        ]);
    }

    protected function configuredBaseUrl(): string
    {
        $environment = $this->environment();

        return (string) (
            $environment === 'production'
                ? ($this->config->carrybee_production_base_url ?: env('CARRYBEE_PRODUCTION_BASE_URL'))
                : ($this->config->carrybee_sandbox_base_url ?: env('CARRYBEE_SANDBOX_BASE_URL', 'https://sandbox.carrybee.com'))
        );
    }

    protected function resolveAddressIds(string $address): array
    {
        $address = trim($address);

        if (mb_strlen($address) < 10) {
            return [];
        }

        $url = $this->endpointUrl('address_details');

        if (! $url) {
            return [];
        }

        try {
            $response = $this->client()->post($url, ['query' => $address]);
        } catch (\Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $decoded = $this->safeJson($response->json());
        $data = $decoded['data'] ?? $decoded['address'] ?? $decoded;

        return [
            'city_id' => Arr::get($data, 'city_id') ?? Arr::get($data, 'city.id'),
            'zone_id' => Arr::get($data, 'zone_id') ?? Arr::get($data, 'zone.id'),
            'area_id' => Arr::get($data, 'area_id') ?? Arr::get($data, 'area.id'),
        ];
    }

    protected function validationWarnings(array $payload): array
    {
        $warnings = [];
        $addressLength = mb_strlen((string) ($payload['recipient_address'] ?? ''));
        $nameLength = mb_strlen((string) ($payload['recipient_name'] ?? ''));
        $phone = (string) ($payload['recipient_phone'] ?? '');

        if (blank($payload['store_id'] ?? null)) {
            $warnings[] = 'Default CarryBee Store ID is missing. Click Set Default Store and choose or manually add your approved CarryBee store ID.';
        }

        if (blank($payload['city_id'] ?? null) || blank($payload['zone_id'] ?? null)) {
            $warnings[] = 'CarryBee city_id and zone_id are required. Please map address/city/zone before sending.';
        }

        if (! preg_match('/^01[3-9]\d{8}$/', $phone)) {
            $warnings[] = 'Invalid phone for CarryBee payload.';
        }

        if ($addressLength < 10 || $addressLength > 200) {
            $warnings[] = 'CarryBee recipient_address must be 10-200 characters.';
        }

        if ($nameLength < 2 || $nameLength > 99) {
            $warnings[] = 'CarryBee recipient_name must be 2-99 characters.';
        }

        if (mb_strlen((string) ($payload['merchant_order_id'] ?? '')) > 49) {
            $warnings[] = 'CarryBee merchant_order_id must be under 50 characters.';
        }

        if ((int) ($payload['item_weight'] ?? 0) <= 0) {
            $warnings[] = 'CarryBee item_weight must be grams and greater than zero.';
        }

        if (! is_string($payload['store_id'] ?? null)) {
            $warnings[] = 'CarryBee store_id must be sent as a string.';
        }

        if ((int) ($payload['delivery_type'] ?? 0) !== 1) {
            $warnings[] = 'CarryBee delivery_type must be 1.';
        }

        if ((int) ($payload['product_type'] ?? 0) !== 1) {
            $warnings[] = 'CarryBee product_type must be 1.';
        }

        if (filled($payload['city_id'] ?? null) && ! filter_var($payload['city_id'], FILTER_VALIDATE_INT)) {
            $warnings[] = 'CarryBee city_id must be an integer.';
        }

        if (filled($payload['zone_id'] ?? null) && ! filter_var($payload['zone_id'], FILTER_VALIDATE_INT)) {
            $warnings[] = 'CarryBee zone_id must be an integer.';
        }

        $itemWeight = (int) ($payload['item_weight'] ?? 0);
        if ($itemWeight < 1 || $itemWeight > 25000) {
            $warnings[] = 'CarryBee item_weight must be integer grams between 1 and 25000.';
        }

        $itemQuantity = (int) ($payload['item_quantity'] ?? 0);
        if ($itemQuantity < 1 || $itemQuantity > 200) {
            $warnings[] = 'CarryBee item_quantity must be an integer between 1 and 200.';
        }

        $collectableAmount = (int) ($payload['collectable_amount'] ?? -1);
        if ($collectableAmount < 0 || $collectableAmount > 100000) {
            $warnings[] = 'CarryBee collectable_amount must be an integer between 0 and 100000.';
        }

        if (! is_bool($payload['is_closed_box'] ?? null)) {
            $warnings[] = 'CarryBee is_closed_box must be boolean.';
        }

        if (! is_bool($payload['is_exchange'] ?? null)) {
            $warnings[] = 'CarryBee is_exchange must be boolean.';
        }

        return $warnings;
    }

    public function normalizeStores(array $response): array
    {
        $items = Arr::get($response, 'data.stores')
            ?? Arr::get($response, 'data')
            ?? Arr::get($response, 'stores')
            ?? $response;

        if (! is_array($items)) {
            return [];
        }

        if (Arr::isAssoc($items) && isset($items['id'])) {
            $items = [$items];
        }

        return array_values(array_filter(array_map(function ($store): ?array {
            if (! is_array($store)) {
                return null;
            }

            $id = Arr::get($store, 'id') ?? Arr::get($store, 'store_id');

            if (blank($id)) {
                return null;
            }

            $status = strtolower((string) (Arr::get($store, 'status') ?? Arr::get($store, 'approval_status') ?? ''));
            $isApproved = Arr::get($store, 'is_approved') ?? Arr::get($store, 'approved');
            $isActive = Arr::get($store, 'is_active') ?? Arr::get($store, 'active');
            $isDefaultPickup = Arr::get($store, 'is_default_pickup_store') ?? Arr::get($store, 'is_default') ?? Arr::get($store, 'default');
            $isSelectable = Arr::get($store, 'is_selectable') ?? Arr::get($store, 'selectable') ?? Arr::get($store, 'valid_for_create');

            $statusIsUsable = in_array($status, ['active', 'approved'], true);
            $approved = $statusIsUsable || $this->truthyApiFlag($isApproved);
            $active = $statusIsUsable || ($isActive === null ? true : $this->truthyApiFlag($isActive));
            $selectable = $isSelectable === null ? ($statusIsUsable || $approved) : $this->truthyApiFlag($isSelectable);

            return [
                'id' => (string) $id,
                'name' => (string) (Arr::get($store, 'name') ?? Arr::get($store, 'store_name') ?? ('Store #' . $id)),
                'address' => (string) (Arr::get($store, 'address') ?? Arr::get($store, 'pickup_address') ?? ''),
                'status' => $status ?: null,
                'is_active' => $isActive,
                'is_approved' => $isApproved,
                'is_default_pickup_store' => $isDefaultPickup,
                'is_selectable' => $isSelectable,
                'approved' => $approved,
                'active' => $active,
                'selectable' => $selectable,
                'valid_for_create' => $statusIsUsable || ($approved && $active && $selectable),
                'default' => (bool) $isDefaultPickup,
            ];
        }, $items)));
    }

    public function debugStores(array $stores): array
    {
        return array_values(array_map(static fn (array $store): array => [
            'id' => (string) ($store['id'] ?? ''),
            'name' => (string) ($store['name'] ?? ''),
            'address' => (string) ($store['address'] ?? ''),
            'status' => $store['status'] ?? null,
            'active' => (bool) ($store['active'] ?? false),
            'approved' => (bool) ($store['approved'] ?? false),
            'selectable' => (bool) ($store['selectable'] ?? false),
            'valid_for_create' => (bool) ($store['valid_for_create'] ?? false),
        ], $stores));
    }

    public function storesSummary(array $stores): array
    {
        return [
            'total' => count($stores),
            'active' => count(array_filter($stores, fn (array $store) => (bool) ($store['active'] ?? false))),
            'approved' => count(array_filter($stores, fn (array $store) => (bool) ($store['approved'] ?? false))),
            'selectable' => count(array_filter($stores, fn (array $store) => (bool) ($store['selectable'] ?? false))),
            'active_and_approved' => count(array_filter($stores, fn (array $store) => (bool) ($store['valid_for_create'] ?? false))),
            'default_pickup' => count(array_filter($stores, fn (array $store) => (bool) ($store['default'] ?? false))),
            'store_ids' => array_values(array_map(fn (array $store) => (string) ($store['id'] ?? ''), $stores)),
        ];
    }

    public function storeNotSelectableMessage(array $store): string
    {
        $storeId = $store['id'] ?? $this->config->carrybee_store_id ?? 'unknown';
        $status = (string) ($store['status'] ?? 'unknown');

        return sprintf(
            $status === 'pending'
                ? 'CarryBee Store ID %2$s found, but it is still pending approval. Please contact CarryBee support to approve this store for API parcel creation.'
                : 'CarryBee Store ID %2$s found, but status is "%1$s". Please contact CarryBee support to approve this store for API parcel creation.',
            $status !== '' ? $status : 'unknown',
            (string) ($storeId ?: 'unknown')
        );
    }

    protected function truthyApiFlag(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'active', 'approved'], true);
        }

        return false;
    }

    protected function phoneFormatCandidates(string $phone): array
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: '';

        if (str_starts_with($digits, '880')) {
            $local = '0' . substr($digits, 3);
            $international = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $local = $digits;
            $international = '88' . $digits;
        } else {
            $local = '0' . ltrim($digits, '0');
            $international = '880' . ltrim($digits, '0');
        }

        return [
            'as_sent' => $phone,
            'local_11_digit' => $local,
            'bd_country_code' => $international,
            'accepted_by_current_validation' => (bool) preg_match('/^01[3-9]\d{8}$/', $phone),
        ];
    }

    protected function safeHeaders(array $headers): array
    {
        $safe = [];

        foreach ($headers as $key => $values) {
            $safe[$key] = is_array($values) ? implode(', ', $values) : (string) $values;
        }

        return $safe;
    }

    protected function environment(): string
    {
        return (string) ($this->config->carrybee_environment ?: env('CARRYBEE_ENV', 'sandbox'));
    }

    protected function clientId(): ?string
    {
        return $this->config->carrybee_client_id ?: env('CARRYBEE_CLIENT_ID');
    }

    protected function clientSecret(): ?string
    {
        return $this->config->carrybee_client_secret ?: env('CARRYBEE_CLIENT_SECRET');
    }

    protected function clientContext(): ?string
    {
        return $this->config->carrybee_client_context ?: env('CARRYBEE_CLIENT_CONTEXT');
    }

    protected function failed(string $message, ?array $data = null, int $status = 422, ?string $rawBody = null): array
    {
        return array_filter([
            'status' => $status,
            'ok' => false,
            'success' => false,
            'message' => $message,
            'data' => $data,
            'raw_body' => $rawBody,
        ], static fn ($value) => $value !== null);
    }

    protected function safeJson(mixed $data): array
    {
        return is_array($data) ? $data : [];
    }

    protected function maskSensitive(array $data): array
    {
        array_walk_recursive($data, function (&$value, $key): void {
            if (preg_match('/secret|token|password|context|client_id|authorization/i', (string) $key)) {
                $value = '[redacted]';
            }
        });

        return $data;
    }

    protected function maskValue(?string $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '[missing]';
        }

        return strlen($value) <= 8
            ? '[configured]'
            : substr($value, 0, 4) . str_repeat('*', max(strlen($value) - 8, 4)) . substr($value, -4);
    }
}
