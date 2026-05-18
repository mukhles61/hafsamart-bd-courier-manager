<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Botble\SmsGateways\Services\SmsDispatcher;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Khairulkabir\Steadfast\Services\Tracking\PublicTrackingService;

class TestTrackingOtpCommand extends Command
{
    protected $signature = 'courier:test-tracking-otp {--phone= : Bangladesh mobile number, e.g. 01700000000}';

    protected $description = 'Local-only debug command to send a public tracking OTP through the SMS Gateway bridge.';

    public function handle(PublicTrackingService $tracking): int
    {
        if (! app()->environment('local')) {
            $this->error('This debug command can only run when APP_ENV=local.');

            return self::FAILURE;
        }

        $rawPhone = (string) ($this->option('phone') ?: '');
        $phone = $tracking->normalizePhone($rawPhone);

        if (! $phone) {
            $this->error('Please provide a valid Bangladesh mobile number, e.g. --phone=01700000000');

            return self::FAILURE;
        }

        $request = Request::create('/track-order/send-otp', 'POST', ['phone' => $phone]);
        $result = $tracking->issueOtp($phone, $request, includePlainOtp: true);

        $this->table(
            ['Field', 'Value'],
            [
                ['Input Phone', $rawPhone],
                ['Normalized Phone', $phone],
                ['SMS Gateway Class', SmsDispatcher::class],
                ['Send Result', ($result['ok'] ?? false) ? 'queued' : 'failed'],
                ['Message', $result['message'] ?? '-'],
                ['OTP (local only)', $result['otp'] ?? '(not shown)'],
            ]
        );

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
