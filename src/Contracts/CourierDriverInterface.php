<?php

namespace Khairulkabir\Steadfast\Contracts;

interface CourierDriverInterface
{
    public function placeOrder(array $data): array;

    public function bulkCreateOrders(array $data): array;

    public function checkDeliveryStatusByConsignmentId(string|int $id): array;

    public function checkDeliveryStatusByInvoiceId(string|int $id): array;

    public function checkDeliveryStatusByTrackingCode(string|int $id): array;

    public function getCurrentBalance(): array;

    public function notesEnabled(): bool;
}
