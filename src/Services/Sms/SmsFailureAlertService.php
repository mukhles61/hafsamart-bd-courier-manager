<?php

namespace Khairulkabir\Steadfast\Services\Sms;

use Botble\SmsGateways\Enums\SmsDeliveryStatusEnum;
use Botble\SmsGateways\Models\SmsDeliveryLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Khairulkabir\Steadfast\Models\SmsFailureAlertSetting;
use Khairulkabir\Steadfast\Services\CourierActivityLogger;
use Throwable;

/**
 * Detects SMS trouble reported by the SMS Gateways plugin and emails an alert.
 *
 * Signal source: the `Botble\SmsGateways\Events\SmsFailed` / `SmsSent` Laravel
 * events (see SmsFailureAlertListener). Those are fired synchronously by the
 * gateway's own DispatchSmsJob / webhook controllers / status-poll command and
 * each carry a fresh SmsDeliveryLog row — richer and more real-time than
 * polling `smsg_delivery_logs`. No file in the SMS Gateways plugin is touched.
 *
 * The gateway exposes no account-balance value anywhere (only per-driver error
 * strings such as BulkSMSBD / eSMS "Insufficient account balance."). So a
 * low/depleted balance is detected two ways, both configurable:
 *   1. "N consecutive send failures" — a practical proxy for a balance/service
 *      problem (a healthy account resets the counter on its next success).
 *   2. An immediate alert when a single failure's provider error text mentions
 *      a balance/credit problem (labelled as inferred, since there is no real
 *      balance figure to quote).
 *
 * Every public entrypoint is failure-safe: it is invoked from inside the
 * gateway's send transaction, so it must never throw.
 */
class SmsFailureAlertService
{
    /**
     * Case-insensitive substrings in a provider error that point at a billing /
     * credit problem rather than a per-message issue. Kept deliberately narrow;
     * only "insufficient ... balance" is a confirmed real string, the rest are
     * best-effort and the email says so.
     */
    protected const BALANCE_ERROR_HINTS = [
        'insufficient',
        'balance',
        'not enough credit',
        'no credit',
        'out of credit',
        'low balance',
        'recharge your account',
    ];

    public function __construct(protected CourierActivityLogger $activityLogger)
    {
    }

    public function settings(): SmsFailureAlertSetting
    {
        return SmsFailureAlertSetting::current();
    }

    public function saveSettings(array $data): void
    {
        $config = SmsFailureAlertSetting::current();
        $config->fill([
            'enabled' => (bool) ($data['enabled'] ?? false),
            'alert_email' => trim((string) ($data['alert_email'] ?? '')) ?: null,
            'failure_threshold' => max(1, (int) ($data['failure_threshold'] ?? 3)),
            'cooldown_minutes' => max(1, (int) ($data['cooldown_minutes'] ?? 60)),
        ]);
        $config->save();
    }

