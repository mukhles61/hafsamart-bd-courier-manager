<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierSmsTemplate extends BaseModel
{
    protected $table = 'courier_sms_templates';

    protected $fillable = [
        'status_key',
        'title',
        'message',
        'is_enabled',
        'send_once',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'send_once' => 'boolean',
    ];
}
