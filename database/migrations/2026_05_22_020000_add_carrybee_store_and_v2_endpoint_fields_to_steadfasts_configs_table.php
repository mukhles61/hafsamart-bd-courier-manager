<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_store_id')) {
                $table->string('carrybee_store_id', 100)->nullable()->after('carrybee_default_pickup_address');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_stores_endpoint_path')) {
                $table->text('carrybee_stores_endpoint_path')->nullable()->after('carrybee_status_endpoint_path');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_address_details_endpoint_path')) {
                $table->text('carrybee_address_details_endpoint_path')->nullable()->after('carrybee_stores_endpoint_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'carrybee_store_id',
                'carrybee_stores_endpoint_path',
                'carrybee_address_details_endpoint_path',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
