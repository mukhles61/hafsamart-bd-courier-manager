<?php

namespace Khairulkabir\Steadfast\Drivers;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Services\PathaoApiService;

class PathaoDriver implements CourierDriverInterface
{
    public function __construct(protected PathaoApiService $apiService)
    {
    }

    public function code(): string
    {
        return 'pathao';
    }

    public function name(): string
    {
        return 'Pathao';
    }

    public function badge(): string
    {
        return 'P';
    }

    public function logo(): ?string
    {
        return route('steadfast.couriers.logo', ['driver' => $this->code()]);
    }

    public function isEnabled(): bool
    {
        return $this->apiService->isConfigured();
    }

    public function supports(string $feature): bool
    {
        return in_array($feature, ['bulk_order'], true);
    }

    public function placeOrder(array $data): array
    {
        return $this->apiService->placeOrder($data);
    }

    public function bulkCreateOrders(array $data): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'Pathao bulk API is handled one order at a time.'];
    }

    public function checkDeliveryStatusByConsignmentId(string|int $id): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'Pathao status sync is not connected yet.'];
    }

    public function checkDeliveryStatusByInvoiceId(string|int $id): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'Pathao status sync is not connected yet.'];
    }

    public function checkDeliveryStatusByTrackingCode(string|int $id): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'Pathao status sync is not connected yet.'];
    }

    public function getCurrentBalance(): array
    {
        return ['status' => 422, 'ok' => false, 'message' => $this->apiService->isConfigured() ? 'Connected — No balance API' : 'Not configured'];
    }

    public function notesEnabled(): bool
    {
        return true;
    }
}
