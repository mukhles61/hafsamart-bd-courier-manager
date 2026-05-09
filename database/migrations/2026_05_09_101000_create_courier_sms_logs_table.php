<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('courier_sms_logs')) {
            return;
        }

        Schema::create('courier_sms_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->index();
            $table->foreignId('steadfast_id')->nullable()->index();
            $table->foreignId('template_id')->nullable()->index();
            $table->string('status_key', 80)->nullable()->index();
            $table->string('phone', 30);
            $table->text('message');
            $table->string('status', 40)->default('pending')->index();
            $table->string('sms_gateways_log_id')->nullable()->index();
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_sms_logs');
    }
};
