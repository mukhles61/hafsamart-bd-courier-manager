<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable()->after('courier_status')->index();
            }
        });

        // Existing rows get their last known change time as a starting cursor, so they don't tie with
        // (and starve behind) genuinely never-synced rows, which stay NULL and sort first.
        DB::table('steadfasts')
            ->whereNull('last_synced_at')
            ->update(['last_synced_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('steadfasts', function (Blueprint $table): void {
            if (Schema::hasColumn('steadfasts', 'last_synced_at')) {
                $table->dropColumn('last_synced_at');
            }
        });
    }
};
