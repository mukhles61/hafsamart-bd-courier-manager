<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

/**
 * Single-row (id = 1) settings + state for SMS failure / low-balance alerts.
 * See SmsFailureAlertService for how it is read and mutated (atomic UPDATEs
 * only for the counter and cooldown claim).
 */
class SmsFailureAlertSetting extends BaseModel
{
    protected $table = 'bd_courier_sms_failure_alerts';

    protected $fillable = [
        'enabled',
        'alert_email',
        'failure_threshold',
        'cooldown_minutes',
        'consecutive_failures',
        'last_alerted_at',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'failure_threshold' => 'integer',
        'cooldown_minutes' => 'integer',
        'consecutive_failures' => 'integer',
        'last_alerted_at' => 'datetime',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'enabled' => false,
            'failure_threshold' => 3,
            'cooldown_minutes' => 60,
            'consecutive_failures' => 0,
        ]);
    }
}
