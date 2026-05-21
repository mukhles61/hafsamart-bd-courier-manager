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
        'name' => 'Manage BD Courier Manager Health Check',
        'flag' => 'steadfast.health.index',
        'parent_flag' => 'steadfast.index',
    ],
    [
        'name' => 'Settings',
        'flag' => 'steadfast.steadfasts_configs',
        'parent_flag' => 'steadfast.index',
    ],
];
