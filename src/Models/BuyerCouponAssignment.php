<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\ACL\Models\User;
use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;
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
}
