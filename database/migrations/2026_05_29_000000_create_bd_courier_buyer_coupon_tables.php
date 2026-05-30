<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('bd_courier_buyer_coupon_assignments')) {
            Schema::create('bd_courier_buyer_coupon_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('order_id')->nullable();
                $table->foreignId('customer_id')->nullable();
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('normalized_customer_phone', 32)->nullable();
                $table->unsignedBigInteger('botble_coupon_id');
                $table->string('coupon_code', 120);
                $table->unsignedInteger('assignment_usage_limit')->default(1);
                $table->unsignedInteger('assignment_used_count')->default(0);
                $table->dateTime('valid_from')->nullable();
                $table->dateTime('valid_until')->nullable();
                $table->string('status', 40)->default('active');
                $table->string('print_context', 40)->nullable();
                $table->dateTime('printed_at')->nullable();
                $table->foreignId('printed_by')->nullable();
                $table->dateTime('used_at')->nullable();
                $table->foreignId('used_order_id')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable();
                $table->string('cancel_reason')->nullable();
                $table->timestamps();

                $table->index(['normalized_customer_phone', 'coupon_code', 'status'], 'bdcm_buyer_coupon_phone_code_status_idx');
                $table->index('order_id', 'bdcm_buyer_coupon_order_idx');
                $table->index('customer_id', 'bdcm_buyer_coupon_customer_idx');
                $table->index('normalized_customer_phone', 'bdcm_buyer_coupon_phone_idx');
                $table->index('botble_coupon_id', 'bdcm_buyer_coupon_botble_idx');
                $table->index('coupon_code', 'bdcm_buyer_coupon_code_idx');
                $table->index('valid_until', 'bdcm_buyer_coupon_valid_until_idx');
                $table->index('status', 'bdcm_buyer_coupon_status_idx');
                $table->index('printed_by', 'bdcm_buyer_coupon_printed_by_idx');
                $table->index('used_order_id', 'bdcm_buyer_coupon_used_order_idx');
                $table->index('cancelled_by', 'bdcm_buyer_coupon_cancelled_by_idx');
            });
        } else {
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_phone_code_status_idx', ['normalized_customer_phone', 'coupon_code', 'status']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_order_idx', ['order_id']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_customer_idx', ['customer_id']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_phone_idx', ['normalized_customer_phone']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_botble_idx', ['botble_coupon_id']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_code_idx', ['coupon_code']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_valid_until_idx', ['valid_until']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_status_idx', ['status']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_printed_by_idx', ['printed_by']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_used_order_idx', ['used_order_id']);
            $this->addIndexIfMissing('bd_courier_buyer_coupon_assignments', 'bdcm_buyer_coupon_cancelled_by_idx', ['cancelled_by']);
        }

        if (! Schema::hasTable('bd_courier_coupon_presets')) {
            Schema::create('bd_courier_coupon_presets', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->unsignedBigInteger('botble_coupon_id')->nullable()->index();
                $table->string('coupon_code', 120)->nullable();
                $table->string('usage_type', 40)->default('1');
                $table->unsignedInteger('custom_usage_limit')->default(1);
                $table->unsignedInteger('validity_days')->default(30);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->boolean('is_default')->default(false)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bd_courier_coupon_logs')) {
            Schema::create('bd_courier_coupon_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('action', 120)->index();
                $table->foreignId('order_id')->nullable()->index();
                $table->string('coupon_code', 120)->nullable()->index();
                $table->string('customer_phone')->nullable();
                $table->string('normalized_customer_phone', 32)->nullable()->index();
                $table->foreignId('admin_user_id')->nullable()->index();
                $table->text('message')->nullable();
                $table->string('context', 80)->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_courier_coupon_logs');
        Schema::dropIfExists('bd_courier_coupon_presets');
        Schema::dropIfExists('bd_courier_buyer_coupon_assignments');
    }

    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$indexName]))->isNotEmpty();

        if ($exists) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($indexName, $columns): void {
            $table->index($columns, $indexName);
        });
    }
};
