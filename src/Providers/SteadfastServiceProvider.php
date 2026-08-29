<?php

namespace Khairulkabir\Steadfast\Providers;

use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Base\Facades\DashboardMenu;
use Khairulkabir\Steadfast\Models\Steadfast;
use Botble\Base\Facades\PanelSectionManager;
use Botble\Setting\PanelSections\SettingOthersPanelSection;
use Botble\Base\PanelSections\PanelSectionItem;
use Khairulkabir\Steadfast\Console\Commands\BackfillCourierStatusCommand;
use Khairulkabir\Steadfast\Console\Commands\DebugCourierStatusMappingCommand;
use Khairulkabir\Steadfast\Console\Commands\RedxCourierCommand;
use Khairulkabir\Steadfast\Console\Commands\SyncCourierStatusCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierWebhookCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierConnectionCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierTimelineCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierStatusSmsCommand;
use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Console\Commands\TestTrackingOtpCommand;
use Khairulkabir\Steadfast\Console\Commands\TestSmsFailureAlertCommand;
use Khairulkabir\Steadfast\Console\Commands\LicenseVerifyCommand;
use Khairulkabir\Steadfast\Listeners\SmsFailureAlertListener;
use Khairulkabir\Steadfast\Drivers\CarryBeeDriver;
use Khairulkabir\Steadfast\Drivers\PathaoDriver;
use Khairulkabir\Steadfast\Drivers\RedXDriver;
use Khairulkabir\Steadfast\Drivers\SteadFastDriver;
use Khairulkabir\Steadfast\Jobs\QueueHealthHeartbeatJob;
use Khairulkabir\Steadfast\Services\CourierDriverRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Botble\Ecommerce\Events\OrderPlacedEvent;
use Botble\Ecommerce\Services\HandleCheckoutOrderData;
use Botble\Ecommerce\Services\HandleApplyCouponService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Khairulkabir\Steadfast\Models\CouponPreset;
use Khairulkabir\Steadfast\Services\Coupons\BotbleCouponService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponAssignmentService;
use Khairulkabir\Steadfast\Services\Coupons\BuyerWiseCheckoutOrderData;
use Khairulkabir\Steadfast\Services\Coupons\BuyerCouponSettings;
use Khairulkabir\Steadfast\Services\Coupons\BuyerWiseApplyCouponService;


class SteadfastServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;


    public function register(): void
    {
        $this->app->bind(CourierDriverInterface::class, SteadFastDriver::class);
        $this->app->singleton(CourierDriverRegistry::class, function ($app) {
            return new CourierDriverRegistry([
                'steadfast' => $app->make(SteadFastDriver::class),
                'pathao' => $app->make(PathaoDriver::class),
                'redx' => $app->make(RedXDriver::class),
                'carrybee' => $app->make(CarryBeeDriver::class),
            ]);
        });
        $this->app->bind(HandleApplyCouponService::class, BuyerWiseApplyCouponService::class);
        $this->app->bind(HandleCheckoutOrderData::class, BuyerWiseCheckoutOrderData::class);

        // Adds a Reorder row action to the admin orders list without editing
        // ecommerce's own OrderTable -- OrderTable::class is only ever
        // resolved from OrderController::index() in that plugin, so this
        // rebind is scoped to the orders list page in practice.
        if (class_exists(\Botble\Ecommerce\Tables\OrderTable::class)) {
            $this->app->bind(
                \Botble\Ecommerce\Tables\OrderTable::class,
                \Khairulkabir\Steadfast\Tables\OrderTableWithReorder::class
            );
        }

        $this->commands([
            BackfillCourierStatusCommand::class,
            DebugCourierStatusMappingCommand::class,
            RedxCourierCommand::class,
            SyncCourierStatusCommand::class,
            TestCourierStatusSmsCommand::class,
            TestCourierConnectionCommand::class,
            TestCourierTimelineCommand::class,
            TestCourierWebhookCommand::class,
            TestTrackingOtpCommand::class,
            TestSmsFailureAlertCommand::class,
            LicenseVerifyCommand::class,
        ]);
    }

    public function boot(): void
    {


        if (! is_plugin_active('ecommerce')){
            return;
        }

        $this
            ->setNamespace('plugins/steadfast')
            ->loadHelpers()
            ->loadAndPublishConfigurations(["permissions", "license-manager"])
            ->loadAndPublishTranslations()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadMigrations();

            $this->registerOrderDiscountPanel();
            $this->registerOrderProductManagerPanel();
            $this->registerOrderNotesPanel();
            $this->registerGuestOrderPanel();

            if (defined('LANGUAGE_ADVANCED_MODULE_SCREEN_NAME')) {
                \Botble\LanguageAdvanced\Supports\LanguageAdvancedManager::registerModule(Steadfast::class, [
                    'name',
                ]);
            }
            
            DashboardMenu::default()->beforeRetrieving(function () {
                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager',
                    'priority' => 5,
                    'parent_id' => null,
                    'name' => 'BD Courier Manager',
                    'icon' => 'fa fa-truck-fast',
                    'url' => route('steadfast.index'),
                    'permissions' => ['steadfast.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-orders',
                    'priority' => 1,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Orders Manage',
                    'icon' => 'ti ti-shopping-cart',
                    'url' => route('steadfast.index'),
                    'permissions' => ['steadfast.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-couriers',
                    'priority' => 2,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Couriers',
                    'icon' => 'ti ti-truck-delivery',
                    'url' => route('steadfast.couriers.index'),
                    'permissions' => ['steadfast.couriers.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-tracking',
                    'priority' => 3,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Tracking Page',
                    'icon' => 'ti ti-map-search',
                    'url' => route('steadfast.tracking.index'),
                    'permissions' => ['steadfast.tracking.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-sms',
                    'priority' => 4,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'SMS Automation',
                    'icon' => 'ti ti-message-2',
                    'url' => route('steadfast.sms.index'),
                    'permissions' => ['steadfast.sms.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-sms-logs',
                    'priority' => 6,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'SMS Logs',
                    'icon' => 'fa fa-list-alt',
                    'url' => route('steadfast.logs.sms'),
                    'permissions' => ['steadfast.logs.sms'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-sms-campaigns',
                    'priority' => 5,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'SMS Campaigns',
                    'icon' => 'fa fa-bullhorn',
                    'url' => route('steadfast.sms-campaigns.index'),
                    'permissions' => ['steadfast.sms-campaigns.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-sms-failure-alerts',
                    'priority' => 6,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'SMS Failure Alerts',
                    'icon' => 'ti ti-bell-exclamation',
                    'url' => route('steadfast.sms-failure-alerts.index'),
                    'permissions' => ['steadfast.sms-failure-alerts.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-courier-logs',
                    'priority' => 7,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Courier Logs',
                    'icon' => 'ti ti-history',
                    'url' => route('steadfast.logs.courier'),
                    'permissions' => ['steadfast.logs.courier'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-webhook-logs',
                    'priority' => 8,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Webhook Logs',
                    'icon' => 'ti ti-webhook',
                    'url' => route('steadfast.logs.webhooks'),
                    'permissions' => ['steadfast.logs.webhooks'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-payment-automation',
                    'priority' => 9,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Payment Automation',
                    'icon' => 'ti ti-cash-banknote',
                    'url' => route('steadfast.payment-automation.index'),
                    'permissions' => ['steadfast.payment-automation.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-payment-logs',
                    'priority' => 10,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Payment Logs',
                    'icon' => 'ti ti-receipt',
                    'url' => route('steadfast.payment-logs.index'),
                    'permissions' => ['steadfast.payment-logs.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-fraud',
                    'priority' => 11,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Fraud Check',
                    'icon' => 'ti ti-shield-check',
                    'url' => route('steadfast.fraud.index'),
                    'permissions' => ['steadfast.fraud.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-health',
                    'priority' => 12,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Health Check',
                    'icon' => 'fa fa-heartbeat',
                    'url' => route('steadfast.health.index'),
                    'permissions' => ['steadfast.health.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-reports',
                    'priority' => 13,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Reports',
                    'icon' => 'ti ti-report-analytics',
                    'url' => route('steadfast.reports.index'),
                    'permissions' => ['steadfast.reports.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-coupon-settings',
                    'priority' => 14,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Coupon Settings',
                    'icon' => 'ti ti-settings-dollar',
                    'url' => route('steadfast.coupons.settings'),
                    'permissions' => ['steadfast.coupons.settings'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-coupon-presets',
                    'priority' => 15,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Coupon Presets',
                    'icon' => 'ti ti-ticket',
                    'url' => route('steadfast.coupons.presets'),
                    'permissions' => ['steadfast.coupons.presets'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-buyer-coupons',
                    'priority' => 16,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Buyer Coupons',
                    'icon' => 'ti ti-receipt-2',
                    'url' => route('steadfast.coupons.buyer.index'),
                    'permissions' => ['steadfast.coupons.buyer.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-coupon-logs',
                    'priority' => 17,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Coupon Logs',
                    'icon' => 'ti ti-list-details',
                    'url' => route('steadfast.coupons.logs'),
                    'permissions' => ['steadfast.coupons.logs'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-coupon-reports',
                    'priority' => 18,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Coupon Reports',
                    'icon' => 'ti ti-chart-bar',
                    'url' => route('steadfast.coupons.reports'),
                    'permissions' => ['steadfast.coupons.reports'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-activity-logs',
                    'priority' => 19,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Activity Logs',
                    'icon' => 'ti ti-activity',
                    'url' => route('steadfast.activity-logs.index'),
                    'permissions' => ['steadfast.activity-logs.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-general-settings',
                    'priority' => 20,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Settings',
                    'icon' => 'ti ti-settings',
                    'url' => route('steadfast.steadfasts_configs'),
                    'permissions' => ['steadfast.steadfasts_configs'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-license',
                    'priority' => 21,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'License & Updates',
                    'icon' => 'ti ti-license',
                    'url' => route('steadfast.license'),
                    'permissions' => ['steadfast.steadfasts_configs'],
                ]);
            });
            PanelSectionManager::default()->beforeRendering(function () {
                PanelSectionManager::registerItem(
                    SettingOthersPanelSection::class,
                    fn () => PanelSectionItem::make('steadfasts_configs')
                        ->setTitle(trans('BD Courier Manager Settings'))
                        ->withIcon('ti ti-truck')
                        ->withDescription(trans('Configure shared business, invoice label, and webhook settings'))
                        ->withPriority(120)
                        ->withRoute('steadfast.steadfasts_configs')
                );
            });

            $this->app->booted(function (): void {
                $this->seedDefaultCouponPresets();
                $this->registerBuyerCouponCheckoutMessage();
                $this->registerBuyerCouponAutoApplyTrigger();

                Event::listen(OrderPlacedEvent::class, function (OrderPlacedEvent $event): void {
                    if ($event->order->is_finished) {
                        app(BuyerCouponAssignmentService::class)->recordUsage($event->order);
                    }
                });

                $this->registerSmsFailureAlertListener();

                $schedule = $this->app->make(Schedule::class);

                $schedule
                    ->command('courier:sync-status --limit=25 --queue')
                    ->everyFifteenMinutes()
                    ->withoutOverlapping();

                $schedule
                    ->job(new QueueHealthHeartbeatJob())
                    ->everyFiveMinutes()
                    ->withoutOverlapping();

                $schedule
                    ->command('steadfast:license-verify')
                    ->hourly()
                    ->withoutOverlapping();
            });
    }

    /**
     * Subscribe to the SMS Gateways plugin's own lifecycle events so a run of
     * failed sends (or a single balance-related failure) emails an admin. Guard
     * on class_exists + is_plugin_active so this is a no-op when SMS Gateways is
     * absent -- SMS Gateways is an optional integration, not a hard dependency
     * (plugin.json only requires ecommerce), and no file in it is touched.
     */
    protected function registerSmsFailureAlertListener(): void
    {
        if (! is_plugin_active('sms-gateways')) {
            return;
        }

        $failedEvent = 'Botble\SmsGateways\Events\SmsFailed';
        $sentEvent = 'Botble\SmsGateways\Events\SmsSent';

        if (class_exists($failedEvent)) {
            Event::listen($failedEvent, [SmsFailureAlertListener::class, 'handleFailed']);
        }

        if (class_exists($sentEvent)) {
            Event::listen($sentEvent, [SmsFailureAlertListener::class, 'handleSent']);
        }
    }

    protected function registerOrderDiscountPanel(): void
    {
        add_filter('ecommerce_order_detail_sidebar_bottom', function (?string $html, $order): string {
            if (! $order || ! $order->id) {
                return (string) $html;
            }

            // Whether the order is actually locked is already computed by
            // the view itself (its own $isSent, from the same steadfasts
            // table). Only the permission check is added here -- same
            // override permission as the product-manager panel, see that
            // panel's own comment for why this is one shared permission,
            // not two. The view gates the "Unlock editing" button on BOTH
            // its own $isSent and this $canOverride, so this being true
            // while the order isn't locked is harmless (never shown).
            $canOverride = Auth::check() && Auth::user()->hasPermission('steadfast.orders.override-locked-edit');

            return (string) $html . view('plugins/steadfast::orders.discount-panel', compact('order', 'canOverride'))->render();
        }, 50, 2);
    }

    protected function registerOrderProductManagerPanel(): void
    {
        add_filter('ecommerce_order_detail_top', function (?string $html, $order): string {
            if (! $order || ! $order->id) {
                return (string) $html;
            }

            // Same steadfast_is_sent flag OrderProductManagerController::update()
            // checks server-side -- the view-level check only controls what the
            // UI shows/enables, the controller is the real gate.
            $parcel = DB::table('steadfasts')->where('order_id', $order->id)->first();
            $isLocked = (bool) ($parcel && $parcel->steadfast_is_sent);
            $canOverride = $isLocked && Auth::check() && Auth::user()->hasPermission('steadfast.orders.override-locked-edit');

            return (string) $html . view('plugins/steadfast::orders.product-manager', compact('order', 'isLocked', 'canOverride'))->render();
        }, 55, 2);
    }

    /**
     * Injects the two admin order notes (admin note + courier note) onto the
     * order view/edit screen, just below the product-manager panel. Reads/
     * writes ec_order_metadata only -- no schema change, no core edit. The
     * courier note is the value SteadfastHenddler::filterData() sends to the
     * courier; the admin note never leaves the admin.
     */
    protected function registerOrderNotesPanel(): void
    {
        add_filter('ecommerce_order_detail_top', function (?string $html, $order): string {
            if (! $order || ! $order->id) {
                return (string) $html;
            }

            return (string) $html . view('plugins/steadfast::orders.notes-panel', compact('order'))->render();
        }, 56, 2);
    }

    /**
     * Injects the guest-order panel (name/phone/address + a lightweight
     * product picker, submits to GuestOrderController@storeGuest) onto the
     * order-create page via core_layout_before_content -- a page-agnostic
     * filter Botble's own master admin layout runs on every backend page
     * (see platform/core/base/resources/views/layouts/master.blade.php),
     * already used the same way by the first-party analytics plugin
     * (Botble\Analytics\Providers\HookServiceProvider). Zero edits outside
     * this plugin -- no edit to platform/plugins/ecommerce or
     * platform/themes, so it survives a core update and works unmodified on
     * any client's own theme/ecommerce copy.
     */
    protected function registerGuestOrderPanel(): void
    {
        add_filter('core_layout_before_content', function (?string $html): string {
            if (! Route::is('orders.create')) {
                return (string) $html;
            }

            return (string) $html . view('plugins/steadfast::admin.guest-order-panel')->render();
        }, 100);
    }

    protected function seedDefaultCouponPresets(): void
    {
        if (! Schema::hasTable('bd_courier_coupon_presets')) {
            return;
        }

        if (setting('bdcm_buyer_coupon_defaults_seeded')) {
            return;
        }

        $coupons = app(BotbleCouponService::class);
        $settings = app(BuyerCouponSettings::class);
        $existingAllowed = $settings->allowedCouponIds();
        $allowedCouponIds = $existingAllowed;

        foreach ([
            ['Regular Customer', 'HM5', '1', 1, 30, true, 10],
            ['Eid Offer', 'HM10', '1', 1, 15, false, 20],
            ['Winter Offer', 'HM5', '2', 2, 45, false, 30],
            ['VIP Buyer', 'HM100', 'custom', 3, 60, false, 40],
        ] as [$name, $code, $usageType, $customUsageLimit, $validityDays, $isDefault, $sortOrder]) {
            $coupon = $coupons->findByCode($code);

            CouponPreset::query()->firstOrCreate(
                ['name' => $name],
                [
                    'botble_coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code ?: $code,
                    'usage_type' => $usageType,
                    'custom_usage_limit' => $customUsageLimit,
                    'validity_days' => $validityDays,
                    'is_active' => true,
                    'is_default' => $isDefault,
                    'sort_order' => $sortOrder,
                ]
            );

            if ($coupon && ! in_array((int) $coupon->id, $allowedCouponIds, true)) {
                $allowedCouponIds[] = (int) $coupon->id;
            }
        }

        if (! $existingAllowed && $allowedCouponIds) {
            $settings->save(['allowed_coupon_ids' => $allowedCouponIds, 'default_coupon_id' => $allowedCouponIds[0]]);
        }

        setting()->set(['bdcm_buyer_coupon_defaults_seeded' => true])->save();
    }

    protected function registerBuyerCouponCheckoutMessage(): void
    {
        add_filter('ecommerce_checkout_form_before', function (?string $html): string {
            // Do not show on SPC shortcode pages (they use their own checkout form).
            if (request()->is('*spc*') || request()->routeIs('spc.*')) {
                return (string) $html;
            }

            if (! session('bdcm_buyer_coupon_message')) {
                return (string) $html;
            }

            $message = e(session('bdcm_buyer_coupon_message'));
            session()->forget('bdcm_buyer_coupon_message');
            $hideCouponCode = session('bdcm_buyer_coupon_auto_applied') && ! app(BuyerCouponSettings::class)->bool('show_coupon_code_on_print', false);

            return (string) $html
                . '<div class="alert alert-success checkout-warnings bdcm-buyer-coupon-message">' . $message . '</div>'
                . ($hideCouponCode ? '<style>.coupon-information{display:none!important}</style>' : '');
        }, 130);
    }

    protected function registerBuyerCouponAutoApplyTrigger(): void
    {
        add_filter('ecommerce_checkout_form_after', function (?string $html): string {
            if (! app(BuyerCouponSettings::class)->bool('auto_apply_buyer_discount_by_phone', true)) {
                return (string) $html;
            }

            return (string) $html . <<<'HTML'
<script>
(function () {
    if (window.bdcmBuyerCouponAutoApplyBound) {
        return;
    }

    window.bdcmBuyerCouponAutoApplyBound = true;

    var timer = null;
    var pending = false;
    var lastPhone = null;

    function getCheckoutForm() {
        return document.querySelector('form.checkout-form');
    }

    function getPhoneValue(form) {
        var hiddenPhone = form.querySelector('[name="address[phone]"]');
        var displayPhone = form.querySelector('[name="address[phone_display]"], #address_phone');
        var directPhone = form.querySelector('[name="phone"]');

        return (hiddenPhone && hiddenPhone.value) || (displayPhone && displayPhone.value) || (directPhone && directPhone.value) || '';
    }

    function digits(value) {
        return String(value || '').replace(/\D/g, '');
    }

    function updateCheckout(reason) {
        var form = getCheckoutForm();

        if (! form || pending) {
            return;
        }

        var updateUrl = form.getAttribute('data-update-url');
        var phone = getPhoneValue(form);
        var phoneDigits = digits(phone);

        if (! updateUrl || phoneDigits.length < 8) {
            return;
        }

        if (lastPhone === phoneDigits && reason !== 'initial') {
            return;
        }

        lastPhone = phoneDigits;
        pending = true;

        var data = new FormData(form);

        if (! data.get('address[phone]')) {
            data.set('address[phone]', phone);
        }

        fetch(updateUrl, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (response) {
                if (! response || ! response.data) {
                    return;
                }

                var responseData = response.data;
                var cartWrapper = document.querySelector('.cart-item-wrapper');
                var paymentMethods = document.querySelector('[data-bb-toggle="checkout-payment-methods-area"]');
                var shippingMethods = document.querySelector('[data-bb-toggle="checkout-shipping-methods-area"]');

                if (cartWrapper && responseData.amount !== undefined) {
                    cartWrapper.innerHTML = responseData.amount;
                }

                if (paymentMethods && responseData.payment_methods !== undefined) {
                    paymentMethods.innerHTML = responseData.payment_methods;
                }

                if (shippingMethods && responseData.shipping_methods !== undefined) {
                    shippingMethods.innerHTML = responseData.shipping_methods;
                }

                if (responseData.checkout_button) {
                    document.querySelectorAll('.payment-checkout-btn, .payment-checkout-btn-step').forEach(function (button) {
                        var wrapper = document.createElement('div');
                        wrapper.innerHTML = responseData.checkout_button;
                        var nextButton = wrapper.firstElementChild;

                        if (nextButton) {
                            button.replaceWith(nextButton);
                        }
                    });
                }

                if (responseData.checkout_warnings !== undefined) {
                    var warnings = document.querySelector('.checkout-warnings');
                    var checkoutForm = getCheckoutForm();

                    if (String(responseData.checkout_warnings).trim() === '') {
                        if (warnings) {
                            warnings.remove();
                        }
                    } else if (warnings) {
                        warnings.outerHTML = responseData.checkout_warnings;
                    } else if (checkoutForm) {
                        checkoutForm.insertAdjacentHTML('afterbegin', responseData.checkout_warnings);
                    }
                }

                document.dispatchEvent(new CustomEvent('bdcm:buyer-coupon-auto-apply-updated', {
                    detail: { reason: reason }
                }));
            })
            .catch(function () {})
            .finally(function () {
                pending = false;
            });
    }

    function scheduleUpdate(reason) {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            updateCheckout(reason);
        }, 500);
    }

    document.addEventListener('input', function (event) {
        if (event.target.matches('#address_phone, #address_phone-full, [name="address[phone]"], [name="address[phone_display]"], [name="phone"]')) {
            scheduleUpdate('phone_input');
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.matches('#address_phone, #address_phone-full, [name="address[phone]"], [name="address[phone_display]"], [name="phone"], input[name="payment_method"], input.shipping_method_input')) {
            scheduleUpdate('checkout_change');
        }
    });

    document.addEventListener('checkout:address-saved', function () {
        scheduleUpdate('address_saved');
    });

    document.addEventListener('checkout:shipping-calculated', function () {
        scheduleUpdate('shipping_calculated');
    }, { once: true });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            scheduleUpdate('initial');
        });
    } else {
        scheduleUpdate('initial');
    }
})();
</script>
HTML;
        }, 130);
    }
}
