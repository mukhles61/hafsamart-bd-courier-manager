<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierSmsCampaignTemplate extends BaseModel
{
    protected $table = 'courier_sms_campaign_templates';

    protected $fillable = [
        'name',
        'category',
        'message',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
