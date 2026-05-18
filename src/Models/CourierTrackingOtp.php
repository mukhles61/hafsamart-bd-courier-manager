<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierTrackingOtp extends BaseModel
{
    protected $table = 'courier_tracking_otps';

    protected $fillable = [
        'phone',
        'otp_hash',
        'expires_at',
        'resend_available_at',
        'attempts',
        'verified_at',
        'session_token',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'resend_available_at' => 'datetime',
        'verified_at' => 'datetime',
        'attempts' => 'integer',
    ];
}
