<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('redx_locations')) {
            return;
        }

        Schema::create('redx_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->string('redx_id');
            $table->string('parent_redx_id')->nullable();
            $table->string('name');
            $table->json('payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'redx_id']);
            $table->index(['type', 'parent_redx_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redx_locations');
    }
};
