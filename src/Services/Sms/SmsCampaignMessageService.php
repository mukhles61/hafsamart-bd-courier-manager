<?php

namespace Khairulkabir\Steadfast\Services\Sms;

class SmsCampaignMessageService
{
    public function render(string $message, array $recipient, array $defaults = []): string
    {
        $variables = [
            '{customer_name}' => $recipient['name'] ?: 'Customer',
            '{phone}' => $recipient['phone'] ?? '',
            '{shop_name}' => $defaults['shop_name'] ?? 'Hafsa Mart',
            '{last_order_id}' => $recipient['last_order_id'] ?? '',
            '{last_order_amount}' => $recipient['last_order_amount'] ?? '',
            '{coupon_code}' => $defaults['coupon_code'] ?? '',
            '{website_url}' => $defaults['website_url'] ?? url('/'),
        ];

        return strtr($message, $variables);
    }

    public function hasUnicode(string $message): bool
    {
        return (bool) preg_match('/[^\x00-\x7F]/u', $message);
    }

    public function segmentCount(string $message): int
    {
        $length = mb_strlen($message);
        $limit = $this->hasUnicode($message) ? 70 : 160;

        return max(1, (int) ceil($length / $limit));
    }

    public function estimatedSeconds(int $recipients, int $delayBetweenSms, int $batchSize, int $batchDelay, int $maxPerMinute): int
    {
        if ($recipients <= 0) {
            return 0;
        }

        $batchSize = max(1, $batchSize);
        $smsDelay = max(0, $delayBetweenSms);
        $batchDelay = max(0, $batchDelay);
        $minuteDelay = $maxPerMinute > 0 ? (int) ceil($recipients / $maxPerMinute) * 60 : 0;
        $directDelay = max(0, $recipients - 1) * $smsDelay;
        $batchBreaks = max(0, (int) floor(($recipients - 1) / $batchSize));

        return max($minuteDelay, $directDelay + ($batchBreaks * $batchDelay));
    }

    public function estimateCost(int $recipients, int $segments, float $costPerSegment): float
    {
        return round($recipients * max(1, $segments) * max(0, $costPerSegment), 2);
    }
}
