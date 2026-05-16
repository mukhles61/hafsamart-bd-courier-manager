<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;

class CourierWebhookLog extends BaseModel
{
    protected $table = 'courier_webhook_logs';

    protected $fillable = [
        'courier',
        'event',
        'consignment_id',
        'merchant_order_id',
        'order_id',
        'steadfast_id',
        'old_status',
        'new_status',
        'tracking_message',
        'payload_json',
        'sms_sent',
        'sms_result',
        'processed',
        'error_message',
        'courier_updated_at',
    ];

    protected $casts = [
        'sms_sent' => 'boolean',
        'processed' => 'boolean',
        'courier_updated_at' => 'datetime',
    ];

    public function parcel()
    {
        return $this->belongsTo(Steadfast::class, 'steadfast_id')->withDefault();
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id')->withDefault();
    }
}
