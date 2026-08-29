<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SMS failure / low-balance alert settings + state.
 *
 * A dedicated single-row table rather than more columns on `steadfasts_configs`:
 * that table is already at MySQL's 65535-byte row limit (100 columns), so an
 * ALTER to add string columns fails outright. This also keeps the mutable
 * counter isolated so it can be bumped with an atomic UPDATE.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('bd_courier_sms_failure_alerts')) {
            return;
        }

        Schema::create('bd_courier_sms_failure_alerts', function (Blueprint $table): void {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('alert_email', 191)->nullable();
            // Consecutive send failures before an alert fires (balance proxy).
            $table->unsignedSmallInteger('failure_threshold')->default(3);
            // Minimum minutes between two alert emails.
            $table->unsignedSmallInteger('cooldown_minutes')->default(60);
            // Running count of consecutive send-path failures; reset to 0 on the
            // next success. Mutated with atomic increment/update only.
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_alerted_at')->nullable();
            $table->timestamps();
        });

        // Seed the single row so the service can UPDATE it atomically without a
        // first-write race.
        DB::table('bd_courier_sms_failure_alerts')->insert([
            'id' => 1,
            'enabled' => false,
            'failure_threshold' => 3,
            'cooldown_minutes' => 60,
            'consecutive_failures' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_courier_sms_failure_alerts');
    }
};
