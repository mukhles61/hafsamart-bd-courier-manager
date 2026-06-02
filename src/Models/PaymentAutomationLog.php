<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Botble\Ecommerce\Models\Order;

class PaymentAutomationLog extends BaseModel
{
    protected $table = 'bd_courier_payment_logs';

    protected $fillable = [
        'order_id',
        'order_code',
        'payment_id',
        'courier',
        'tracking_code',
        'consignment_id',
        'courier_status',
        'old_payment_status',
        'new_payment_status',
        'action',
        'reason',
        'trigger_source',
        'user_id',
        'user_name',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withDefault();
    }
}
