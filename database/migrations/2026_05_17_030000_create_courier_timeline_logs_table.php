<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('courier_timeline_logs')) {
            return;
        }

        Schema::create('courier_timeline_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->unsignedBigInteger('courier_order_id')->nullable()->index();
            $table->string('courier', 50)->index();
            $table->string('tracking_id')->nullable()->index();
            $table->string('invoice_number')->nullable();
            $table->string('event_key');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('raw_status')->nullable();
            $table->string('normalized_status')->nullable()->index();
            $table->string('source', 30)->nullable();
            $table->longText('payload_json')->nullable();
            $table->timestamp('occurred_at')->nullable()->index();
            $table->timestamps();

            $table->index(['courier', 'occurred_at']);
            $table->index(['tracking_id', 'normalized_status', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_timeline_logs');
    }
};
