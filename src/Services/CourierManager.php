<?php

namespace Khairulkabir\Steadfast\Services;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;

class CourierManager
{
    public function __construct(protected CourierDriverRegistry $registry)
    {
    }

    public function driver(?string $driver = null): CourierDriverInterface
    {
        return $this->registry->get($driver);
    }

    public function drivers(): array
    {
        return $this->registry->metadata();
    }

    public function enabledDrivers(): array
    {
        return $this->registry->enabled()
            ->map(fn (CourierDriverInterface $driver) => [
                'code' => $driver->code(),
                'name' => $driver->name(),
                'badge' => $driver->badge(),
                'logo' => $driver->logo(),
            ])
            ->values()
            ->all();
    }

    public function placeOrder(array $data, ?string $driver = null): array
    {
        return $this->driver($driver)->placeOrder($data);
    }

    public function bulkCreateOrders(array $data, ?string $driver = null): array
    {
        return $this->driver($driver)->bulkCreateOrders($data);
    }

    public function checkDeliveryStatusByConsignmentId(string|int $id, ?string $driver = null): array
    {
        return $this->driver($driver)->checkDeliveryStatusByConsignmentId($id);
    }

    public function checkDeliveryStatusByInvoiceId(string|int $id, ?string $driver = null): array
    {
        return $this->driver($driver)->checkDeliveryStatusByInvoiceId($id);
    }

    public function checkDeliveryStatusByTrackingCode(string|int $id, ?string $driver = null): array
    {
        return $this->driver($driver)->checkDeliveryStatusByTrackingCode($id);
    }

    public function getCurrentBalance(?string $driver = null): array
    {
        return $this->driver($driver)->getCurrentBalance();
    }

    public function notesEnabled(?string $driver = null): bool
    {
        return $this->driver($driver)->notesEnabled();
    }
}
