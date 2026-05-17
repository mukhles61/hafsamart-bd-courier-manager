<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('steadfasts', function (Blueprint $table): void {
            if (! Schema::hasColumn('steadfasts', 'raw_courier_status')) {
                $table->string('raw_courier_status', 100)->nullable()->after('stdf_delivery_status');
            }

            if (! Schema::hasColumn('steadfasts', 'courier_status')) {
                $table->string('courier_status', 60)->nullable()->after('raw_courier_status')->index();
            }
        });

        DB::table('steadfasts')
            ->whereNull('raw_courier_status')
            ->update(['raw_courier_status' => DB::raw('stdf_delivery_status')]);

        DB::table('steadfasts')
            ->whereNull('courier_status')
            ->update([
                'courier_status' => DB::raw("
                    CASE
                        WHEN COALESCE(steadfast_is_sent, 0) = 1 AND (stdf_delivery_status IS NULL OR stdf_delivery_status = '' OR LOWER(stdf_delivery_status) = 'unknown') THEN 'sent_to_courier'
                        WHEN LOWER(stdf_delivery_status) IN ('pending') THEN 'pending'
                        WHEN LOWER(stdf_delivery_status) IN ('confirmed') THEN 'confirmed'
                        WHEN LOWER(stdf_delivery_status) IN ('processing') THEN 'confirmed'
                        WHEN LOWER(stdf_delivery_status) IN ('sent', 'sent_to_courier', 'consignment_created', 'in_review') THEN 'sent_to_courier'
                        WHEN LOWER(stdf_delivery_status) IN ('pickup_assigned', 'assigned_for_pickup') THEN 'sent_to_courier'
                        WHEN LOWER(stdf_delivery_status) IN ('picked', 'picked_up', 'pickup_complete') THEN 'picked'
                        WHEN LOWER(stdf_delivery_status) IN ('hub_received', 'at_the_sorting_hub', 'last_mile_hub', 'received_at_last_mile_hub') THEN 'hub_received'
                        WHEN LOWER(stdf_delivery_status) IN ('in_transit', 'shipped') THEN 'in_transit'
                        WHEN LOWER(stdf_delivery_status) IN ('out_for_delivery', 'assigned_for_delivery') THEN 'out_for_delivery'
                        WHEN LOWER(stdf_delivery_status) IN ('delivered') THEN 'delivered'
                        WHEN LOWER(stdf_delivery_status) IN ('partial_delivered', 'partial_delivery') THEN 'partial_delivered'
                        WHEN LOWER(stdf_delivery_status) IN ('returned', 'return', 'returned_to_merchant') THEN 'returned'
                        WHEN LOWER(stdf_delivery_status) IN ('failed', 'error', 'delivery_failed') THEN 'failed'
                        WHEN LOWER(stdf_delivery_status) IN ('on_hold', 'hold') THEN 'on_hold'
                        WHEN LOWER(stdf_delivery_status) IN ('cancelled', 'canceled', 'cancelled_approval_pending') THEN 'cancelled'
                        ELSE NULL
                    END
                "),
            ]);
    }

    public function down(): void
    {
        Schema::table('steadfasts', function (Blueprint $table): void {
            if (Schema::hasColumn('steadfasts', 'courier_status')) {
                $table->dropColumn('courier_status');
            }

            if (Schema::hasColumn('steadfasts', 'raw_courier_status')) {
                $table->dropColumn('raw_courier_status');
            }
        });
    }
};
