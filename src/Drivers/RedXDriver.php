<?php

namespace Khairulkabir\Steadfast\Drivers;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Services\RedxApiService;

class RedXDriver implements CourierDriverInterface
{
    public function __construct(protected RedxApiService $apiService)
    {
    }

    public function code(): string
    {
        return 'redx';
    }

    public function name(): string
    {
        return 'RedX';
    }

    public function badge(): string
    {
        return 'R';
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
        return in_array($feature, ['bulk_order', 'tracking', 'areas', 'pickup_stores', 'charge'], true);
    }

    public function placeOrder(array $data): array
    {
        return $this->apiService->placeOrder($data);
    }

    public function createParcel(array $order): array
    {
        return $this->placeOrder($order);
    }

    public function bulkCreateOrders(array $data): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'RedX bulk API is handled one order at a time.'];
    }

    public function checkDeliveryStatusByConsignmentId(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatus($id);
    }

    public function checkDeliveryStatusByInvoiceId(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatus($id);
    }

    public function checkDeliveryStatusByTrackingCode(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatus($id);
    }

    public function trackParcel(string|int $trackingId): array
    {
        return $this->apiService->trackParcel($trackingId);
    }

    public function getParcelInfo(string|int $trackingId): array
    {
        return $this->apiService->getParcelInfo($trackingId);
    }

    public function cancelParcel(string|int $trackingId, ?string $reason = null): array
    {
        return $this->apiService->cancelParcel($trackingId, $reason);
    }

    public function getAreas(array $filters = []): array
    {
        return $this->apiService->getAreas($filters);
    }

    public function getPickupStores(): array
    {
        return $this->apiService->getPickupStores();
    }

    public function calculateCharge(array $data): array
    {
        return $this->apiService->calculateCharge($data);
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
