<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F20: every change to ingredient stock is written here, so the history of an
 * ingredient (or one of its batches) can be rebuilt from opening to closing balance.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('ingredient_batches')->nullOnDelete();
            // opening, receipt, sale, substitution, waste, adjustment, return
            $table->string('type', 20);
            $table->decimal('quantity', 12, 2);       // signed: + adds stock, - removes stock
            $table->decimal('balance_after', 12, 2);  // ingredient current_stock after this movement
            $table->nullableMorphs('source');         // the record that caused the movement
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['ingredient_id', 'created_at']);
        });

        // Opening balances for data that existed before movements were logged.
        // Batch rows carry each batch's remaining quantity; one extra row per
        // ingredient covers stock not held in any batch, so the rows for an
        // ingredient always add up to its current_stock.
        $now = now();
        foreach (DB::table('ingredients')->get() as $ingredient) {
            $batches = DB::table('ingredient_batches')
                ->where('ingredient_id', $ingredient->id)
                ->where('remaining_quantity', '>', 0)
                ->get();

            $running = 0.0;
            foreach ($batches as $batch) {
                $running += (float) $batch->remaining_quantity;
                DB::table('stock_movements')->insert([
                    'ingredient_id' => $ingredient->id,
                    'batch_id'      => $batch->id,
                    'type'          => 'opening',
                    'quantity'      => $batch->remaining_quantity,
                    'balance_after' => $running,
                    'notes'         => 'Opening balance when traceability was enabled',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            $unbatched = round((float) $ingredient->current_stock - $running, 2);
            if (abs($unbatched) >= 0.01) {
                DB::table('stock_movements')->insert([
                    'ingredient_id' => $ingredient->id,
                    'batch_id'      => null,
                    'type'          => 'opening',
                    'quantity'      => $unbatched,
                    'balance_after' => $ingredient->current_stock,
                    'notes'         => 'Opening balance not held in a batch',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
