<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The original purchase_orders.status column was an enum (draft/approved/rejected).
 * On SQLite that becomes a CHECK constraint, which rejected the F10 statuses
 * (accepted, packing, dispatched, delivered, reconciled). The column becomes a
 * plain string and the allowed values are enforced in application code instead.
 *
 * expected_delivery_date and delivered_at are needed for F19 (on-time rate).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->change();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->date('expected_delivery_date')->nullable()->after('approved_at');
            $table->timestamp('delivered_at')->nullable()->after('expected_delivery_date');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['expected_delivery_date', 'delivered_at']);
        });
    }
};
