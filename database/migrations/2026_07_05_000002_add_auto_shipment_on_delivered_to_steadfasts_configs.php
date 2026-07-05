<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts_configs', 'auto_shipment_on_delivered')) {
                $table->boolean('auto_shipment_on_delivered')->default(false)->after('auto_payment_confirm_statuses');
            }
        });
    }

    public function down(): void
    {
        Schema::table('steadfasts_configs', function (Blueprint $table): void {
            $table->dropColumn('auto_shipment_on_delivered');
        });
    }
};
