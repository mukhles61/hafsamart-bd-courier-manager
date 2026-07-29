<?php

namespace Khairulkabir\Steadfast\Services\Tracking;

use Botble\Ecommerce\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;
use Khairulkabir\Steadfast\Models\CourierTimelineLog;
use Khairulkabir\Steadfast\Models\CourierTrackingOtp;
use Khairulkabir\Steadfast\Models\Steadfast;
use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Services\Sms\SmsGatewayBridge;
use Khairulkabir\Steadfast\Support\CourierDisplay;
use Khairulkabir\Steadfast\Support\OrderContact;
use Khairulkabir\Steadfast\Support\PhoneNumber;

class PublicTrackingService
{
    public function __construct(protected SmsGatewayBridge $smsGatewayBridge)
    {
    }

    public function config(): SteadfastsConfig
    {
        return SteadfastsConfig::query()->first() ?: new SteadfastsConfig([
            'public_tracking_enabled' => true,
            'tracking_page_slug' => 'track-order',
            'tracking_otp_expiry_minutes' => 5,
            'tracking_otp_resend_cooldown' => 60,
            'tracking_shop_name' => 'Hafsa Mart',
            'tracking_show_address' => true,
            'tracking_show_cod_amount' => true,
        ]);
    }

    public function normalizePhone(?string $phone): ?string
    {
        $normalized = PhoneNumber::normalize($phone);

        if (! $normalized || ! preg_match('/^01[3-9]\d{8}$/', $normalized)) {
            return null;
        }

        return $normalized;
    }

    public function maskPhone(?string $phone): string
    {
        $phone = $this->normalizePhone($phone) ?: (string) $phone;

        if (strlen($phone) < 8) {
            return $phone;
        }

        return substr($phone, 0, 5) . '*****' . substr($phone, -2);
    }

    public function issueOtp(string $phone, Request $request, bool $includePlainOtp = false): array
    {
        $config = $this->config();
        $rawPhone = $phone;
        $phone = $this->normalizePhone($phone);

        if (! $phone) {
            Log::warning('[bd-courier-manager] Tracking OTP rejected: invalid phone', [
                'input' => $rawPhone,
                'ip' => $request->ip(),
            ]);

            return ['ok' => false, 'message' => 'Please enter a valid Bangladesh mobile number.'];
        }

        if (! $this->hasAnyOrder($phone)) {
            Log::info('[bd-courier-manager] Tracking OTP skipped: no order history for phone', [
                'phone' => $phone,
                'ip' => $request->ip(),
            ]);

            return [
                'ok' => false,
                'message' => 'You have no order from this site. Place your first order.',
            ];
        }

        $latest = CourierTrackingOtp::query()
            ->where('phone', $phone)
            ->latest()
            ->first();

        if ($latest?->resend_available_at && $latest->resend_available_at->isFuture()) {
            return [
                'ok' => false,
                'message' => 'Please wait before requesting another OTP.',
                'cooldown' => now()->diffInSeconds($latest->resend_available_at),
            ];
        }

        $otp = (string) random_int(1000, 9999);
        $expiryMinutes = max(1, (int) ($config->tracking_otp_expiry_minutes ?: 5));
        $cooldownSeconds = max(15, (int) ($config->tracking_otp_resend_cooldown ?: 60));
        $token = Str::random(48);

        $record = CourierTrackingOtp::query()->create([
            'phone' => $phone,
            'otp_hash' => Hash::make($otp),
            'expires_at' => now()->addMinutes($expiryMinutes),
            'resend_available_at' => now()->addSeconds($cooldownSeconds),
            'attempts' => 0,
            'session_token' => $token,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]);

        $shopName = $config->tracking_shop_name ?: $config->business_name ?: 'Hafsa Mart';
        $message = sprintf('Your %s tracking OTP is %s. Valid for %d minutes.', $shopName, $otp, $expiryMinutes);

        Log::info('[bd-courier-manager] Tracking OTP SMS sending', [
            'phone' => $phone,
            'gateway_available' => $this->smsGatewayBridge->isAvailable(),
            'gateway_class' => \Botble\SmsGateways\Services\SmsDispatcher::class,
            'otp_id' => $record->getKey(),
        ]);

        $smsLog = $this->smsGatewayBridge->sendRaw($phone, $message, statusKey: 'tracking_otp', respectThrottle: false);

        session([
            'bdcm_tracking_pending_phone' => $phone,
            'bdcm_tracking_otp_id' => $record->getKey(),
            'bdcm_tracking_otp_token' => $token,
        ]);

        $ok = ! in_array($smsLog->status, ['failed'], true);

        $logContext = [
            'phone' => $phone,
            'otp_id' => $record->getKey(),
            'courier_sms_log_id' => $smsLog->getKey(),
            'sms_gateways_log_id' => $smsLog->sms_gateways_log_id,
            'status' => $smsLog->status,
            'response' => $smsLog->response,
        ];

        if ($ok) {
            Log::info('[bd-courier-manager] Tracking OTP SMS result', $logContext);
        } else {
            Log::warning('[bd-courier-manager] Tracking OTP SMS result', $logContext);
        }

        $result = [
            'ok' => $ok,
            'message' => $smsLog->status === 'failed' ? ($smsLog->response ?: 'OTP SMS could not be sent.') : 'OTP sent successfully.',
            'phone' => $phone,
            'masked_phone' => $this->maskPhone($phone),
            'cooldown' => $cooldownSeconds,
        ];

        if ($includePlainOtp && app()->environment('local')) {
            $result['otp'] = $otp;
        }

        return $result;
    }

