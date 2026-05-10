<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('steadfasts', 'courier_driver')) {
            Schema::table('steadfasts', function (Blueprint $table) {
                $table->string('courier_driver', 60)->nullable()->after('steadfast_is_sent');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('steadfasts', 'courier_driver')) {
            Schema::table('steadfasts', function (Blueprint $table) {
                $table->dropColumn('courier_driver');
            });
        }
    }
};
