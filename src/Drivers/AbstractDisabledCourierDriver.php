<?php

namespace Khairulkabir\Steadfast\Drivers;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;

abstract class AbstractDisabledCourierDriver implements CourierDriverInterface
{
    public function badge(): string
    {
        return mb_substr($this->name(), 0, 1);
    }

    public function logo(): ?string
    {
        return null;
    }

    public function isEnabled(): bool
    {
        return false;
    }

    public function supports(string $feature): bool
    {
        return false;
    }

    public function placeOrder(array $data): array
    {
        return $this->notConfigured();
    }

    public function bulkCreateOrders(array $data): array
    {
        return $this->notConfigured();
    }

    public function checkDeliveryStatusByConsignmentId(string|int $id): array
    {
        return $this->notConfigured();
    }

    public function checkDeliveryStatusByInvoiceId(string|int $id): array
    {
        return $this->notConfigured();
    }

    public function checkDeliveryStatusByTrackingCode(string|int $id): array
    {
        return $this->notConfigured();
    }

    public function getCurrentBalance(): array
    {
        return $this->notConfigured();
    }

    public function notesEnabled(): bool
    {
        return false;
    }

    protected function notConfigured(): array
    {
        return [
            'status' => 422,
            'success' => false,
            'message' => sprintf('%s driver is not configured yet.', $this->name()),
            'driver' => $this->code(),
        ];
    }
}
