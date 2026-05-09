<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Ecommerce\Models\Order;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function template(): BelongsTo
    {
        return $this->belongsTo(CourierSmsTemplate::class, 'template_id')->withDefault();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id')->withDefault();
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Steadfast::class, 'steadfast_id')->withDefault();
    }
}
