<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\IngredientBatch;
use App\Services\BatchExpiryService;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BatchController extends Controller
{
    public function index(Request $request, BatchExpiryService $expiry)
    {
        $status = $request->get('status');
        $window = $expiry->window($request->get('window')); // only 3, 7, 14 or 30 days
        $windows = BatchExpiryService::WINDOWS;

        $batches = $expiry->query($status, $window)->paginate(15)->withQueryString();

        $counts = $expiry->counts($window);
        $expiredCount = $counts['expired'];
        $criticalCount = $counts['critical'];
        $warningCount = $counts['warning'];

        $totals = $expiry->stockTotals();
        $totalRecordedStock = $totals['recorded'];
        $totalUsableStock = $totals['usable'];
        $totalExpiredQuantity = $totals['expired'];

        return view('batches.index', compact(
            'batches',
            'status',
            'window',
            'windows',
            'expiredCount',
            'criticalCount',
            'warningCount',
            'totalRecordedStock',
            'totalUsableStock',
            'totalExpiredQuantity'
        ));
    }

    public function create()
    {
        $ingredients = Ingredient::orderBy('name')->get();
        return view('batches.create', compact('ingredients'));
    }

    public function store(Request $request, StockMovementService $movements)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'batch_number'  => 'required|string|unique:ingredient_batches,batch_number|max:100',
            'quantity'      => 'required|numeric|min:0.01',
            'expiry_date'   => 'nullable|date',
            'cost_per_unit' => 'required|numeric|min:0',
            'supplier'      => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request, $movements) {
            $ingredient = Ingredient::findOrFail($request->ingredient_id);

            $batch = IngredientBatch::create([
                'ingredient_id'      => $ingredient->id,
                'batch_number'       => $request->batch_number,
                'quantity'           => $request->quantity,
                'remaining_quantity' => $request->quantity,
                'expiry_date'        => $request->expiry_date,
                'cost_per_unit'      => $request->cost_per_unit,
                'supplier'           => $request->supplier,
            ]);

            // Add batch quantity to ingredient stock and log it (F20)
            $movements->apply(
                $ingredient,
                (float) $request->quantity,
                'receipt',
                $batch,
                $batch->id,
                Auth::id(),
                'Batch registered manually'
            );
        });

        return redirect()->route('batches.index')
            ->with('success', "Batch '{$request->batch_number}' registered and stock updated.");
    }
}