    /**
     * Called from the SmsFailed listener for every failed SMS. Never throws.
     */
    public function recordFailure(SmsDeliveryLog $log): void
    {
        try {
            $settings = $this->settings();

            $balanceHint = $this->looksLikeBalanceProblem((string) $log->error_message);

            // A send-path failure is one the provider never accepted: no
            // provider message id was issued and it was never marked sent.
            // Delivery-failure webhooks and the status-poll command only ever
            // touch rows the provider already accepted, so they are excluded
            // from the balance proxy (they are not a credit signal) but still
            // trigger an immediate alert if their error text mentions balance.
            $isSendPathFailure = empty($log->sent_at) && empty($log->provider_message_id);

            if ($isSendPathFailure) {
                $count = $this->bumpConsecutiveCount();
            } else {
                $count = (int) $settings->consecutive_failures;
            }

            if (! $settings->enabled) {
                return;
            }

            $threshold = max(1, (int) $settings->failure_threshold);
            $thresholdTripped = $isSendPathFailure && $count >= $threshold;

            if (! $thresholdTripped && ! $balanceHint) {
                return;
            }

            // Atomically claim the cooldown slot: only the send that flips
            // last_alerted_at forward gets to email, so concurrent failures
            // during an outage cannot each send.
            if (! $this->claimCooldownSlot((int) $settings->cooldown_minutes)) {
                return;
            }

            $reason = $balanceHint ? 'balance_hint' : 'consecutive_failures';
            $this->dispatchAlert($log, $settings, $count, $threshold, $reason, $balanceHint);
        } catch (Throwable $e) {
            Log::warning('[bd-courier-manager] SMS failure alert: recordFailure failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Called from the SmsSent listener. Resets the consecutive-failure counter
     * so "N in a row" is genuinely uninterrupted. Never throws.
     */
    public function recordSuccess(): void
    {
        try {
            DB::table('bd_courier_sms_failure_alerts')
                ->where('id', 1)
                ->where('consecutive_failures', '>', 0)
                ->update(['consecutive_failures' => 0]);
        } catch (Throwable $e) {
            Log::warning('[bd-courier-manager] SMS failure alert: recordSuccess failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send a sample alert to $to so the admin can confirm delivery works.
     *
     * @return array{ok: bool, error?: string}
     */
    public function sendTestAlert(string $to): array
    {
        $settings = $this->settings();

        $body = implode(PHP_EOL, [
            'BD Courier Manager — SMS Failure Alert (TEST)',
            '',
            'This is a test message. If you received it, SMS failure alerts are wired correctly.',
            '',
            'Real alerts fire when either of these happens while alerts are enabled:',
            '  • ' . max(1, (int) $settings->failure_threshold) . ' SMS sends fail in a row with no success in between, or',
            '  • a provider error mentions an account balance / credit problem.',
            '',
            'Sent:     ' . now()->format('Y-m-d H:i:s') . ' (' . config('app.timezone') . ')',
            'Settings: ' . route('steadfast.sms-failure-alerts.index'),
        ]);

        try {
            Mail::raw($body, function ($mail) use ($to): void {
                $mail->to($to)->subject('SMS Failure Alert — test — ' . $this->siteName());
            });

            return ['ok' => true];
        } catch (Throwable $e) {
            Log::warning('[bd-courier-manager] SMS failure alert: test email failed', [
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function looksLikeBalanceProblem(string $error): bool
    {
        $error = trim($error);

        if ($error === '') {
            return false;
        }

        $needle = Str::lower($error);

        foreach (self::BALANCE_ERROR_HINTS as $hint) {
            if (Str::contains($needle, $hint)) {
                return true;
            }
        }

        return false;
    }

    /** Atomic +1, returns the fresh value. */
    protected function bumpConsecutiveCount(): int
    {
        DB::table('bd_courier_sms_failure_alerts')->where('id', 1)->increment('consecutive_failures');

        return (int) DB::table('bd_courier_sms_failure_alerts')->where('id', 1)->value('consecutive_failures');
    }

    /**
     * Returns true only for the caller that actually moved last_alerted_at
     * forward past the cooldown window — i.e. the one allowed to send this
     * alert.
     */
    protected function claimCooldownSlot(int $cooldownMinutes): bool
    {
        $cutoff = now()->subMinutes(max(1, $cooldownMinutes));

        $affected = DB::table('bd_courier_sms_failure_alerts')
            ->where('id', 1)
            ->where(function ($query) use ($cutoff): void {
                $query
                    ->whereNull('last_alerted_at')
                    ->orWhere('last_alerted_at', '<', $cutoff);
            })
            ->update(['last_alerted_at' => now()]);

        return $affected > 0;
    }

    protected function dispatchAlert(
        SmsDeliveryLog $log,
        SmsFailureAlertSetting $settings,
        int $count,
        int $threshold,
        string $reason,
        bool $balanceHint
    ): void {
        $to = $settings->alert_email ?: config('mail.from.address');

        if (! $to) {
            Log::warning('[bd-courier-manager] SMS failure alert: no recipient configured, alert skipped');

            return;
        }

        $subject = $balanceHint
            ? 'SMS Alert: possible balance/credit problem — ' . $this->siteName()
            : 'SMS Alert: ' . $count . ' SMS sends failed in a row — ' . $this->siteName();

        $body = $this->composeMessage($log, $count, $threshold, $reason, $balanceHint);

        $emailStatus = 'sent';
        $emailError = null;

        try {
            // Sent inline, not queued: queue.default is typically "sync" on this
            // host, so a job would run in-process anyway while adding a failure
            // mode. Any exception here is caught and logged — it must never
            // bubble into the SmsFailed listener, which runs inside the
            // gateway's DispatchSmsJob DB transaction.
            Mail::raw($body, function ($mail) use ($to, $subject): void {
                $mail->to($to)->subject($subject);
            });
        } catch (Throwable $e) {
            $emailStatus = 'error';
            $emailError = $e->getMessage();
            Log::warning('[bd-courier-manager] SMS failure alert email failed', [
                'error' => $e->getMessage(),
            ]);
        }

        $this->activityLogger->log('sms_failure_alert', 'sms_failure_alerts', $log, [
            'reason' => $reason,
            'balance_hint' => $balanceHint,
            'consecutive_failures' => $count,
            'threshold' => $threshold,
            'recipient' => $to,
            'email_status' => $emailStatus,
            'email_error' => $emailError,
            'sms_log_id' => $log->getKey(),
            'driver' => $log->driver,
            'sms_event' => $log->event,
        ]);
    }

    protected function composeMessage(
        SmsDeliveryLog $log,
        int $count,
        int $threshold,
        string $reason,
        bool $balanceHint
    ): string {
        $statusValue = $log->status instanceof SmsDeliveryStatusEnum
            ? $log->status->getValue()
            : (string) $log->status;

        $lines = [
            'BD Courier Manager — SMS Failure Alert',
            '',
        ];

        if ($balanceHint) {
            $lines[] = 'TRIGGER: a provider error mentioned an account balance / credit problem.';
            $lines[] = 'The SMS Gateway does not expose a balance figure, so this is inferred from';
            $lines[] = 'the error text below — please check your SMS provider account balance.';
        } else {
            $lines[] = 'TRIGGER: ' . $count . ' SMS send(s) failed in a row (alert threshold: ' . $threshold . ').';
            $lines[] = 'Repeated send failures with no success in between usually mean a depleted SMS';
            $lines[] = 'balance or a provider / credential problem.';
        }

        $lines[] = '';
        $lines[] = '---- Most recent failed message ----';
        $lines[] = 'Time:      ' . (optional($log->created_at)->format('Y-m-d H:i:s') ?: 'unknown') . ' (' . config('app.timezone') . ')';
        $lines[] = 'Provider:  ' . ($log->driver ?: 'unknown');
        $lines[] = 'To:        ' . $this->maskPhone((string) $log->phone);
        $lines[] = 'Purpose:   ' . ($log->event ?: 'n/a');
        $lines[] = 'Status:    ' . $statusValue;
        $lines[] = 'Retry #:   ' . (int) $log->retry_count;
        $lines[] = 'Reason:    ' . ($log->error_message ?: '(no reason reported by the provider)');
        $lines[] = '';
        $lines[] = 'Message text:';
        $lines[] = Str::limit((string) $log->body, 300);
        $lines[] = '';
        $lines[] = 'Consecutive send-failure count is now: ' . $count;
        $lines[] = '';

        if (Route::has('steadfast.logs.sms')) {
            $lines[] = 'BD Courier SMS logs:   ' . route('steadfast.logs.sms');
        }

        $lines[] = 'Alert settings:        ' . route('steadfast.sms-failure-alerts.index');
        $lines[] = '';
        $lines[] = 'You are receiving this because "SMS Failure Alerts" is enabled in BD Courier Manager.';
        $lines[] = 'Further alerts are suppressed during the cooldown window.';

        return implode(PHP_EOL, $lines);
    }

    /** Keep only the last 3 digits visible. */
    protected function maskPhone(string $phone): string
    {
        if ($phone === '') {
            return 'n/a';
        }

        return (string) preg_replace('/\d(?=\d{3})/', '*', $phone);
    }

    protected function siteName(): string
    {
        return (string) (setting('admin_title') ?: config('app.name') ?: 'Hafsa Mart');
    }
}
