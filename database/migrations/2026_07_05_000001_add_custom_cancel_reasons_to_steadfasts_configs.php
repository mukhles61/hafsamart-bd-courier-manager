<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts_configs', 'custom_cancel_reasons')) {
                $table->text('custom_cancel_reasons')->nullable()->after('updated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            $table->dropColumn('custom_cancel_reasons');
        });
    }
};
