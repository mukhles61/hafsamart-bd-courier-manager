<?php

namespace Khairulkabir\Steadfast\Services\Sms;

use Botble\Ecommerce\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Khairulkabir\Steadfast\Models\CourierSmsContact;
use Khairulkabir\Steadfast\Support\OrderContact;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class SmsCampaignRecipientResolver
{
    public function resolve(string $targetType, array $filters = [], bool $respectOptOut = true): Collection
    {
        $recipients = collect();

        if (in_array($targetType, ['offline', 'all', 'mixed'], true)) {
            $recipients = $recipients->merge($this->offlineRecipients($filters, $respectOptOut));
        }

        if ($targetType !== 'offline') {
            $recipients = $recipients->merge($this->ecommerceRecipients($targetType, $filters));
        }

        if (! empty($filters['exclude_contacted_days'])) {
            $days = (int) $filters['exclude_contacted_days'];
            $recipients = $recipients->reject(function (array $recipient) use ($days): bool {
                if (empty($recipient['last_campaign_sent_at'])) {
                    return false;
                }

                return now()->diffInDays($recipient['last_campaign_sent_at']) < $days;
            });
        }

        $excludedPhones = $this->excludedPhones($filters);

        return $recipients
            ->filter(fn (array $recipient) => $this->isValidPhone($recipient['phone'] ?? null))
            ->reject(fn (array $recipient) => in_array($recipient['phone'], $excludedPhones, true))
            ->unique('phone')
            ->values();
    }

    public function ecommerceRecipients(string $targetType, array $filters = []): Collection
    {
        $query = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->where('is_finished', 1);

        $this->applyOrderFilters($query, $targetType, $filters);

        return $query
            ->latest('created_at')
            ->limit((int) ($filters['max_recipients'] ?? 5000))
            ->get()
            ->map(function (Order $order): ?array {
                $phone = OrderContact::phone($order);

                if (! $phone) {
                    return null;
                }

                return [
                    'source' => 'ecommerce',
                    'order_id' => $order->getKey(),
                    'contact_id' => null,
                    'name' => OrderContact::name($order),
                    'phone' => $phone,
                    'district' => data_get($order, 'shippingAddress.city') ?: data_get($order, 'shippingAddress.state'),
                    'last_order_id' => $order->code ?: '#' . $order->getKey(),
                    'last_order_amount' => (string) ($order->amount ?? 0),
                    'last_order_date' => $order->created_at,
                    'total_orders' => 1,
                    'total_spent' => (float) ($order->amount ?? 0),
                ];
            })
            ->filter()
            ->values();
    }

    public function offlineRecipients(array $filters = [], bool $respectOptOut = true): Collection
    {
        return CourierSmsContact::query()
            ->when($respectOptOut, fn ($query) => $query->whereNull('opted_out_at'))
            ->when(! empty($filters['district']), fn ($query) => $query->where('district', 'like', '%' . $filters['district'] . '%'))
            ->when(! empty($filters['tag']), fn ($query) => $query->where('tags', 'like', '%' . $filters['tag'] . '%'))
            ->latest('created_at')
            ->limit((int) ($filters['max_recipients'] ?? 5000))
            ->get()
            ->map(fn (CourierSmsContact $contact) => [
                'source' => $contact->source ?: 'offline',
                'order_id' => null,
                'contact_id' => $contact->getKey(),
                'name' => $contact->name,
                'phone' => $contact->phone,
                'district' => $contact->district,
                'last_order_id' => '',
                'last_order_amount' => '',
                'last_order_date' => null,
                'last_campaign_sent_at' => $contact->last_campaign_sent_at,
                'total_orders' => 0,
                'total_spent' => 0,
            ]);
    }

    public function importRows(string $raw, ?string $defaultDistrict = null): array
    {
        $rows = preg_split('/\r\n|\r|\n/', trim($raw));
        $stats = ['total' => 0, 'valid' => 0, 'duplicate' => 0, 'invalid' => 0, 'imported' => 0, 'skipped' => 0];
        $preview = [];
        $seen = [];

        foreach ($rows as $row) {
            $row = trim($row);

            if ($row === '') {
                continue;
            }

            $stats['total']++;
            $columns = str_getcsv($row);
            $name = null;
            $phone = $columns[0] ?? null;
            $district = $defaultDistrict;
            $tags = null;
            $notes = null;

            if (count($columns) > 1) {
                $name = trim((string) $columns[0]) ?: null;
                $phone = $columns[1] ?? null;
                $district = trim((string) ($columns[2] ?? $defaultDistrict)) ?: $defaultDistrict;
                $tags = trim((string) ($columns[3] ?? '')) ?: null;
                $notes = trim((string) ($columns[4] ?? '')) ?: null;
            }

            $normalized = PhoneNumber::normalize((string) $phone);
            $valid = $this->isValidPhone($normalized);

            if (! $valid) {
                $stats['invalid']++;
            } elseif (isset($seen[$normalized]) || CourierSmsContact::query()->where('phone', $normalized)->exists()) {
                $stats['duplicate']++;
            } else {
                $seen[$normalized] = true;
                $stats['valid']++;
            }

            $preview[] = compact('name', 'phone', 'normalized', 'district', 'tags', 'notes', 'valid');
        }

        return ['stats' => $stats, 'preview' => $preview];
    }

    public function isValidPhone(?string $phone): bool
    {
        return is_string($phone) && preg_match('/^01[3-9]\d{8}$/', $phone);
    }

    protected function excludedPhones(array $filters): array
    {
        $phones = $filters['excluded_phones'] ?? [];

        if (is_string($phones)) {
            $phones = preg_split('/[\s,]+/', $phones) ?: [];
        }

        if (! is_array($phones)) {
            return [];
        }

        return collect($phones)
            ->map(fn ($phone) => PhoneNumber::normalize((string) $phone))
            ->filter(fn (?string $phone) => $this->isValidPhone($phone))
            ->unique()
            ->values()
            ->all();
    }

    protected function applyOrderFilters($query, string $targetType, array $filters): void
    {
        if (str_starts_with($targetType, 'last_')) {
            $days = (int) Str::between($targetType, 'last_', '_days');
            $query->where('created_at', '>=', now()->subDays(max(1, $days)));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['district'])) {
            $district = $filters['district'];
            $query->whereHas('shippingAddress', function ($subQuery) use ($district): void {
                $subQuery
                    ->where('city', 'like', '%' . $district . '%')
                    ->orWhere('state', 'like', '%' . $district . '%')
                    ->orWhere('address', 'like', '%' . $district . '%');
            });
        }

        if (! empty($filters['min_amount'])) {
            $query->where('amount', '>=', (float) $filters['min_amount']);
        }

        if (! empty($filters['max_amount'])) {
            $query->where('amount', '<=', (float) $filters['max_amount']);
        }

        if (! empty($filters['courier'])) {
            $query->whereExists(function ($subQuery) use ($filters): void {
                $subQuery
                    ->select(DB::raw(1))
                    ->from('steadfasts')
                    ->whereColumn('steadfasts.order_id', 'ec_orders.id')
                    ->where('steadfasts.courier_driver', $filters['courier']);
            });
        }

        match ($targetType) {
            'delivered', 'returned', 'failed', 'out_for_delivery', 'sent_to_courier', 'in_transit' => $query->whereExists(function ($subQuery) use ($targetType): void {
                $subQuery
                    ->select(DB::raw(1))
                    ->from('steadfasts')
                    ->whereColumn('steadfasts.order_id', 'ec_orders.id')
                    ->where('steadfasts.courier_status', $targetType);
            }),
            'pending_orders' => $query->where('status', 'pending'),
            'processing_orders' => $query->whereIn('status', ['processing', 'confirmed']),
            'cancelled_orders' => $query->where('status', 'canceled'),
            default => null,
        };
    }
}
