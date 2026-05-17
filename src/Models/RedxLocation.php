<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class RedxLocation extends BaseModel
{
    protected $table = 'redx_locations';

    protected $fillable = [
        'type',
        'redx_id',
        'parent_redx_id',
        'name',
        'payload',
        'synced_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'synced_at' => 'datetime',
    ];
}
