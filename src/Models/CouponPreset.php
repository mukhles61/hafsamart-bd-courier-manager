<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CouponPreset extends BaseModel
{
    protected $table = 'bd_courier_coupon_presets';

    protected $fillable = [
        'name',
        'botble_coupon_id',
        'coupon_code',
        'usage_type',
        'custom_usage_limit',
        'validity_days',
        'is_active',
        'sort_order',
        'is_default',
    ];

    protected $casts = [
        'is_active' => 'bool',
        'is_default' => 'bool',
    ];
}
