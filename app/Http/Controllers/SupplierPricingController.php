<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\SupplierProduct;
use App\Services\SupplierPricingService;
use Illuminate\Http\Request;
use RuntimeException;

/** F11: Supplier volume-based pricing. */
class SupplierPricingController extends Controller
{
    public function __construct(private SupplierPricingService $service) {}

    public function index()
    {
        return view('supplier.pricing', [
            'products'    => SupplierProduct::with('ingredient', 'tiers')->orderBy('supplier')->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier'                 => 'required|string|max:255',
            'ingredient_id'            => 'required|exists:ingredients,id',
            'tiers'                    => 'required|array|min:1',
            'tiers.*.minimum_quantity' => 'nullable|numeric|min:0.01',
            'tiers.*.unit_price'       => 'nullable|numeric|min:0',
        ]);

        try {
            $this->service->saveTiers($data['supplier'], (int) $data['ingredient_id'], $data['tiers']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['tiers' => $e->getMessage()]);
        }

        return back()->with('success', 'Supplier price tiers saved.');
    }
}
