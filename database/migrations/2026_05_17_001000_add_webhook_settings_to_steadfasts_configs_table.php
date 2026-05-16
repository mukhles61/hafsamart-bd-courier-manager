<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'steadfast_webhook_enabled' => fn () => $table->boolean('steadfast_webhook_enabled')->default(false)->after('auth_token'),
                'steadfast_webhook_secret' => fn () => $table->string('steadfast_webhook_secret', 500)->nullable()->after('steadfast_webhook_enabled'),
                'pathao_webhook_enabled' => fn () => $table->boolean('pathao_webhook_enabled')->default(false)->after('pathao_store_id'),
                'pathao_webhook_secret' => fn () => $table->string('pathao_webhook_secret', 500)->nullable()->after('pathao_webhook_enabled'),
                'pathao_webhook_integration_secret' => fn () => $table->string('pathao_webhook_integration_secret', 500)->nullable()->after('pathao_webhook_secret'),
            ] as $column => $callback) {
                if (! Schema::hasColumn('steadfasts_configs', $column)) {
                    $callback();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'steadfast_webhook_enabled',
                'steadfast_webhook_secret',
                'pathao_webhook_enabled',
                'pathao_webhook_secret',
                'pathao_webhook_integration_secret',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
