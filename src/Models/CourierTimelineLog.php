<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;
use Botble\Ecommerce\Models\Order;

class CourierTimelineLog extends BaseModel
{
    protected $table = 'courier_timeline_logs';

    protected $fillable = [
        'order_id',
        'courier_order_id',
        'courier',
        'tracking_id',
        'invoice_number',
        'event_key',
        'title',
        'description',
        'raw_status',
        'normalized_status',
        'source',
        'payload_json',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function courierOrder()
    {
        return $this->belongsTo(Steadfast::class, 'courier_order_id', 'id');
    }
}
