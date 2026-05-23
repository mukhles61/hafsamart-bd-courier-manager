<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('steadfasts')) {
            Schema::create('steadfasts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->decimal('steadfast_amount', 15, 2)->nullable();
                $table->string('steadfast_consignment_id', 255)->nullable();
                $table->boolean('steadfast_is_sent')->default(false);
                $table->string('stdf_delivery_status', 60)->default('pending');
                $table->string('tracking_code', 255)->nullable();
                $table->text('error')->nullable();
                $table->timestamps();
                $table->string('status', 255)->nullable();

                $table->foreign('order_id')->references('id')->on('ec_orders')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('steadfasts_translations')) {
            Schema::create('steadfasts_translations', function (Blueprint $table) {
                $table->string('lang_code');
                $table->foreignId('steadfasts_id')->constrained('steadfasts')->onDelete('cascade');
                $table->string('name', 255)->nullable();
                $table->string('steadfast_consignment_id', 255)->nullable();
                $table->string('stdf_delivery_status', 60)->nullable();
                $table->primary(['lang_code', 'steadfasts_id'], 'steadfasts_translations_primary');
            });
        }

        if (! Schema::hasTable('steadfasts_configs')) {
            Schema::create('steadfasts_configs', function (Blueprint $table) {
                $table->id();
                $table->boolean('enable_disable')->default(false);
                $table->boolean('notes')->default(false);
                $table->string('api_key', 255)->nullable();
                $table->string('secret_key', 255)->nullable();
                $table->string('business_name', 255)->nullable();
                $table->string('business_address', 255)->nullable();
                $table->string('business_email', 255)->nullable();
                $table->string('business_number', 255)->nullable();
                $table->text('terms_conditions')->nullable();
                $table->string('business_logo')->nullable();
                $table->string('callback_url', 255)->nullable();
                $table->string('auth_token', 255)->nullable();
                $table->boolean('use_as_invoice_info')->default(false);
                $table->boolean('bdcourier_API')->default(false);
                $table->string('bdcourier_auth', 255)->nullable();
                $table->boolean('pathao_enabled')->default(false);
                $table->string('pathao_client_id')->nullable();
                $table->string('pathao_client_secret', 500)->nullable();
                $table->string('pathao_store_id')->nullable();
                $table->boolean('redx_enabled')->default(false);
                $table->string('redx_api_token', 500)->nullable();
                $table->string('redx_store_id')->nullable();
                $table->boolean('ecourier_enabled')->default(false);
                $table->string('ecourier_api_key', 500)->nullable();
                $table->string('ecourier_api_secret', 500)->nullable();
                $table->string('ecourier_user_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Drop tables if they exist
        Schema::dropIfExists('steadfasts_configs');
        Schema::dropIfExists('steadfasts_translations');
        Schema::dropIfExists('steadfasts');
    }
};
