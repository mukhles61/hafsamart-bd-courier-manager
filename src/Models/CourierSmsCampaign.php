<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourierSmsCampaign extends BaseModel
{
    protected $table = 'courier_sms_campaigns';

    protected $fillable = [
        'name',
        'target_type',
        'filters_json',
        'template_id',
        'message',
        'total_recipients',
        'sent_count',
        'failed_count',
        'skipped_count',
        'pending_count',
        'estimated_segments',
        'estimated_cost',
        'sending_mode',
        'delay_between_sms_seconds',
        'batch_size',
        'delay_between_batches_seconds',
        'max_sms_per_minute',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'filters_json' => 'array',
        'estimated_cost' => 'decimal:2',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(CourierSmsCampaignTemplate::class, 'template_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CourierSmsCampaignLog::class, 'campaign_id');
    }
}
