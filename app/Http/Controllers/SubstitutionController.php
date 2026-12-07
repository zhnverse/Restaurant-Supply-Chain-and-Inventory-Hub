<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\IngredientSubstitution;
use App\Models\SubstitutionRequest;
use App\Services\SubstitutionService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * F18: Ingredient substitution during shortages.
 */
class SubstitutionController extends Controller
{
    public function __construct(private SubstitutionService $service) {}

    public function index(Request $request)
    {
        $plan = null;
        $planDish = null;
        if ($request->filled(['dish_id', 'quantity'])) {
            $input = $request->validate([
                'dish_id'  => 'required|exists:dishes,id',
                'quantity' => 'required|integer|min:1|max:100',
            ]);
            $planDish = Dish::findOrFail($input['dish_id']);
            $plan = $this->service->plan($planDish, (int) $input['quantity']);
        }

        return view('substitutions.index', [
            'rules'       => IngredientSubstitution::with('ingredient', 'substitute')->orderBy('ingredient_id')->get(),
            'requests'    => SubstitutionRequest::with('dish', 'items.ingredient', 'items.substitute', 'requester', 'decider')->latest()->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'dishes'      => Dish::where('is_active', true)->orderBy('name')->get(),
            'plan'        => $plan,
            'planDish'    => $planDish,
        ]);
    }

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'ingredient_id'            => 'required|exists:ingredients,id',
            'substitute_ingredient_id' => 'required|exists:ingredients,id|different:ingredient_id',
            'conversion_ratio'         => 'required|numeric|min:0.01|max:100',
            'notes'                    => 'nullable|string|max:255',
        ]);

        try {
            $this->service->saveRule($data);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['rule' => $e->getMessage()]);
        }

        return back()->with('success', 'Substitution rule saved.');
    }

    public function toggleRule(IngredientSubstitution $rule)
    {
        $this->service->toggleRule($rule);

        return back()->with('success', 'Substitution rule ' . ($rule->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'dish_id'  => 'required|exists:dishes,id',
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        try {
            $sr = $this->service->requestForSale((int) $data['dish_id'], (int) $data['quantity'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['request' => $e->getMessage()]);
        }

        return redirect()->route('substitutions.index')
            ->with('success', "Substitution request #{$sr->id} sent for manager approval.");
    }

    public function approve(Request $request, SubstitutionRequest $substitutionRequest)
    {
        $data = $request->validate(['manager_notes' => 'nullable|string|max:255']);

        try {
            $this->service->approve($substitutionRequest, $request->user()->id, $data['manager_notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['approve' => $e->getMessage()]);
        }

        return back()->with('success', "Request #{$substitutionRequest->id} approved. Sale recorded and substitutes deducted.");
    }

    public function reject(Request $request, SubstitutionRequest $substitutionRequest)
    {
        $data = $request->validate(['manager_notes' => 'required|string|max:255']);

        try {
            $this->service->reject($substitutionRequest, $request->user()->id, $data['manager_notes']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['reject' => $e->getMessage()]);
        }

        return back()->with('success', "Request #{$substitutionRequest->id} rejected. No stock was changed.");
    }
}
