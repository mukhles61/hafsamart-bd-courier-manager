<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('courier_webhook_logs')) {
            Schema::create('courier_webhook_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('courier', 40)->index();
                $table->string('event', 120)->nullable()->index();
                $table->string('consignment_id', 120)->nullable()->index();
                $table->string('merchant_order_id', 120)->nullable()->index();
                $table->foreignId('order_id')->nullable()->index();
                $table->foreignId('steadfast_id')->nullable()->index();
                $table->string('old_status', 80)->nullable();
                $table->string('new_status', 80)->nullable()->index();
                $table->text('tracking_message')->nullable();
                $table->longText('payload_json')->nullable();
                $table->boolean('sms_sent')->default(false)->index();
                $table->text('sms_result')->nullable();
                $table->boolean('processed')->default(false)->index();
                $table->text('error_message')->nullable();
                $table->timestamp('courier_updated_at')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('courier_webhook_logs', function (Blueprint $table): void {
            foreach ([
                'courier' => fn () => $table->string('courier', 40)->index(),
                'event' => fn () => $table->string('event', 120)->nullable()->index(),
                'consignment_id' => fn () => $table->string('consignment_id', 120)->nullable()->index(),
                'merchant_order_id' => fn () => $table->string('merchant_order_id', 120)->nullable()->index(),
                'order_id' => fn () => $table->foreignId('order_id')->nullable()->index(),
                'steadfast_id' => fn () => $table->foreignId('steadfast_id')->nullable()->index(),
                'old_status' => fn () => $table->string('old_status', 80)->nullable(),
                'new_status' => fn () => $table->string('new_status', 80)->nullable()->index(),
                'tracking_message' => fn () => $table->text('tracking_message')->nullable(),
                'payload_json' => fn () => $table->longText('payload_json')->nullable(),
                'sms_sent' => fn () => $table->boolean('sms_sent')->default(false)->index(),
                'sms_result' => fn () => $table->text('sms_result')->nullable(),
                'processed' => fn () => $table->boolean('processed')->default(false)->index(),
                'error_message' => fn () => $table->text('error_message')->nullable(),
                'courier_updated_at' => fn () => $table->timestamp('courier_updated_at')->nullable(),
            ] as $column => $callback) {
                if (! Schema::hasColumn('courier_webhook_logs', $column)) {
                    $callback();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_webhook_logs');
    }
};
