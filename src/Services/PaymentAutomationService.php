<?php

namespace Khairulkabir\Steadfast\Services;

use Botble\Ecommerce\Enums\OrderStatusEnum;
use Botble\Ecommerce\Facades\OrderHelper;
use Botble\Ecommerce\Models\Order;
use Botble\Payment\Enums\PaymentMethodEnum;
use Botble\Payment\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\Auth;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\LicenseManager\Support\LicenseSettingsKeys;
use Khairulkabir\Steadfast\Models\PaymentAutomationLog;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;

class PaymentAutomationService
{
    public const SOURCE_WEBHOOK = 'webhook';
    public const SOURCE_MANUAL_SYNC = 'manual_sync';
    public const SOURCE_BULK_SYNC = 'bulk_sync';
    public const SOURCE_SYSTEM = 'system';

    public function autoConfirmIfEligible(?Order $order, ?string $courierStatus, array $context = []): PaymentAutomationLog
    {
        $parcel = $context['parcel'] ?? null;
        $courierStatus = $this->normalizeStatus($courierStatus);
        $triggerSource = $this->validTriggerSource($context['trigger_source'] ?? self::SOURCE_SYSTEM);
        $oldPaymentStatus = $this->paymentStatus($order);

        if (! (bool) setting(LicenseSettingsKeys::isActive('steadfast'), false)) {
            return $this->log($order, $parcel, 'skipped', 'license_inactive', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (($context['dry_run'] ?? false) === true) {
            return $this->log($order, $parcel, 'skipped', 'dry_run', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (! $this->isTrustedTriggerSource($triggerSource)) {
            return $this->log($order, $parcel, 'skipped', 'not_new_status_update', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (! $order || ! $order->id || (method_exists($order, 'trashed') && $order->trashed())) {
            return $this->log($order, $parcel, 'skipped', 'missing_order', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (! $this->settings()->auto_payment_confirm_on_delivered_enabled) {
            return $this->log($order, $parcel, 'skipped', 'setting_disabled', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (! $this->isNewStatusUpdate($courierStatus, $context)) {
            return $this->log($order, $parcel, 'skipped', 'not_new_status_update', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($courierStatus === CourierStatusEnum::PartialDelivered->value) {
            return $this->log($order, $parcel, 'skipped', 'partial_delivered_not_allowed', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($courierStatus !== CourierStatusEnum::Delivered->value) {
            return $this->log($order, $parcel, 'skipped', 'not_delivered', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($this->isOrderCancelled($order)) {
            return $this->log($order, $parcel, 'skipped', 'order_cancelled', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($this->isOrderReturned($order)) {
            return $this->log($order, $parcel, 'skipped', 'order_returned', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if (! $order->payment || ! $order->payment->id) {
            return $this->log($order, $parcel, 'skipped', 'missing_payment', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($order->payment->status == PaymentStatusEnum::COMPLETED) {
            return $this->log($order, $parcel, 'skipped', 'already_paid', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($this->hasSuccessfulAutoConfirm($order)) {
            return $this->log($order, $parcel, 'skipped', 'already_paid', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        if ($this->settings()->auto_payment_confirm_cod_only && ! $this->isCod($order)) {
            return $this->log($order, $parcel, 'skipped', 'not_cod', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context);
        }

        try {
            $confirmed = OrderHelper::confirmPayment($order);
            $order->load('payment');
            $newPaymentStatus = $this->paymentStatus($order);

            if (! $confirmed || $order->payment->status != PaymentStatusEnum::COMPLETED) {
                return $this->log($order, $parcel, 'failed', 'botble_confirm_failed', $courierStatus, $oldPaymentStatus, $newPaymentStatus, $triggerSource, $context);
            }

            return $this->log($order, $parcel, 'auto_confirm', 'auto_confirm_success', $courierStatus, $oldPaymentStatus, $newPaymentStatus, $triggerSource, $context + [
                'server_side_tracking_expected' => true,
                'botble_method' => 'OrderHelper::confirmPayment',
                'botble_event' => 'OrderPaymentConfirmedEvent',
            ]);
        } catch (\Throwable $exception) {
            return $this->log($order, $parcel, 'failed', 'botble_confirm_failed', $courierStatus, $oldPaymentStatus, $this->paymentStatus($order), $triggerSource, $context + [
                'exception' => $this->sanitize($exception->getMessage()),
            ]);
        }
    }

    public function settings(): SteadfastsConfig
    {
        return SteadfastsConfig::query()->firstOrNew(['id' => 1], [
            'auto_payment_confirm_on_delivered_enabled' => false,
            'auto_payment_confirm_cod_only' => true,
            'auto_payment_confirm_statuses' => CourierStatusEnum::Delivered->value,
        ]);
    }

    public function saveSettings(array $data): void
    {
        $config = SteadfastsConfig::query()->firstOrNew(['id' => 1]);
        $config->fill([
            'auto_payment_confirm_on_delivered_enabled' => (bool) ($data['auto_payment_confirm_on_delivered_enabled'] ?? false),
            'auto_payment_confirm_cod_only' => (bool) ($data['auto_payment_confirm_cod_only'] ?? true),
            'auto_payment_confirm_statuses' => CourierStatusEnum::Delivered->value,
            'auto_shipment_on_delivered' => (bool) ($data['auto_shipment_on_delivered'] ?? false),
            'custom_cancel_reasons' => (string) ($data['custom_cancel_reasons'] ?? ''),
        ]);
        $config->save();
    }

    protected function hasSuccessfulAutoConfirm(Order $order): bool
    {
        return PaymentAutomationLog::query()
            ->where('order_id', $order->getKey())
            ->where('action', 'auto_confirm')
            ->exists();
    }

    protected function isCod(Order $order): bool
    {
        return $order->payment && $order->payment->payment_channel == PaymentMethodEnum::COD;
    }

    protected function isOrderCancelled(Order $order): bool
    {
        return (string) $order->status === OrderStatusEnum::CANCELED;
    }

    protected function isOrderReturned(Order $order): bool
    {
        return in_array((string) $order->status, [OrderStatusEnum::RETURNED, OrderStatusEnum::PARTIAL_RETURNED], true)
            || ($order->payment && in_array((string) $order->payment->status, [PaymentStatusEnum::REFUNDED, PaymentStatusEnum::REFUNDING], true));
    }

    protected function log(?Order $order, mixed $parcel, string $action, string $reason, ?string $courierStatus, ?string $oldPaymentStatus, ?string $newPaymentStatus, string $triggerSource, array $context): PaymentAutomationLog
    {
        $user = Auth::user();
        $parcel = $parcel instanceof Steadfast ? $parcel : null;

        return PaymentAutomationLog::query()->create([
            'order_id' => $order?->getKey(),
            'order_code' => $order?->code,
            'payment_id' => $order?->payment?->getKey(),
            'courier' => $context['courier'] ?? $parcel?->courier_driver ?: 'steadfast',
            'tracking_code' => $context['tracking_code'] ?? $parcel?->tracking_code,
            'consignment_id' => $context['consignment_id'] ?? $parcel?->steadfast_consignment_id,
            'courier_status' => $courierStatus,
            'old_payment_status' => $oldPaymentStatus,
            'new_payment_status' => $newPaymentStatus,
            'action' => $action,
            'reason' => $reason,
            'trigger_source' => $triggerSource,
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name,
            'metadata' => $this->metadata($order, $parcel, $context),
        ]);
    }

    protected function metadata(?Order $order, ?Steadfast $parcel, array $context): array
    {
        return array_filter([
            'order_id' => $order?->getKey(),
            'order_code' => $order?->code,
            'payment_id' => $order?->payment?->getKey(),
            'courier' => $context['courier'] ?? $parcel?->courier_driver ?: 'steadfast',
            'tracking_code' => $context['tracking_code'] ?? $parcel?->tracking_code,
            'consignment_id' => $context['consignment_id'] ?? $parcel?->steadfast_consignment_id,
            'raw_status' => $context['raw_status'] ?? null,
            'normalized_status' => $context['normalized_status'] ?? null,
            'trigger_source' => $context['trigger_source'] ?? null,
            'server_side_tracking_expected' => $context['server_side_tracking_expected'] ?? null,
            'botble_method' => $context['botble_method'] ?? null,
            'botble_event' => $context['botble_event'] ?? null,
            'ip' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'exception' => $context['exception'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    protected function normalizeStatus(?string $status): ?string
    {
        if ($status === null || $status === '') {
            return null;
        }

        return str_replace([' ', '-'], '_', strtolower(trim($status)));
    }

    protected function validTriggerSource(mixed $source): string
    {
        $source = (string) $source;

        return in_array($source, [self::SOURCE_WEBHOOK, self::SOURCE_MANUAL_SYNC, self::SOURCE_BULK_SYNC, self::SOURCE_SYSTEM], true)
            ? $source
            : self::SOURCE_SYSTEM;
    }

    protected function isTrustedTriggerSource(string $source): bool
    {
        return in_array($source, [self::SOURCE_WEBHOOK, self::SOURCE_MANUAL_SYNC, self::SOURCE_BULK_SYNC], true);
    }

    protected function isNewStatusUpdate(?string $courierStatus, array $context): bool
    {
        if (array_key_exists('status_changed', $context) && $context['status_changed'] !== true) {
            return false;
        }

        $oldStatus = $this->normalizeStatus($context['old_normalized_status'] ?? $context['old_status'] ?? null);

        return $oldStatus !== $courierStatus;
    }

    protected function paymentStatus(?Order $order): ?string
    {
        return $order?->payment ? (string) $order->payment->status : null;
    }

    protected function sanitize(string $message): string
    {
        return preg_replace('/(token|secret|password|authorization)[^\\s]*/i', '[redacted]', $message) ?: 'error';
    }
}
