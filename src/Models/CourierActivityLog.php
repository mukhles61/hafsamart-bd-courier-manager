<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\ACL\Models\User;
use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierActivityLog extends BaseModel
{
    protected $table = 'bd_courier_activity_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'action',
        'module',
        'subject_type',
        'subject_id',
        'order_id',
        'order_code',
        'courier',
        'tracking_code',
        'old_value',
        'new_value',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(['first_name' => 'System']);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withDefault();
    }
}
