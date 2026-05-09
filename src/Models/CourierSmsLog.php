<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierSmsLog extends BaseModel
{
    protected $table = 'courier_sms_logs';

    protected $fillable = [
        'order_id',
        'steadfast_id',
        'template_id',
        'status_key',
        'phone',
        'message',
        'status',
        'sms_gateways_log_id',
        'response',
    ];
}
