<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Khairulkabir\Steadfast\Models\CourierActivityLog;
use Throwable;

class CourierActivityLogger
{
    protected array $sensitiveKeys = [
        'api_key',
        'secret_key',
        'client_secret',
        'client_context',
        'token',
        'webhook_secret',
        'password',
        'authorization',
        'bearer',
        'access_token',
        'refresh_token',
        'auth',
        'bdcourier_auth',
        'redx_api_token',
        'redx_webhook_token',
        'pathao_password',
        'pathao_client_secret',
        'carrybee_client_secret',
        'carrybee_client_context',
    ];

    public function log(string $action, string $module, Model|array|null $subject = null, array $metadata = []): void
    {
        try {
            $user = Auth::user();
            $request = request();
            $payload = $this->subjectPayload($subject);
            $metadata = $this->mask($metadata);

            CourierActivityLog::query()->create(array_merge($payload, [
                'user_id' => $user?->getKey(),
                'user_name' => $user?->name ?: $user?->username ?: 'System',
                'user_email' => $user?->email,
                'action' => $action,
                'module' => $module,
                'old_value' => $metadata['old_value'] ?? null,
                'new_value' => $metadata['new_value'] ?? null,
                'metadata' => collect($metadata)->except(['old_value', 'new_value'])->all() ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]));
        } catch (Throwable $exception) {
            Log::warning('[bd-courier-manager] Activity log insert failed', [
                'action' => $action,
                'module' => $module,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function changedFields(array $old, array $new): array
    {
        $changedOld = [];
        $changedNew = [];

        foreach ($new as $key => $value) {
            $oldValue = $old[$key] ?? null;

            if ((string) $oldValue === (string) $value) {
                continue;
            }

            $changedOld[$key] = $oldValue;
            $changedNew[$key] = $value;
        }

        return [
            'old_value' => $this->mask($changedOld),
            'new_value' => $this->mask($changedNew),
        ];
    }

    public function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->mask($value);

                continue;
            }

            if ($this->isSensitive((string) $key)) {
                $data[$key] = $this->maskValue($value);
            }
        }

        return $data;
    }

    protected function subjectPayload(Model|array|null $subject): array
    {
        if ($subject instanceof Order) {
            return [
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'order_id' => $subject->getKey(),
                'order_code' => $subject->code,
            ];
        }

        if ($subject instanceof Model) {
            return [
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'order_id' => $subject->order_id ?? null,
                'order_code' => $subject->order?->code ?? null,
                'courier' => $subject->courier_driver ?? $subject->courier ?? null,
                'tracking_code' => $subject->tracking_code ?? $subject->steadfast_consignment_id ?? $subject->consignment_id ?? null,
            ];
        }

        if (is_array($subject)) {
            return [
                'subject_type' => $subject['subject_type'] ?? null,
                'subject_id' => $subject['subject_id'] ?? null,
                'order_id' => $subject['order_id'] ?? null,
                'order_code' => $subject['order_code'] ?? null,
                'courier' => $subject['courier'] ?? null,
                'tracking_code' => $subject['tracking_code'] ?? null,
            ];
        }

        return [];
    }

    protected function isSensitive(string $key): bool
    {
        $key = strtolower($key);

        foreach ($this->sensitiveKeys as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function maskValue(mixed $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        if (strlen($value) <= 8) {
            return '********';
        }

        return substr($value, 0, 4) . '****' . substr($value, -4);
    }
}
