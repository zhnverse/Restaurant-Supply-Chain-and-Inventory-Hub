<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Services\StockMovementService;
use Illuminate\Http\Request;

/**
 * F20: Inventory movement traceability.
 */
class StockTraceabilityController extends Controller
{
    public function __construct(private StockMovementService $movements) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'ingredient_id' => 'nullable|exists:ingredients,id',
            'batch_id'      => 'nullable|exists:ingredient_batches,id',
            'from'          => 'nullable|date',
            'to'            => 'nullable|date|after_or_equal:from',
        ]);

        $ingredients = Ingredient::orderBy('name')->get();
        $ingredient = isset($filters['ingredient_id'])
            ? $ingredients->firstWhere('id', (int) $filters['ingredient_id'])
            : $ingredients->first();

        $history = null;
        $batches = collect();
        if ($ingredient) {
            $batches = $this->movements->batchesFor($ingredient->id);
            // ignore a batch that belongs to another ingredient
            $batchId = $batches->contains('id', (int) ($filters['batch_id'] ?? 0)) ? (int) $filters['batch_id'] : null;
            $history = $this->movements->history($ingredient->id, $batchId, $filters['from'] ?? null, $filters['to'] ?? null);
        }

        return view('inventory.traceability', [
            'ingredients' => $ingredients,
            'ingredient'  => $ingredient,
            'batches'     => $batches,
            'history'     => $history,
            'filters'     => $filters,
        ]);
    }
}
