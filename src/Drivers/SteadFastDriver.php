<?php

namespace Khairulkabir\Steadfast\Drivers;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Services\SteadfastApiServices;

class SteadFastDriver implements CourierDriverInterface
{
    public function __construct(protected SteadfastApiServices $apiService)
    {
    }

    public function code(): string
    {
        return 'steadfast';
    }

    public function name(): string
    {
        return 'SteadFast';
    }

    public function badge(): string
    {
        return 'S';
    }

    public function logo(): ?string
    {
        return route('steadfast.couriers.logo', ['driver' => $this->code()]);
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function supports(string $feature): bool
    {
        return in_array($feature, ['balance', 'bulk_order', 'tracking', 'notes'], true);
    }

    public function placeOrder(array $data): array
    {
        return $this->apiService->placeOrder($data);
    }

    public function bulkCreateOrders(array $data): array
    {
        return $this->apiService->bulkCreateOrders($data);
    }

    public function checkDeliveryStatusByConsignmentId(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatusByConsignmentId($id);
    }

    public function checkDeliveryStatusByInvoiceId(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatusByInvoiceId($id);
    }

    public function checkDeliveryStatusByTrackingCode(string|int $id): array
    {
        return $this->apiService->checkDeliveryStatusByTrackingCode($id);
    }

    public function getCurrentBalance(): array
    {
        return $this->apiService->getCurrentBalance();
    }

    public function notesEnabled(): bool
    {
        return (bool) $this->apiService->notes;
    }
}
