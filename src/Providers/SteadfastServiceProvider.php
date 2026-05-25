<?php

namespace Khairulkabir\Steadfast\Providers;

use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Base\Facades\DashboardMenu;
use Khairulkabir\Steadfast\Models\Steadfast;
use Botble\Base\Facades\PanelSectionManager;
use Botble\Setting\PanelSections\SettingOthersPanelSection;
use Botble\Base\PanelSections\PanelSectionItem;
use Khairulkabir\Steadfast\Console\Commands\DebugCourierStatusMappingCommand;
use Khairulkabir\Steadfast\Console\Commands\RedxCourierCommand;
use Khairulkabir\Steadfast\Console\Commands\SyncCourierStatusCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierWebhookCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierConnectionCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierTimelineCommand;
use Khairulkabir\Steadfast\Console\Commands\TestCourierStatusSmsCommand;
use Khairulkabir\Steadfast\Contracts\CourierDriverInterface;
use Khairulkabir\Steadfast\Console\Commands\TestTrackingOtpCommand;
use Khairulkabir\Steadfast\Drivers\CarryBeeDriver;
use Khairulkabir\Steadfast\Drivers\PathaoDriver;
use Khairulkabir\Steadfast\Drivers\RedXDriver;
use Khairulkabir\Steadfast\Drivers\SteadFastDriver;
use Khairulkabir\Steadfast\Services\CourierDriverRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Picqer\Barcode\BarcodeGeneratorPNG;


class SteadfastServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;


    public function register(): void
    {
        if (! class_exists('Picqer\Barcode\BarcodeGeneratorPNG')) {
            require __DIR__ . '/../../vendor/autoload.php';
        }

        $this->app->bind(CourierDriverInterface::class, SteadFastDriver::class);
        $this->app->singleton(CourierDriverRegistry::class, function ($app) {
            return new CourierDriverRegistry([
                'steadfast' => $app->make(SteadFastDriver::class),
                'pathao' => $app->make(PathaoDriver::class),
                'redx' => $app->make(RedXDriver::class),
                'carrybee' => $app->make(CarryBeeDriver::class),
            ]);
        });

        $this->commands([
            DebugCourierStatusMappingCommand::class,
            RedxCourierCommand::class,
            SyncCourierStatusCommand::class,
            TestCourierStatusSmsCommand::class,
            TestCourierConnectionCommand::class,
            TestCourierTimelineCommand::class,
            TestCourierWebhookCommand::class,
            TestTrackingOtpCommand::class,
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
            ->loadAndPublishConfigurations(["permissions"])
            ->loadAndPublishTranslations()
            ->loadRoutes()
            ->loadAndPublishViews()
            ->loadMigrations();
            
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
                    'id' => 'cms-plugins-bd-courier-manager-fraud',
                    'priority' => 10,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Fraud Check',
                    'icon' => 'ti ti-shield-check',
                    'url' => route('steadfast.fraud.index'),
                    'permissions' => ['steadfast.fraud.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-health',
                    'priority' => 11,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Health Check',
                    'icon' => 'fa fa-heartbeat',
                    'url' => route('steadfast.health.index'),
                    'permissions' => ['steadfast.health.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-reports',
                    'priority' => 12,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Reports',
                    'icon' => 'ti ti-report-analytics',
                    'url' => route('steadfast.reports.index'),
                    'permissions' => ['steadfast.reports.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-activity-logs',
                    'priority' => 13,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Activity Logs',
                    'icon' => 'ti ti-activity',
                    'url' => route('steadfast.activity-logs.index'),
                    'permissions' => ['steadfast.activity-logs.index'],
                ]);

                DashboardMenu::registerItem([
                    'id' => 'cms-plugins-bd-courier-manager-general-settings',
                    'priority' => 14,
                    'parent_id' => 'cms-plugins-bd-courier-manager',
                    'name' => 'Settings',
                    'icon' => 'ti ti-settings',
                    'url' => route('steadfast.steadfasts_configs'),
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
                $schedule = $this->app->make(Schedule::class);

                $schedule
                    ->command('courier:sync-status --limit=25 --queue')
                    ->everyFifteenMinutes()
                    ->withoutOverlapping();
            });
    }
}
