<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('courier_sms_templates')) {
            return;
        }

        $now = now();

        foreach ($this->templates() as $template) {
            DB::table('courier_sms_templates')->updateOrInsert(
                ['status_key' => $template['status_key']],
                array_merge($template, [
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }

    public function down(): void
    {
    }

    private function templates(): array
    {
        return [
            [
                'status_key' => 'sent_to_courier',
                'title' => 'Sent to Courier',
                'message' => 'Hi {customer_name}, your order {order_id} has been sent to {courier_name}. Tracking: {tracking_id}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => 'picked',
                'title' => 'Picked Up',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has been picked by {courier_name}.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'in_transit',
                'title' => 'In Transit',
                'message' => 'Hi {customer_name}, your order {order_id} is in transit with {courier_name}. Tracking: {tracking_id}.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'out_for_delivery',
                'title' => 'Out For Delivery',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} is out for delivery today.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => 'partial_delivered',
                'title' => 'Partial Delivered',
                'message' => 'Hi {customer_name}, your order {order_id} was partially delivered by {courier_name}. Tracking: {tracking_id}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => 'returned',
                'title' => 'Returned',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has been returned by {courier_name}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => 'failed',
                'title' => 'Delivery Failed',
                'message' => 'Hi {customer_name}, delivery failed for order {order_id}. Please contact {shop_name} for support.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'on_hold',
                'title' => 'On Hold',
                'message' => 'Hi {customer_name}, your order {order_id} is on hold with {courier_name}. We will update you soon.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'pickup_assigned',
                'title' => 'Pickup Assigned',
                'message' => 'Hi {customer_name}, pickup has been assigned for order {order_id} with {courier_name}.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'hub_received',
                'title' => 'Hub Received',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has reached the courier hub.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => 'last_mile_hub',
                'title' => 'Last Mile Hub',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has reached the last mile hub.',
                'is_enabled' => false,
                'send_once' => true,
            ],
        ];
    }
};
