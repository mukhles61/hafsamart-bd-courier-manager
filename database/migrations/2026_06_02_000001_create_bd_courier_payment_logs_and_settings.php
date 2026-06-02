<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('steadfasts_configs')) {
            Schema::table('steadfasts_configs', function (Blueprint $table): void {
                if (! Schema::hasColumn('steadfasts_configs', 'auto_payment_confirm_on_delivered_enabled')) {
                    $table->boolean('auto_payment_confirm_on_delivered_enabled')->default(false)->after('auth_token');
                }

                if (! Schema::hasColumn('steadfasts_configs', 'auto_payment_confirm_cod_only')) {
                    $table->boolean('auto_payment_confirm_cod_only')->default(true)->after('auto_payment_confirm_on_delivered_enabled');
                }

                if (! Schema::hasColumn('steadfasts_configs', 'auto_payment_confirm_statuses')) {
                    $table->string('auto_payment_confirm_statuses', 120)->default('delivered')->after('auto_payment_confirm_cod_only');
                }
            });
        }

        if (! Schema::hasTable('bd_courier_payment_logs')) {
            Schema::create('bd_courier_payment_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('order_code')->nullable()->index();
                $table->unsignedBigInteger('payment_id')->nullable()->index();
                $table->string('courier')->nullable()->index();
                $table->string('tracking_code')->nullable()->index();
                $table->string('consignment_id')->nullable()->index();
                $table->string('courier_status')->nullable()->index();
                $table->string('old_payment_status')->nullable()->index();
                $table->string('new_payment_status')->nullable()->index();
                $table->string('action')->index();
                $table->string('reason')->nullable()->index();
                $table->string('trigger_source')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_name')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_courier_payment_logs');

        if (Schema::hasTable('steadfasts_configs')) {
            Schema::table('steadfasts_configs', function (Blueprint $table): void {
                foreach ([
                    'auto_payment_confirm_on_delivered_enabled',
                    'auto_payment_confirm_cod_only',
                    'auto_payment_confirm_statuses',
                ] as $column) {
                    if (Schema::hasColumn('steadfasts_configs', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
