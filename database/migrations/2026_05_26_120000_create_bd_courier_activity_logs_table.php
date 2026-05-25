<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('bd_courier_activity_logs')) {
            return;
        }

        Schema::create('bd_courier_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('user_name')->nullable()->index();
            $table->string('user_email')->nullable()->index();
            $table->string('action', 120)->index();
            $table->string('module', 80)->index();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable()->index();
            $table->foreignId('order_id')->nullable()->index();
            $table->string('order_code', 120)->nullable()->index();
            $table->string('courier', 60)->nullable()->index();
            $table->string('tracking_code', 160)->nullable()->index();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_courier_activity_logs');
    }
};
