<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Sale;
use App\Models\SaleDeduction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaleService
{
    public function __construct(private StockMovementService $movements) {}

    /**
     * Feature 1: Recipe-based inventory deduction.
     * Records a dish sale and automatically deducts the ingredient quantities.
     * Rejects the transaction if usable stock is insufficient.
     *
     * F18: $substitutions lets an approved substitution request cover a
     * shortage. Keyed by the short ingredient's id:
     *   [ingredient_id => ['substitute_id' => int, 'shortage' => float, 'substitute_quantity' => float]]
     * The available part of the original ingredient is still used; only the
     * shortage is replaced by the substitute.
     */
    public function recordSale(int $dishId, int $quantity, int $recordedBy, ?string $notes = null, array $substitutions = []): Sale
    {
        $dish = Dish::with('recipeIngredients.ingredient.batches')->findOrFail($dishId);

        if ($dish->recipeIngredients->isEmpty()) {
            throw new RuntimeException("Dish '{$dish->name}' does not have any recipe ingredients defined.");
        }

        $this->assertStockAvailable($dish, $quantity, $substitutions);

        return DB::transaction(function () use ($dish, $quantity, $recordedBy, $notes, $substitutions) {
            $sale = Sale::create([
                'dish_id'      => $dish->id,
                'quantity'     => $quantity,
                'unit_price'   => $dish->price,
                'total_amount' => (float) $dish->price * $quantity,
                'recorded_by'  => $recordedBy,
                'notes'        => $notes,
            ]);

            foreach ($dish->recipeIngredients as $recipeItem) {
                $ingredient = $recipeItem->ingredient;
                $needed = (float) $recipeItem->quantity * $quantity;
                $swap = $substitutions[$ingredient->id] ?? null;

                // With a substitution, only the part of the original we actually have is used.
                $fromOriginal = $swap ? round($needed - (float) $swap['shortage'], 2) : $needed;

                if ($fromOriginal > 0) {
                    $this->deduct($sale, $ingredient, $fromOriginal, 'sale', $recordedBy);
                }

                if ($swap) {
                    $substitute = Ingredient::findOrFail($swap['substitute_id']);
                    $this->deduct(
                        $sale,
                        $substitute,
                        (float) $swap['substitute_quantity'],
                        'substitution',
                        $recordedBy,
                        "Substitute for {$ingredient->name}"
                    );
                }
            }

            return $sale->load(['dish', 'deductions.ingredient']);
        });
    }

    /**
     * Get recent sales with dish and recorder.
     */
    public function getRecentSales(int $limit = 10)
    {
        return Sale::with(['dish', 'recorder', 'deductions.ingredient'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function assertStockAvailable(Dish $dish, int $quantity, array $substitutions): void
    {
        $availability = $dish->checkStockAvailability($quantity);
        $problems = [];

        foreach ($availability['shortages'] as $s) {
            $swap = $substitutions[$s['ingredient_id']] ?? null;
            // A substitution only covers the shortage it was approved for.
            if ($swap && (float) $swap['shortage'] + 0.001 >= (float) $s['shortage']) {
                continue;
            }
            $problems[] = "{$s['ingredient']}: needed {$s['needed']} {$s['unit']}, available {$s['available']} {$s['unit']} (shortage: {$s['shortage']} {$s['unit']})";
        }

        foreach ($substitutions as $swap) {
            $substitute = Ingredient::find($swap['substitute_id']);
            if (!$substitute || $substitute->usable_stock < (float) $swap['substitute_quantity']) {
                $name = $substitute->name ?? 'substitute';
                $problems[] = "{$name}: not enough usable stock to cover the substitution";
            }
        }

        if ($problems) {
            throw new RuntimeException('Sale rejected due to insufficient usable stock: ' . implode('; ', $problems));
        }
    }

    private function deduct(Sale $sale, Ingredient $ingredient, float $qty, string $type, int $userId, ?string $notes = null): void
    {
        SaleDeduction::create([
            'sale_id'           => $sale->id,
            'ingredient_id'     => $ingredient->id,
            'quantity_deducted' => $qty,
        ]);

        $this->movements->deductFifo($ingredient, $qty, $type, $sale, $userId, $notes);
    }
}
