<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class PathaoLocation extends BaseModel
{
    protected $table = 'pathao_locations';

    protected $fillable = [
        'type',
        'pathao_id',
        'parent_pathao_id',
        'name',
        'payload',
        'synced_at',
    ];

    protected $casts = [
        'pathao_id' => 'integer',
        'parent_pathao_id' => 'integer',
        'payload' => 'array',
        'synced_at' => 'datetime',
    ];
}
