<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CouponLog extends BaseModel
{
    protected $table = 'bd_courier_coupon_logs';

    protected $fillable = [
        'action',
        'order_id',
        'coupon_code',
        'customer_phone',
        'normalized_customer_phone',
        'admin_user_id',
        'message',
        'context',
    ];
}
