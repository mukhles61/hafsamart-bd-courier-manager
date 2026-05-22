<?php

namespace Khairulkabir\Steadfast\Forms\Settings;

use Khairulkabir\Steadfast\Models\SteadfastsConfig;
use Khairulkabir\Steadfast\Http\Requests\Settings\SteadfastRequest;
use Botble\Setting\Forms\SettingForm;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\TextField;
use Botble\Base\Forms\Fields\MediaImageField; // For logo upload
use Botble\Base\Forms\FieldOptions\CheckboxFieldOption;
use Botble\Base\Forms\Fields\OnOffCheckboxField;

class SteadfastForm extends SettingForm
{
    public function buildForm(): void
    {
        parent::buildForm();

        // Retrieve the config, or create a new one if it doesn't exist
        $config = SteadfastsConfig::firstOrNew();

        $this
            ->setupModel($config)
            ->setSectionTitle('BD Courier Manager Settings')
            ->setSectionDescription('Shared business, invoice label, and webhook settings for BD Courier Manager.')
            ->setValidatorClass(SteadfastRequest::class)

            // Add Notes checkbox
            ->add('use_as_invoice_info', 
                OnOffCheckboxField::class, 
                CheckboxFieldOption::make()
                    ->label(__('Use (This Business Info)  As Invoice Info'))
                    ->value($config->use_as_invoice_info)
            )


            
            // Add Business Name field
            ->add('business_name', 
                TextField::class, 
                TextFieldOption::make()
                    ->label(__('Business Name'))
                    ->value($config->business_name)
            )

            // Add Business Address field
            ->add('business_address', 
                TextField::class, 
                TextFieldOption::make()
                    ->label(__('Business Address'))
                    ->value($config->business_address)
            )

            // Add Business Email field
            ->add('business_email', 
                TextField::class, 
                TextFieldOption::make()
                    ->label(__('Business Email'))
                    ->value($config->business_email)
            )

            // Add Business Number field
            ->add('business_number', 
                TextField::class, 
                TextFieldOption::make()
                    ->label(__('Business Number'))
                    ->value($config->business_number)
            )

           
            ->add('business_logo', 
                MediaImageField::class, 
                TextFieldOption::make()
                    ->label(__('Business Logo'))
                    ->value($config->business_logo)
            )

                // Add Terms & Conditions field
                ->add('terms_conditions', 
                TextField::class, 
                TextFieldOption::make()
                    ->label(__('Terms & Conditions'))
                    ->value($config->terms_conditions)
                )

             ->add('steadfast_webhook_callback_url', 
             TextField::class, 
             TextFieldOption::make()
                 ->label(__('SteadFast Webhook Callback URL'))
                 ->value(route('steadfast.webhooks.steadfast'))
                 ->disabled()
             )

             ->add('pathao_webhook_callback_url', 
             TextField::class, 
             TextFieldOption::make()
                 ->label(__('Pathao Webhook Callback URL'))
                 ->value(route('steadfast.webhooks.pathao'))
                 ->disabled()
             )

             ->add('carrybee_webhook_callback_url',
             TextField::class,
             TextFieldOption::make()
                 ->label(__('CarryBee Webhook Callback URL'))
                 ->value(route('steadfast.webhooks.carrybee'))
                 ->disabled()
             )

             ->add('public_tracking_enabled',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Enable public tracking page'))
                     ->value($config->public_tracking_enabled ?? true)
             )

             ->add('tracking_page_slug',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Tracking Page Slug'))
                     ->value($config->tracking_page_slug ?: 'track-order')
                     ->helperText('Current public route: ' . route('steadfast.public-tracking.index'))
             )

             ->add('tracking_otp_expiry_minutes',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('OTP Expiry Minutes'))
                     ->value($config->tracking_otp_expiry_minutes ?: 5)
             )