    public function verifyOtp(string $otp): array
    {
        $phone = session('bdcm_tracking_pending_phone');
        $otpId = session('bdcm_tracking_otp_id');
        $token = session('bdcm_tracking_otp_token');

        if (! $phone || ! $otpId || ! $token) {
            return ['ok' => false, 'message' => 'Please request a new OTP.'];
        }

        if (! preg_match('/^\d{4}$/', $otp)) {
            return ['ok' => false, 'message' => 'Please enter the 4-digit OTP.'];
        }

        $record = CourierTrackingOtp::query()
            ->whereKey($otpId)
            ->where('phone', $phone)
            ->where('session_token', $token)
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            return ['ok' => false, 'message' => 'OTP expired. Please request a new one.'];
        }

        if ($record->attempts >= 5) {
            return ['ok' => false, 'message' => 'Too many attempts. Please request a new OTP.'];
        }

        if (! Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');

            return ['ok' => false, 'message' => 'Invalid OTP. Please try again.'];
        }

        $record->update(['verified_at' => now()]);

        session()->forget(['bdcm_tracking_pending_phone', 'bdcm_tracking_otp_id', 'bdcm_tracking_otp_token']);
        session([
            'bdcm_tracking_verified_phone' => $phone,
            'bdcm_tracking_verified_at' => now()->toDateTimeString(),
        ]);

