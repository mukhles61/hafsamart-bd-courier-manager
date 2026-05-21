<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourierSmsCampaignLog extends BaseModel
{
    protected $table = 'courier_sms_campaign_logs';

    protected $fillable = [
        'campaign_id',
        'contact_id',
        'order_id',
        'customer_name',
        'phone',
        'message',
        'status',
        'gateway_log_id',
        'gateway_response',
        'error_message',
        'attempts',
        'scheduled_at',
        'sent_at',
    ];

    protected $casts = [
        'gateway_response' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CourierSmsCampaign::class, 'campaign_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CourierSmsContact::class, 'contact_id');
    }
}
