<?php

namespace Khairulkabir\Steadfast\Services;

use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Drivers\SteadFastDriver;

class CourierManager
{
    public function __construct(protected SteadFastDriver $steadFastDriver)
    {
    }

    public function driver(?string $driver = null): CourierDriverInterface
    {
        return match ($driver ?: 'steadfast') {
            'steadfast' => $this->steadFastDriver,
            default => throw new \InvalidArgumentException("Courier driver [{$driver}] is not supported."),
        };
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
