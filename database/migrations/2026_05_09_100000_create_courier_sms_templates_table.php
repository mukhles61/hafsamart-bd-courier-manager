<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Khairulkabir\Steadfast\Enums\CourierStatusEnum;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('courier_sms_templates')) {
            Schema::create('courier_sms_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('status_key', 80)->unique();
                $table->string('title');
                $table->text('message');
                $table->boolean('is_enabled')->default(false);
                $table->boolean('send_once')->default(true);
                $table->timestamps();
            });
        }

        $now = now();

        foreach ($this->defaultTemplates() as $template) {
            DB::table('courier_sms_templates')->updateOrInsert(
                ['status_key' => $template['status_key']],
                array_merge($template, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_sms_templates');
    }

    private function defaultTemplates(): array
    {
        return [
            [
                'status_key' => CourierStatusEnum::Pending->value,
                'title' => 'Order Pending',
                'message' => 'Hi {customer_name}, your order {order_id} is pending courier processing at {shop_name}.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::SentToCourier->value,
                'title' => 'Sent to Courier',
                'message' => 'Hi {customer_name}, your order {order_id} has been sent to {courier_name}. Tracking: {tracking_id}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Picked->value,
                'title' => 'Picked Up',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has been picked by {courier_name}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::InTransit->value,
                'title' => 'In Transit',
                'message' => 'Hi {customer_name}, your order {order_id} is in transit with {courier_name}. Tracking: {tracking_id}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::OutForDelivery->value,
                'title' => 'Out for Delivery',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} is out for delivery today.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Delivered->value,
                'title' => 'Delivered Successfully',
                'message' => 'Hi {customer_name}, your order {order_id} has been delivered. Thank you for shopping with {shop_name}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Cancelled->value,
                'title' => 'Courier Cancelled',
                'message' => 'Hi {customer_name}, your courier delivery for order {order_id} was cancelled. Please contact {shop_name}.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Returned->value,
                'title' => 'Returned',
                'message' => 'Hi {customer_name}, your parcel {tracking_id} has been marked as returned by {courier_name}.',
                'is_enabled' => true,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Hold->value,
                'title' => 'On Hold',
                'message' => 'Hi {customer_name}, your order {order_id} is on hold with {courier_name}. We will update you soon.',
                'is_enabled' => false,
                'send_once' => true,
            ],
            [
                'status_key' => CourierStatusEnum::Failed->value,
                'title' => 'Delivery Failed',
                'message' => 'Hi {customer_name}, delivery failed for order {order_id}. Please contact {shop_name} for support.',
                'is_enabled' => true,
                'send_once' => true,
            ],
        ];
    }
};