        return ['ok' => true, 'message' => 'Mobile number verified.', 'phone' => $phone];
    }

    public function verifiedPhone(): ?string
    {
        return session('bdcm_tracking_verified_phone');
    }

    public function clearSession(): void
    {
        session()->forget([
            'bdcm_tracking_pending_phone',
            'bdcm_tracking_otp_id',
            'bdcm_tracking_otp_token',
            'bdcm_tracking_verified_phone',
            'bdcm_tracking_verified_at',
        ]);
    }

    public function ordersForPhone(string $phone): LengthAwarePaginator
    {
        $phone = $this->normalizePhone($phone);
        $phoneTail = $phone ? substr($phone, -10) : null;

        return Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user'])
            ->where('is_finished', 1)
            ->when($phoneTail, function ($query) use ($phoneTail): void {
                $query->where(function ($query) use ($phoneTail): void {
                    $query
                        ->whereHas('shippingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                        ->orWhereHas('billingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                        ->orWhereHas('user', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail));
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->through(fn (Order $order) => $this->attachParcel($order));
    }

    /**
     * Cheap existence check using the exact same phone-tail matching as
     * ordersForPhone(), so "has orders" and "orders actually shown after
     * verification" can never disagree. Used to skip sending an OTP (and
     * creating a throwaway CourierTrackingOtp row) for a phone with no
     * order history on this site at all.
     */
    public function hasAnyOrder(string $normalizedPhone): bool
    {
        $phoneTail = substr($normalizedPhone, -10);

        return Order::query()
            ->where('is_finished', 1)
            ->where(function ($query) use ($phoneTail): void {
                $query
                    ->whereHas('shippingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('billingAddress', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail))
                    ->orWhereHas('user', fn ($subQuery) => $subQuery->where('phone', 'like', '%' . $phoneTail));
            })
            ->exists();
    }

    public function orderForVerifiedPhone(int $orderId, string $phone): ?Order
    {
        $order = Order::query()
            ->with(['shippingAddress', 'billingAddress', 'user', 'products.product', 'payment'])
            ->where('is_finished', 1)
            ->whereKey($orderId)
            ->first();

        if (! $order || OrderContact::phone($order) !== $this->normalizePhone($phone)) {
            return null;
        }

        return $this->attachParcel($order);
    }

    public function timelineForOrder(Order $order): Collection
    {
        return CourierTimelineLog::query()
            ->where('order_id', $order->getKey())
            ->whereNotNull('normalized_status')
            ->whereNotIn('event_key', ['sms_queued', 'sms_sent'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();
    }

    public function currentStatus(Order $order): string
    {
        $parcel = $order->getAttribute('courier_parcel');

        if ($parcel?->steadfast_is_sent) {
            return (string) ($parcel->courier_status ?: CourierStatusEnum::SentToCourier->value);
        }

        $orderStatus = strtolower((string) ($order->status?->getValue() ?? $order->status));

        return in_array($orderStatus, ['confirmed', 'processing'], true)
            ? CourierStatusEnum::Confirmed->value
            : CourierStatusEnum::Pending->value;
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            CourierStatusEnum::Pending->value => 'Pending',
            CourierStatusEnum::Confirmed->value => 'Confirmed',
            CourierStatusEnum::SentToCourier->value => 'Sent to Courier',
            CourierStatusEnum::Picked->value => 'Picked Up',
            CourierStatusEnum::HubReceived->value => 'Hub Received',
            CourierStatusEnum::InTransit->value => 'In Transit',
            CourierStatusEnum::OutForDelivery->value => 'Out for Delivery',
            CourierStatusEnum::Delivered->value => 'Delivered',
            CourierStatusEnum::PartialDelivered->value => 'Partial Delivered',
            CourierStatusEnum::Returned->value => 'Returned',
            CourierStatusEnum::Failed->value => 'Delivery Failed',
            CourierStatusEnum::OnHold->value, CourierStatusEnum::Hold->value => 'On Hold',
            CourierStatusEnum::Cancelled->value => 'Cancelled',
            default => ucwords(str_replace('_', ' ', $status)),
        };
    }

    public function statusTone(string $status): string
    {
        return match ($status) {
            CourierStatusEnum::Delivered->value => 'green',
            CourierStatusEnum::OutForDelivery->value, CourierStatusEnum::PartialDelivered->value => 'orange',
            CourierStatusEnum::InTransit->value, CourierStatusEnum::SentToCourier->value, CourierStatusEnum::Picked->value, CourierStatusEnum::HubReceived->value => 'blue',
            CourierStatusEnum::Returned->value, CourierStatusEnum::Failed->value, CourierStatusEnum::Cancelled->value => 'red',
            CourierStatusEnum::OnHold->value, CourierStatusEnum::Hold->value, CourierStatusEnum::Pending->value => 'yellow',
            default => 'gray',
        };
    }

    public function progressPercent(string $status): int
    {
        $steps = [
            CourierStatusEnum::SentToCourier->value => 0,
            CourierStatusEnum::Picked->value => 25,
            CourierStatusEnum::HubReceived->value => 40,
            CourierStatusEnum::InTransit->value => 55,
            CourierStatusEnum::OutForDelivery->value => 78,
            CourierStatusEnum::Delivered->value => 100,
        ];

        if (in_array($status, [CourierStatusEnum::Returned->value, CourierStatusEnum::Failed->value, CourierStatusEnum::Cancelled->value], true)) {
            return 100;
        }

        return $steps[$status] ?? 0;
    }

    public function courierName(?string $courier): string
    {
        return CourierDisplay::name($courier ?: 'steadfast');
    }

    public function maskedAddress(Order $order): string
    {
        $address = $order->shippingAddress ?: $order->billingAddress;

        return trim(implode(', ', array_filter([
            $address?->address,
            $address?->city,
            $address?->state,
            $address?->country,
        ]))) ?: '-';
    }

    protected function attachParcel(Order $order): Order
    {
        $order->setAttribute(
            'courier_parcel',
            Steadfast::query()->where('order_id', $order->getKey())->first()
        );

        return $order;
    }
}
