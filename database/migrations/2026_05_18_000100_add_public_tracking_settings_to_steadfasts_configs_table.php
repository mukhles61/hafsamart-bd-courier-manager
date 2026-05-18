<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('steadfasts_configs')) {
            return;
        }

        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts_configs', 'public_tracking_enabled')) {
                $table->boolean('public_tracking_enabled')->default(true)->after('auth_token');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_page_slug')) {
                $table->string('tracking_page_slug')->default('track-order')->after('public_tracking_enabled');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_otp_expiry_minutes')) {
                $table->unsignedSmallInteger('tracking_otp_expiry_minutes')->default(5)->after('tracking_page_slug');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_otp_resend_cooldown')) {
                $table->unsignedSmallInteger('tracking_otp_resend_cooldown')->default(60)->after('tracking_otp_expiry_minutes');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_support_phone')) {
                $table->string('tracking_support_phone')->nullable()->after('tracking_otp_resend_cooldown');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_whatsapp_link')) {
                $table->string('tracking_whatsapp_link')->nullable()->after('tracking_support_phone');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_shop_name')) {
                $table->string('tracking_shop_name')->nullable()->after('tracking_whatsapp_link');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_show_address')) {
                $table->boolean('tracking_show_address')->default(true)->after('tracking_shop_name');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'tracking_show_cod_amount')) {
                $table->boolean('tracking_show_cod_amount')->default(true)->after('tracking_show_address');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('steadfasts_configs')) {
            return;
        }

        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'public_tracking_enabled',
                'tracking_page_slug',
                'tracking_otp_expiry_minutes',
                'tracking_otp_resend_cooldown',
                'tracking_support_phone',
                'tracking_whatsapp_link',
                'tracking_shop_name',
                'tracking_show_address',
                'tracking_show_cod_amount',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
