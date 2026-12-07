<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F18: approved ingredient alternatives, and manager-approved requests to use
 * them when a sale would otherwise be rejected for insufficient stock.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('ingredient_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('substitute_ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            // units of the substitute needed to replace 1 unit of the original
            $table->decimal('conversion_ratio', 10, 4);
            $table->boolean('is_active')->default(true);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['ingredient_id', 'substitute_ingredient_id']);
        });

        Schema::create('substitution_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dish_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('dish_quantity');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('manager_notes')->nullable();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('substitution_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('substitution_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_substitution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained();
            $table->foreignId('substitute_ingredient_id')->constrained('ingredients');
            $table->decimal('shortage_quantity', 12, 2);   // of the original ingredient
            $table->decimal('substitute_quantity', 12, 2); // shortage x conversion ratio
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('substitution_request_items');
        Schema::dropIfExists('substitution_requests');
        Schema::dropIfExists('ingredient_substitutions');
    }
};
