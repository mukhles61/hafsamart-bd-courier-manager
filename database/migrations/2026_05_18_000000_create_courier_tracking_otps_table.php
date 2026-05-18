<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('courier_tracking_otps')) {
            return;
        }

        Schema::create('courier_tracking_otps', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 30)->index();
            $table->string('otp_hash');
            $table->timestamp('expires_at')->index();
            $table->timestamp('resend_available_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('session_token', 80)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->index(['phone', 'expires_at']);
            $table->index(['phone', 'verified_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_tracking_otps');
    }
};
