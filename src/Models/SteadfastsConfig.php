<?php

namespace Khairulkabir\Steadfast\Models;

use Botble\Base\Models\BaseModel;

class SteadfastsConfig extends BaseModel
{
    protected $table = 'steadfasts_configs';

    protected $fillable = [
        'enable_disable',
        'notes',
        'api_key',
        'secret_key',
        'business_name',
        'business_address',
        'business_email',
        'business_number',
        'terms_conditions',
        'business_logo',
        'auth_token',
        'steadfast_webhook_enabled',
        'steadfast_webhook_secret',
        'use_as_invoice_info',
        'bdcourier_API',
        'bdcourier_auth',
        'pathao_enabled',
        'pathao_base_url',
        'pathao_client_id',
        'pathao_client_secret',
        'pathao_username',
        'pathao_password',
        'pathao_store_id',
        'pathao_city_id',
        'pathao_zone_id',
        'pathao_area_id',
        'pathao_delivery_type',
        'pathao_item_type',
        'pathao_item_weight',
        'pathao_webhook_enabled',
        'pathao_webhook_secret',
        'pathao_webhook_integration_secret',
        'redx_enabled',
        'redx_api_token',
        'redx_store_id',
        'ecourier_enabled',
        'ecourier_api_key',
        'ecourier_api_secret',
        'ecourier_user_id',
          
    ];
}
