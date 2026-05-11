<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table) {
            if (! Schema::hasColumn('steadfasts_configs', 'pathao_base_url')) {
                $table->string('pathao_base_url')->nullable()->after('pathao_enabled');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'pathao_username')) {
                $table->string('pathao_username')->nullable()->after('pathao_client_secret');
                $table->string('pathao_password', 500)->nullable()->after('pathao_username');
                $table->string('pathao_city_id')->nullable()->after('pathao_store_id');
                $table->string('pathao_zone_id')->nullable()->after('pathao_city_id');
                $table->string('pathao_area_id')->nullable()->after('pathao_zone_id');
                $table->unsignedSmallInteger('pathao_delivery_type')->default(48)->after('pathao_area_id');
                $table->unsignedSmallInteger('pathao_item_type')->default(2)->after('pathao_delivery_type');
                $table->decimal('pathao_item_weight', 8, 2)->default(0.5)->after('pathao_item_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table) {
            foreach ([
                'pathao_base_url',
                'pathao_username',
                'pathao_password',
                'pathao_city_id',
                'pathao_zone_id',
                'pathao_area_id',
                'pathao_delivery_type',
                'pathao_item_type',
                'pathao_item_weight',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
