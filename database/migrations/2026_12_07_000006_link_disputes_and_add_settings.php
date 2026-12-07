<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F13: the margin target becomes a manager-defined setting instead of a
 * hard-coded 20%.
 * F14: a dispute is opened against a recorded supplier invoice, and each
 * message stores the signed-in author instead of a typed sender name.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value');
            $table->timestamps();
        });

        DB::table('settings')->insert([
            'key' => 'margin_target_percent', 'value' => '20', 'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('invoice_disputes', function (Blueprint $table) {
            $table->foreignId('supplier_invoice_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
        });

        Schema::table('dispute_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('invoice_dispute_id')->constrained()->nullOnDelete();
        });

        // link disputes that were opened with a typed invoice number to the recorded invoice
        foreach (DB::table('invoice_disputes')->get() as $dispute) {
            $invoiceId = DB::table('supplier_invoices')->where('invoice_number', $dispute->invoice_number)->value('id');
            if ($invoiceId) {
                DB::table('invoice_disputes')->where('id', $dispute->id)->update(['supplier_invoice_id' => $invoiceId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('dispute_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('invoice_disputes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_invoice_id');
            $table->dropConstrainedForeignId('resolved_by');
            $table->dropColumn('resolved_at');
        });
        Schema::dropIfExists('settings');
    }
};
