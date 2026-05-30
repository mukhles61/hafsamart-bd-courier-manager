<?php

namespace Khairulkabir\Steadfast\Services\Coupons;

use Khairulkabir\Steadfast\Models\CouponLog;

class CouponLogService
{
    public function log(string $action, array $data = []): void
    {
        CouponLog::query()->create([
            'action' => $action,
            'order_id' => $data['order_id'] ?? null,
            'coupon_code' => $data['coupon_code'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'normalized_customer_phone' => $data['normalized_customer_phone'] ?? null,
            'admin_user_id' => $data['admin_user_id'] ?? auth()->id(),
            'message' => $data['message'] ?? null,
            'context' => $data['context'] ?? null,
        ]);
    }
}
