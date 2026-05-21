<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class CourierSmsImportBatch extends BaseModel
{
    protected $table = 'courier_sms_import_batches';

    protected $fillable = [
        'name',
        'file_name',
        'total_rows',
        'imported_count',
        'duplicate_count',
        'invalid_count',
        'skipped_count',
        'created_by',
    ];
}
