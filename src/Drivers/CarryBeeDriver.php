<?php

namespace Khairulkabir\Steadfast\Drivers;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Services\Couriers\CarryBeeCourierService;

class CarryBeeDriver implements CourierDriverInterface
{
    public function __construct(protected CarryBeeCourierService $apiService)
    {
    }

    public function code(): string
    {
        return 'carrybee';
    }

    public function name(): string
    {
        return 'CarryBee';
    }

    public function badge(): string
    {
        return 'C';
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
        return in_array($feature, ['bulk_order', 'tracking'], true);
    }

    public function placeOrder(array $data): array
    {
        return $this->apiService->placeOrder($data);
    }

    public function bulkCreateOrders(array $data): array
    {
        return ['status' => 422, 'ok' => false, 'message' => 'CarryBee bulk API is handled one order at a time.'];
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

    public function getCurrentBalance(): array
    {
        return [
            'status' => 422,
            'ok' => false,
            'message' => $this->apiService->isConfigured()
                ? 'CarryBee API connected - balance not available.'
                : 'CarryBee is not configured.',
        ];
    }

    public function notesEnabled(): bool
    {
        return true;
    }
}
