<?php 
namespace Khairulkabir\Steadfast\Http\Requests\Settings;

use Botble\Support\Http\Requests\Request;

class SteadfastRequest extends Request
{
    public function rules(): array
    {
        return [
            // Validate Enable/Disable as a boolean value
            'enable_disable' => 'nullable|boolean',

            // Validate Notes as a boolean value
            'notes' => 'nullable|boolean',

            // API Key: Can be nullable, must be a string, and max length is 255 characters
            'api_key' => 'nullable|string|max:255',

            // Secret Key: Can be nullable, must be a string, and max length is 255 characters
            'secret_key' => 'nullable|string|max:255',

            'auth_token'=> 'required||string|max:255',
            'steadfast_webhook_enabled' => 'nullable|boolean',
            'steadfast_webhook_secret' => 'nullable|string|max:500',
            'pathao_webhook_enabled' => 'nullable|boolean',
            'pathao_webhook_secret' => 'nullable|string|max:500',
            'pathao_webhook_integration_secret' => 'nullable|string|max:500',
            'public_tracking_enabled' => 'nullable|boolean',
            'tracking_page_slug' => 'nullable|string|max:120',
            'tracking_otp_expiry_minutes' => 'nullable|integer|min:1|max:30',
            'tracking_otp_resend_cooldown' => 'nullable|integer|min:15|max:600',
            'tracking_support_phone' => 'nullable|string|max:50',
            'tracking_whatsapp_link' => 'nullable|string|max:255',
            'tracking_shop_name' => 'nullable|string|max:120',
            'tracking_show_address' => 'nullable|boolean',
            'tracking_show_cod_amount' => 'nullable|boolean',

            'use_as_invoice_info' => 'nullable|boolean',

            // Business Name: Required if 'use_as_invoice_info' is enabled
            'business_name' => 'nullable|string|max:255|sometimes|required_if:use_as_invoice_info,true',

            // Business Address: Required if 'use_as_invoice_info' is enabled
            'business_address' => 'nullable|string|max:255|sometimes|required_if:use_as_invoice_info,true',

            // Business Email: Must be a valid email and required if 'use_as_invoice_info' is enabled
            'business_email' => 'nullable|email|max:255|sometimes|required_if:use_as_invoice_info,true',

            // Business Number: Required if 'use_as_invoice_info' is enabled
            'business_number' => 'nullable|string|max:255|sometimes|required_if:use_as_invoice_info,true',

            // Business Logo: Required if 'use_as_invoice_info' is enabled
            'business_logo' => 'nullable|string|max:255|sometimes|required_if:use_as_invoice_info,true',

            // bdcourier_API: Can be nullable, must be a boolean
            'bdcourier_API' => 'nullable|boolean',

            // bdcourier_auth: Required if bdcourier_API is enabled (true)
            'bdcourier_auth' => 'nullable|string|sometimes|required_if:bdcourier_API,true',
            'pathao_enabled' => 'nullable|boolean',
            'pathao_client_id' => 'nullable|string|max:255',
            'pathao_client_secret' => 'nullable|string|max:500',
            'pathao_store_id' => 'nullable|string|max:255',
            'redx_enabled' => 'nullable|boolean',
            'redx_environment' => 'nullable|in:sandbox,production',
            'redx_base_url' => 'nullable|url|max:255',
            'redx_api_token' => 'nullable|string|max:500',
            'redx_store_id' => 'nullable|string|max:255',
            'redx_default_pickup_store_id' => 'nullable|string|max:255',
            'redx_default_pickup_area_id' => 'nullable|string|max:255',
            'redx_default_parcel_weight' => 'nullable|numeric|min:0.1|max:100',
            'redx_webhook_enabled' => 'nullable|boolean',
            'redx_webhook_token' => 'nullable|string|max:500',
            'ecourier_enabled' => 'nullable|boolean',
            'ecourier_api_key' => 'nullable|string|max:500',
            'ecourier_api_secret' => 'nullable|string|max:500',
            'ecourier_user_id' => 'nullable|string|max:255',
            'carrybee_enabled' => 'nullable|boolean',
            'carrybee_environment' => 'nullable|in:sandbox,production',
            'carrybee_sandbox_base_url' => 'nullable|url|max:255',
            'carrybee_production_base_url' => 'nullable|url|max:255',
            'carrybee_client_id' => 'nullable|string|max:255',
            'carrybee_client_secret' => 'nullable|string|max:500',
            'carrybee_client_context' => 'nullable|string|max:500',
            'carrybee_webhook_enabled' => 'nullable|boolean',
            'carrybee_webhook_secret' => 'nullable|string|max:500',
            'carrybee_default_pickup_address' => 'nullable|string|max:1000',
            'carrybee_store_id' => 'nullable|string|max:100',
            'carrybee_test_endpoint_path' => 'nullable|string|max:255',
            'carrybee_create_order_endpoint_path' => 'nullable|string|max:255',
            'carrybee_status_endpoint_path' => 'nullable|string|max:255',
            'carrybee_stores_endpoint_path' => 'nullable|string|max:255',
            'carrybee_address_details_endpoint_path' => 'nullable|string|max:255',
            'sms_campaigns_enabled' => 'nullable|boolean',
            'sms_campaign_default_shop_name' => 'nullable|string|max:120',
            'sms_campaign_default_website_url' => 'nullable|url|max:255',
            'sms_campaign_default_sending_mode' => 'nullable|in:safe,balanced,fast,custom',
            'sms_campaign_default_delay_between_sms_seconds' => 'nullable|integer|min:0|max:120',
            'sms_campaign_default_batch_size' => 'nullable|integer|min:1|max:500',
            'sms_campaign_default_delay_between_batches_seconds' => 'nullable|integer|min:0|max:600',
            'sms_campaign_default_max_sms_per_minute' => 'nullable|integer|min:1|max:600',
            'sms_campaign_respect_opt_out' => 'nullable|boolean',
            'sms_campaign_enable_cost_estimate' => 'nullable|boolean',
            'sms_campaign_cost_per_segment' => 'nullable|numeric|min:0|max:100',
            'sms_campaign_max_recipients' => 'nullable|integer|min:1|max:100000',
            'sms_campaign_allow_scheduled' => 'nullable|boolean',
            'sms_campaign_approval_required' => 'nullable|boolean',
            'sms_campaign_auto_pause_failures' => 'nullable|integer|min:1|max:100',
            'sms_campaign_allow_export' => 'nullable|boolean',
            
        ];
    }

    public function messages(): array
    {
        return [
            'auth_token.required'=> 'The auth_token field is required.',
            'enable_disable.required' => 'The Enable/Disable field is required.',
            'notes.required' => 'The Notes field is required.',
            'business_email.email' => 'The Business Email must be a valid email address.',
            'business_logo.max' => 'The Business Logo field must not exceed 255 characters.',
            'bdcourier_auth.required_if' => 'The bdcourier Auth field is required when the bdcourier API is enabled.',
            'business_name.required_if' => 'The Business Name is required when "Use as Invoice Info" is enabled.',
            'business_address.required_if' => 'The Business Address is required when "Use as Invoice Info" is enabled.',
            'business_email.required_if' => 'The Business Email is required when "Use as Invoice Info" is enabled.',
            'business_number.required_if' => 'The Business Number is required when "Use as Invoice Info" is enabled.',
            'business_logo.required_if' => 'The Business Logo is required when "Use as Invoice Info" is enabled.',
        ];
    }
}
