<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierSmsContact extends BaseModel
{
    protected $table = 'courier_sms_contacts';

    protected $fillable = [
        'name',
        'phone',
        'raw_phone',
        'district',
        'source',
        'tags',
        'notes',
        'opted_out_at',
        'last_campaign_sent_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'opted_out_at' => 'datetime',
        'last_campaign_sent_at' => 'datetime',
    ];
}
