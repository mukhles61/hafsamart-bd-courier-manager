<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            $columns = [
                'redx_environment' => fn () => $table->string('redx_environment', 20)->default('sandbox')->after('redx_enabled'),
                'redx_base_url' => fn () => $table->string('redx_base_url')->nullable()->after('redx_environment'),
                'redx_default_pickup_store_id' => fn () => $table->string('redx_default_pickup_store_id')->nullable()->after('redx_store_id'),
                'redx_default_pickup_area_id' => fn () => $table->string('redx_default_pickup_area_id')->nullable()->after('redx_default_pickup_store_id'),
                'redx_default_parcel_weight' => fn () => $table->decimal('redx_default_parcel_weight', 8, 2)->default(0.5)->after('redx_default_pickup_area_id'),
                'redx_webhook_enabled' => fn () => $table->boolean('redx_webhook_enabled')->default(false)->after('redx_default_parcel_weight'),
                'redx_webhook_token' => fn () => $table->string('redx_webhook_token', 500)->nullable()->after('redx_webhook_enabled'),
            ];

            foreach ($columns as $column => $definition) {
                if (! Schema::hasColumn('steadfasts_configs', $column)) {
                    $definition();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'redx_webhook_token',
                'redx_webhook_enabled',
                'redx_default_parcel_weight',
                'redx_default_pickup_area_id',
                'redx_default_pickup_store_id',
                'redx_base_url',
                'redx_environment',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
