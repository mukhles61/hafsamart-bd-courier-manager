<?php

use Illuminate\Support\Facades\Route;
use Botble\Base\Facades\AdminHelper;
use Botble\Base\Facades\BaseHelper;
use Khairulkabir\Steadfast\LicenseManager\Http\Middleware\RequireActiveLicense;

Route::group(['namespace' => 'Khairulkabir\Steadfast\Http\Controllers'], function () {

    Route::middleware('web')->group(function () {
        Route::get('track-order', 'PublicTrackingController@index')->name('steadfast.public-tracking.index');
        Route::post('track-order/send-otp', 'PublicTrackingController@sendOtp')
            ->middleware('throttle:6,1')
            ->name('steadfast.public-tracking.send-otp');
        Route::get('track-order/verify', 'PublicTrackingController@verify')->name('steadfast.public-tracking.verify');
        Route::post('track-order/verify', 'PublicTrackingController@verifyOtp')
            ->middleware('throttle:10,1')
            ->name('steadfast.public-tracking.verify-otp');
        Route::post('track-order/edit-number', 'PublicTrackingController@editNumber')->name('steadfast.public-tracking.edit-number');
        Route::get('track-order/orders', 'PublicTrackingController@orders')->name('steadfast.public-tracking.orders');
        Route::get('track-order/orders/{order}/tracking', 'PublicTrackingController@show')->name('steadfast.public-tracking.show');
        Route::get('track-order/orders/{order}', 'PublicTrackingController@show')->name('steadfast.public-tracking.show-legacy');
    });

    Route::any('steadfast/webhook', 'SteadfastController@webhookHandler')->name('steadfast.webhook');
    Route::post('courier/webhooks/steadfast', 'CourierWebhookController@steadfast')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
        ->name('steadfast.webhooks.steadfast');
    Route::post('courier/webhooks/pathao', 'CourierWebhookController@pathao')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
        ->name('steadfast.webhooks.pathao');
    Route::post('courier/webhooks/redx', 'CourierWebhookController@redx')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
        ->name('steadfast.webhooks.redx');
    Route::post('courier/webhooks/carrybee', 'CourierWebhookController@carrybee')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
        ->name('steadfast.webhooks.carrybee');

    AdminHelper::registerRoutes(function () {
        Route::group(['prefix' => 'bd-courier-manager', 'as' => 'steadfast.'], function () {
            Route::get('dashboard', 'DashboardController@index')->name('dashboard');
            Route::get('couriers', 'CouriersController@index')->name('couriers.index');
            Route::get('couriers/logo/{driver}', 'CouriersController@logo')->name('couriers.logo');
            Route::post('couriers/settings', 'CouriersController@update')->name('couriers.update');
            Route::post('couriers/pathao/sync-locations', 'CouriersController@syncPathaoLocations')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.pathao.sync-locations');
            Route::post('couriers/redx/sync-areas', 'CouriersController@syncRedxAreas')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.redx.sync-areas');
            Route::post('couriers/redx/sync-pickup-stores', 'CouriersController@syncRedxPickupStores')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.redx.sync-pickup-stores');
            Route::post('couriers/carrybee/test-connection', 'CouriersController@testCarryBeeConnection')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.carrybee.test-connection');
            Route::post('couriers/carrybee/fetch-stores', 'CouriersController@fetchCarryBeeStores')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.carrybee.fetch-stores');
            Route::post('couriers/carrybee/default-store', 'CouriersController@setCarryBeeDefaultStore')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('couriers.carrybee.default-store');
            Route::get('tracking', 'InternalTrackingController@index')->name('tracking.index');
            Route::get('tracking/orders', 'InternalTrackingController@orders')->name('tracking.orders');
            Route::get('tracking/orders/{order}', 'InternalTrackingController@show')->name('tracking.show');
            Route::post('tracking/recent/clear', 'InternalTrackingController@clearRecent')->name('tracking.recent.clear');
            Route::get('sms', 'SmsAutomationController@index')->name('sms.index');
            Route::post('sms', 'SmsAutomationController@update')->name('sms.update');
            Route::post('sms/test', 'SmsAutomationController@test')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('sms.test');
            Route::get('sms-campaigns', 'SmsCampaignController@index')->name('sms-campaigns.index');
            Route::post('sms-campaigns', 'SmsCampaignController@store')->name('sms-campaigns.store');
            Route::post('sms-campaigns/preview', 'SmsCampaignController@preview')->name('sms-campaigns.preview');
            Route::post('sms-campaigns/test-sms', 'SmsCampaignController@testSms')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('sms-campaigns.test');
            Route::post('sms-campaigns/templates', 'SmsCampaignController@storeTemplate')->name('sms-campaigns.templates.store');
            Route::post('sms-campaigns/contacts', 'SmsCampaignController@storeContact')->name('sms-campaigns.contacts.store');
            Route::post('sms-campaigns/contacts/import', 'SmsCampaignController@importContacts')->name('sms-campaigns.contacts.import');
            Route::get('sms-campaigns/export', 'SmsCampaignController@export')->name('sms-campaigns.export');
            Route::put('sms-campaigns/{campaign}', 'SmsCampaignController@update')->name('sms-campaigns.update');
            Route::post('sms-campaigns/{campaign}/send', 'SmsCampaignController@send')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('sms-campaigns.send');
            Route::post('sms-campaigns/{campaign}/{action}', 'SmsCampaignController@action')->name('sms-campaigns.action');
            Route::delete('sms-campaigns/{campaign}', 'SmsCampaignController@destroy')->name('sms-campaigns.destroy');
            Route::get('fraud', 'FraudCheckController@index')->name('fraud.index');
            Route::post('fraud', 'FraudCheckController@update')->name('fraud.update');
            Route::post('fraud/test', 'FraudCheckController@test')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('fraud.test');
            Route::post('fraud/usage', 'FraudCheckController@usage')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('fraud.usage');
            Route::get('logs/sms', 'LogsController@sms')->name('logs.sms');
            Route::get('logs/courier', 'LogsController@courier')->name('logs.courier');
            Route::get('logs/webhooks', 'LogsController@webhooks')->name('logs.webhooks');
            Route::post('logs/webhooks/{log}/retry', 'LogsController@retryWebhook')->name('logs.webhooks.retry');
            Route::get('payment-automation', 'PaymentAutomationController@index')->name('payment-automation.index');
            Route::post('payment-automation', 'PaymentAutomationController@update')->name('payment-automation.update');
            Route::get('payment-logs', 'PaymentLogsController@index')->name('payment-logs.index');
            Route::get('sms-failure-alerts', 'SmsFailureAlertController@index')->name('sms-failure-alerts.index');
            Route::post('sms-failure-alerts', 'SmsFailureAlertController@update')->name('sms-failure-alerts.update');
            Route::post('sms-failure-alerts/test', 'SmsFailureAlertController@test')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('sms-failure-alerts.test');
            Route::get('activity-logs', [
                'uses' => 'ActivityLogController@index',
                'as' => 'activity-logs.index',
                'permission' => 'steadfast.activity-logs.index',
            ]);
            Route::get('health-check', 'HealthCheckController@index')->name('health.index');
            Route::post('health-check/test-sms', 'HealthCheckController@sendTestSms')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('health.test-sms');
            Route::get('reports', 'ReportsController@index')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('reports.index');
            Route::get('reports/export', 'ReportsController@export')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('reports.export');
            Route::get('coupon-settings', 'Coupons\CouponSettingsController@index')->name('coupons.settings');
            Route::post('coupon-settings', 'Coupons\CouponSettingsController@update')->name('coupons.settings.update');
            Route::get('coupon-presets', 'Coupons\CouponPresetController@index')->name('coupons.presets');
            Route::post('coupon-presets', 'Coupons\CouponPresetController@store')->name('coupons.presets.store');
            Route::put('coupon-presets/{preset}', 'Coupons\CouponPresetController@update')->name('coupons.presets.update');
            Route::delete('coupon-presets/{preset}', 'Coupons\CouponPresetController@destroy')->name('coupons.presets.destroy');
            Route::get('buyer-coupons', 'Coupons\BuyerCouponController@index')->name('coupons.buyer.index');
            Route::get('buyer-coupons/{assignment}', 'Coupons\BuyerCouponController@show')->name('coupons.buyer.show');
            Route::post('buyer-coupons/{assignment}/cancel', 'Coupons\BuyerCouponController@cancel')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.buyer.cancel');
            Route::post('buyer-coupons/{assignment}/expire', 'Coupons\BuyerCouponController@expire')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.buyer.expire');
            Route::post('buyer-coupons/bulk-action', 'Coupons\BuyerCouponController@bulkAction')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.buyer.bulk-action');
            Route::get('coupon-logs', 'Coupons\CouponLogController@index')->name('coupons.logs');
            Route::get('coupon-reports', 'Coupons\CouponReportController@index')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.reports');
            Route::get('print-coupons/options', 'Coupons\CouponPrintController@options')->name('coupons.print.options');
            Route::post('print-coupons/assign', 'Coupons\CouponPrintController@assign')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.print.assign');
            Route::post('print-coupons/bulk-assign', 'Coupons\CouponPrintController@bulkAssign')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('coupons.print.bulk-assign');
            Route::get('orders/{order}/quick-view', 'SteadfastController@quickViewOrder')->name('orders.quick-view');
            Route::get('orders/{order}/timeline', 'SteadfastController@timelineOrder')->name('orders.timeline');
            Route::post('orders/{id}/adjust-discount', 'OrderDiscountController@adjust')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('orders.adjust-discount');
            Route::get('orders/product-search', [\Khairulkabir\Steadfast\Http\Controllers\OrderProductManagerController::class, 'search'])->name('orders.product-search');
            Route::get('orders/product-variations/{product}', [\Khairulkabir\Steadfast\Http\Controllers\OrderProductManagerController::class, 'variations'])->name('orders.product-variations');
            Route::post('orders/{id}/manage-products', [\Khairulkabir\Steadfast\Http\Controllers\OrderProductManagerController::class, 'update'])
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('orders.manage-products');
            Route::post('orders/{id}/notes', [\Khairulkabir\Steadfast\Http\Controllers\OrderNotesController::class, 'update'])
                ->name('orders.notes');

            // Registered before the '' resource route below -- otherwise
            // GET bd-courier-manager/license resolves to
            // SteadfastController@show with {steadfast}='license' instead
            // of LicenseManagerController@index.
            Route::prefix('license')->group(function (): void {
                Route::get('/', [
                    'as' => 'license',
                    'uses' => 'LicenseManagerController@index',
                    'permission' => 'steadfast.steadfasts_configs',
                ]);

                Route::post('activate', [
                    'as' => 'license.activate',
                    'uses' => 'LicenseManagerController@activate',
                    'permission' => 'steadfast.steadfasts_configs',
                ]);

                Route::post('deactivate', [
                    'as' => 'license.deactivate',
                    'uses' => 'LicenseManagerController@deactivate',
                    'permission' => 'steadfast.steadfasts_configs',
                ]);

                Route::post('reverify', [
                    'as' => 'license.reverify',
                    'uses' => 'LicenseManagerController@reverify',
                    'permission' => 'steadfast.steadfasts_configs',
                ]);

                Route::get('download/{version}', [
                    'as' => 'license.download',
                    'uses' => 'LicenseManagerController@downloadUpdate',
                    'permission' => 'steadfast.steadfasts_configs',
                ]);
            });

            Route::resource('', 'SteadfastController')->parameters(['' => 'steadfast']);
            Route::get('print-invoice/{id}', 'SteadfastController@printInvoice')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('print-invoice');

            Route::get('check-amount', 'SteadfastController@check_balance')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('check-amount');
            Route::any('bulk-print-invoice', 'SteadfastController@bulkPrintInvoice')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('bulk-print-invoice');

            Route::any('bulk-status-update', 'SteadfastController@saveBulkChangeItem')->name('bulk-status-update');
            Route::any('create-order', 'SteadfastController@createOrder')->name('create-order');
            Route::post('delivery-status', 'SteadfastController@deliveryStatus')
                ->middleware(RequireActiveLicense::class . ':steadfast')
                ->name('delivery-status');
            Route::Post('show-error', 'SteadfastController@showError')->name('show-error');
            Route::any('fake-order-check', 'SteadfastController@fakeOrderCheck')->name('fake-order-check');

        });

        // Backs the guest-order panel on the ecommerce admin order-create
        // page (see resources/views/admin/guest-order-panel.blade.php).
        // Submits here instead of the core orders.store endpoint, which
        // hard-requires a real customer_id -- see GuestOrderRequest for why.
        Route::post('orders/guest-store', [
            'uses' => 'GuestOrderController@storeGuest',
            'as' => 'steadfast.orders.guest-store',
            'permission' => 'orders.create',
        ]);

        // Pre-fill data (name/phone/address + line items) for reordering a
        // GUEST order specifically. Botble's own orders.reorder page is used
        // unchanged for registered-customer reorders (see ReorderAction) --
        // it only breaks down for guest orders, where child_customer_id=0
        // hides the address panel entirely (Vue-side gating bug, not fixable
        // without editing the compiled Vue component).
        Route::get('orders/guest-reorder-prefill/{order}', [
            'uses' => 'GuestOrderController@reorderPrefill',
            'as' => 'steadfast.orders.guest-reorder-prefill',
            'permission' => 'orders.create',
        ]);

        Route::get('steadfasts/activity-logs', [
            'uses' => 'ActivityLogController@index',
            'as' => 'steadfast.activity-logs.legacy',
            'permission' => 'steadfast.activity-logs.index',
        ]);

        Route::get('steadfasts/{path?}', function (?string $path = null) {
            $path = trim((string) $path, '/');
            if ($path === 'health' || str_starts_with($path, 'health/')) {
                $path = 'health-check' . substr($path, strlen('health'));
            }

            $target = trim(BaseHelper::getAdminPrefix() . '/bd-courier-manager/' . $path, '/');

            return redirect()->to(url($target), 301);
        })->where('path', '.*');

        Route::group(['prefix' => 'settings/steadfasts_configs', 'as' => 'steadfast.steadfasts_configs', 'permission' => 'steadfast.steadfasts_configs'], function () {
            Route::get('/', [
                'uses' => 'Settings\SteadfastController@edit',
            ]);

            Route::put('/', [
                'as' => '.update',
                'uses' => 'Settings\SteadfastController@update',
            ]);
        });
    });
});
