<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_test_endpoint_path')) {
                $table->string('carrybee_test_endpoint_path', 255)->nullable()->after('carrybee_default_pickup_address');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_create_order_endpoint_path')) {
                $table->string('carrybee_create_order_endpoint_path', 255)->nullable()->after('carrybee_test_endpoint_path');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'carrybee_status_endpoint_path')) {
                $table->string('carrybee_status_endpoint_path', 255)->nullable()->after('carrybee_create_order_endpoint_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'carrybee_test_endpoint_path',
                'carrybee_create_order_endpoint_path',
                'carrybee_status_endpoint_path',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
