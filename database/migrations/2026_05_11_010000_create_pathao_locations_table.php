<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('pathao_locations')) {
            return;
        }

        Schema::create('pathao_locations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->unsignedBigInteger('pathao_id');
            $table->unsignedBigInteger('parent_pathao_id')->nullable();
            $table->string('name');
            $table->json('payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'pathao_id']);
            $table->index(['type', 'parent_pathao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pathao_locations');
    }
};
