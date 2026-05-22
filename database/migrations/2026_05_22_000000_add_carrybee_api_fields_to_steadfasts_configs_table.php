<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            foreach ([
                'carrybee_enabled' => fn () => $table->boolean('carrybee_enabled')->default(false),
                'carrybee_environment' => fn () => $table->string('carrybee_environment', 20)->default('sandbox'),
                'carrybee_sandbox_base_url' => fn () => $table->string('carrybee_sandbox_base_url', 255)->nullable(),
                'carrybee_production_base_url' => fn () => $table->string('carrybee_production_base_url', 255)->nullable(),
                'carrybee_client_id' => fn () => $table->string('carrybee_client_id', 255)->nullable(),
                'carrybee_client_secret' => fn () => $table->string('carrybee_client_secret', 500)->nullable(),
                'carrybee_client_context' => fn () => $table->string('carrybee_client_context', 500)->nullable(),
                'carrybee_webhook_enabled' => fn () => $table->boolean('carrybee_webhook_enabled')->default(false),
                'carrybee_webhook_secret' => fn () => $table->string('carrybee_webhook_secret', 500)->nullable(),
                'carrybee_default_pickup_address' => fn () => $table->text('carrybee_default_pickup_address')->nullable(),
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
                'carrybee_enabled',
                'carrybee_environment',
                'carrybee_sandbox_base_url',
                'carrybee_production_base_url',
                'carrybee_client_id',
                'carrybee_client_secret',
                'carrybee_client_context',
                'carrybee_webhook_enabled',
                'carrybee_webhook_secret',
                'carrybee_default_pickup_address',
            ] as $column) {
                if (Schema::hasColumn('steadfasts_configs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
