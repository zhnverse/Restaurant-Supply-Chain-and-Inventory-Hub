<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F16: supplier account ledger. Invoice charges are positive, payments and
 * credits are negative, so a supplier's outstanding balance is SUM(amount).
 * posting_key is unique: posting the same invoice, payment or credit twice
 * fails at the database level as well as in the service.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('supplier_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('supplier');
            $table->string('entry_type', 20); // invoice, payment, credit
            $table->decimal('amount', 12, 2);
            $table->string('reference');
            $table->string('posting_key')->unique();
            $table->nullableMorphs('source');
            $table->date('entry_date');
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_ledger_entries');
    }
};
