<?php

return [
    [
        'name' => 'BD Courier Manager',
        'flag' => 'steadfast.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'steadfast.create',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'steadfast.edit',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'steadfast.destroy',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'SMS Automation',
        'flag' => 'steadfast.sms.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Manage BD Courier Manager SMS Campaigns',
        'flag' => 'steadfast.sms-campaigns.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'View SMS Campaigns',
        'flag' => 'steadfast.sms-campaigns.view',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Create SMS Campaigns',
        'flag' => 'steadfast.sms-campaigns.create',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Send SMS Campaigns',
        'flag' => 'steadfast.sms-campaigns.send',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Manage Offline Contacts',
        'flag' => 'steadfast.sms-campaigns.contacts',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Export SMS Contacts',
        'flag' => 'steadfast.sms-campaigns.export',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Delete SMS Campaigns',
        'flag' => 'steadfast.sms-campaigns.destroy',
        'parent_flag' => 'steadfast.sms-campaigns.index',
    ],
    [
        'name' => 'Couriers',
        'flag' => 'steadfast.couriers.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Tracking Page',
        'flag' => 'steadfast.tracking.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Fraud Check',
        'flag' => 'steadfast.fraud.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'SMS Logs',
        'flag' => 'steadfast.logs.sms',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Courier Logs',
        'flag' => 'steadfast.logs.courier',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Webhook Logs',
        'flag' => 'steadfast.logs.webhooks',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Payment Automation',
        'flag' => 'steadfast.payment-automation.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Update Payment Automation',
        'flag' => 'steadfast.payment-automation.update',
        'parent_flag' => 'steadfast.payment-automation.index',
    ],
    [
        'name' => 'Payment Logs',
        'flag' => 'steadfast.payment-logs.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'SMS Failure Alerts',
        'flag' => 'steadfast.sms-failure-alerts.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Update SMS Failure Alerts',
        'flag' => 'steadfast.sms-failure-alerts.update',
        'parent_flag' => 'steadfast.sms-failure-alerts.index',
    ],
    [
        'name' => 'Activity Logs',
        'flag' => 'steadfast.activity-logs.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Manage BD Courier Manager Health Check',
        'flag' => 'steadfast.health.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Manage BD Courier Manager Reports',
        'flag' => 'steadfast.reports.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Manage coupon settings',
        'flag' => 'steadfast.coupons.settings',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Manage coupon presets',
        'flag' => 'steadfast.coupons.presets',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'View buyer coupons',
        'flag' => 'steadfast.coupons.buyer.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Cancel buyer coupons',
        'flag' => 'steadfast.coupons.cancel',
        'parent_flag' => 'steadfast.coupons.buyer.index',
    ],
    [
        'name' => 'Reassign buyer coupons',
        'flag' => 'steadfast.coupons.reassign',
        'parent_flag' => 'steadfast.coupons.buyer.index',
    ],
    [
        'name' => 'View coupon logs',
        'flag' => 'steadfast.coupons.logs',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'View coupon reports',
        'flag' => 'steadfast.coupons.reports',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'View Courier Reports',
        'flag' => 'steadfast.reports.view',
        'parent_flag' => 'steadfast.reports.index',
    ],
    [
        'name' => 'Export Courier Reports',
        'flag' => 'steadfast.reports.export',
        'parent_flag' => 'steadfast.reports.index',
    ],
    [
        'name' => 'Settings',
        'flag' => 'steadfast.steadfasts_configs',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Override Locked Order Editing',
        'flag' => 'steadfast.orders.override-locked-edit',
        'parent_flag' => 'steadfast.index',
    ],
];
