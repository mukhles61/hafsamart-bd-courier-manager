<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table) {
            if (! Schema::hasColumn('steadfasts_configs', 'pathao_enabled')) {
                $table->boolean('pathao_enabled')->default(false)->after('bdcourier_auth');
                $table->string('pathao_client_id')->nullable()->after('pathao_enabled');
                $table->string('pathao_client_secret', 500)->nullable()->after('pathao_client_id');
                $table->string('pathao_store_id')->nullable()->after('pathao_client_secret');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'redx_enabled')) {
                $table->boolean('redx_enabled')->default(false)->after('pathao_store_id');
                $table->string('redx_api_token', 500)->nullable()->after('redx_enabled');
                $table->string('redx_store_id')->nullable()->after('redx_api_token');
            }

            if (! Schema::hasColumn('steadfasts_configs', 'ecourier_enabled')) {
                $table->boolean('ecourier_enabled')->default(false)->after('redx_store_id');
                $table->string('ecourier_api_key', 500)->nullable()->after('ecourier_enabled');
                $table->string('ecourier_api_secret', 500)->nullable()->after('ecourier_api_key');
                $table->string('ecourier_user_id')->nullable()->after('ecourier_api_secret');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table) {
            $table->dropColumn([
                'pathao_enabled',
                'pathao_client_id',
                'pathao_client_secret',
                'pathao_store_id',
                'redx_enabled',
                'redx_api_token',
                'redx_store_id',
                'ecourier_enabled',
                'ecourier_api_key',
                'ecourier_api_secret',
                'ecourier_user_id',
            ]);
        });
    }
};
