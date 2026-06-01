<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\ACL\Models\User;
use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuyerCouponAssignment extends BaseModel
{
    protected $table = 'bd_courier_buyer_coupon_assignments';

    protected $fillable = [
        'order_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'normalized_customer_phone',
        'botble_coupon_id',
        'coupon_code',
        'assignment_usage_limit',
        'assignment_used_count',
        'valid_from',
        'valid_until',
        'status',
        'print_context',
        'printed_at',
        'printed_by',
        'used_at',
        'used_order_id',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'printed_at' => 'datetime',
        'used_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withDefault();
    }

    public function usedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'used_order_id')->withDefault();
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by')->withDefault(['first_name' => 'System']);
    }

    public function remainingDays(?CarbonInterface $now = null): int
    {
        if (! $this->valid_until) {
            return 0;
        }

        $seconds = ($now ?: now())->diffInSeconds($this->valid_until, false);

        return max(0, (int) ceil($seconds / 86400));
    }

    public function isActiveUsable(?CarbonInterface $now = null): bool
    {
        return $this->status === 'active'
            && $this->assignment_used_count < $this->assignment_usage_limit
            && (! $this->valid_until || $this->remainingDays($now) > 0);
    }
}