             ->add('tracking_otp_resend_cooldown',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('OTP Resend Cooldown Seconds'))
                     ->value($config->tracking_otp_resend_cooldown ?: 60)
             )

             ->add('tracking_support_phone',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Tracking Support Phone'))
                     ->value($config->tracking_support_phone ?: $config->business_number)
             )

             ->add('tracking_whatsapp_link',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Tracking WhatsApp Link'))
                     ->value($config->tracking_whatsapp_link)
             )

             ->add('tracking_shop_name',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Tracking Shop Name'))
                     ->value($config->tracking_shop_name ?: $config->business_name ?: 'Hafsa Mart')
             )

             ->add('tracking_show_address',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Show address on public tracking'))
                     ->value($config->tracking_show_address ?? true)
             )

             ->add('tracking_show_cod_amount',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Show COD amount on public tracking'))
                     ->value($config->tracking_show_cod_amount ?? true)
             )

             ->add('sms_campaigns_enabled',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Enable SMS Campaigns'))
                     ->value($config->sms_campaigns_enabled ?? true)
             )

             ->add('sms_campaign_default_shop_name',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('SMS Campaign Default Shop Name'))
                     ->value($config->sms_campaign_default_shop_name ?: $config->business_name)
             )

             ->add('sms_campaign_default_website_url',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('SMS Campaign Website URL'))
                     ->value($config->sms_campaign_default_website_url ?: url('/'))
             )

             ->add('sms_campaign_default_sending_mode',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Default Campaign Sending Mode'))
                     ->value($config->sms_campaign_default_sending_mode ?: 'safe')
                     ->helperText('Allowed values: safe, balanced, fast, custom')
             )

             ->add('sms_campaign_default_delay_between_sms_seconds',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Default Delay Between SMS (seconds)'))
                     ->value($config->sms_campaign_default_delay_between_sms_seconds ?: 2)
             )

             ->add('sms_campaign_default_batch_size',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Default Campaign Batch Size'))
                     ->value($config->sms_campaign_default_batch_size ?: 20)
             )

             ->add('sms_campaign_default_delay_between_batches_seconds',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Default Delay Between Batches (seconds)'))
                     ->value($config->sms_campaign_default_delay_between_batches_seconds ?: 30)
             )

             ->add('sms_campaign_default_max_sms_per_minute',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Default Max SMS Per Minute'))
                     ->value($config->sms_campaign_default_max_sms_per_minute ?: 30)
             )

             ->add('sms_campaign_respect_opt_out',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Respect SMS Campaign Opt-out List'))
                     ->value($config->sms_campaign_respect_opt_out ?? true)
             )

             ->add('sms_campaign_enable_cost_estimate',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Enable SMS Campaign Cost Estimate'))
                     ->value($config->sms_campaign_enable_cost_estimate ?? true)
             )

             ->add('sms_campaign_cost_per_segment',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Estimated Cost Per SMS Segment'))
                     ->value($config->sms_campaign_cost_per_segment ?: '0.50')
             )

             ->add('sms_campaign_max_recipients',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Max Recipients Per Campaign'))
                     ->value($config->sms_campaign_max_recipients ?: 5000)
             )

             ->add('sms_campaign_allow_scheduled',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Allow Scheduled Campaigns'))
                     ->value($config->sms_campaign_allow_scheduled ?? true)
             )

             ->add('sms_campaign_approval_required',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Campaign Approval Required'))
                     ->value($config->sms_campaign_approval_required ?? false)
             )

             ->add('sms_campaign_auto_pause_failures',
                 TextField::class,
                 TextFieldOption::make()
                     ->label(__('Auto-pause After Consecutive Failures'))
                     ->value($config->sms_campaign_auto_pause_failures ?: 10)
             )

             ->add('sms_campaign_allow_export',
                 OnOffCheckboxField::class,
                 CheckboxFieldOption::make()
                     ->label(__('Allow SMS Contact Export'))
                     ->value($config->sms_campaign_allow_export ?? true)
             )


                 // Add Terms & Conditions field
             ->add('auth_token', 
             TextField::class, 
             TextFieldOption::make()
                 ->label(__('auth_token'))
                 ->value($config->auth_token)
                 ->helperText('
                     <button type="button" id="generateAuthToken" class="btn btn-secondary" style="margin-left: 5px;">Generate</button>
                     <script>
                         document.getElementById("generateAuthToken").addEventListener("click", function() {
                             var authTokenInput = document.getElementById("auth_token");
                             authTokenInput.value = generateToken(42);
                         });
                         
                         function generateToken(length) {
                             var characters = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
                             var token = "";
                             for (var i = 0; i < length; i++) {
                                 token += characters.charAt(Math.floor(Math.random() * characters.length));
                             }
                             return token;
                         }
                     </script>
                 ')
                 )
            ;

            
         
    }
}
