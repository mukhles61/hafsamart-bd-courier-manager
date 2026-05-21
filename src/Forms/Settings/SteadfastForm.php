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
