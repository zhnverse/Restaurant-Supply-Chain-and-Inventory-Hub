<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\IngredientSubstitution;
use App\Models\SubstitutionRequest;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F18: Ingredient substitution during shortages.
 *
 * Managers configure approved alternatives with a conversion ratio. When a
 * sale is short of an ingredient, staff raise a request; the plan covers each
 * shortage with an active substitute that has enough usable stock. The sale
 * is only recorded, and stock only deducted, when a manager approves.
 */
class SubstitutionService
{
    public function __construct(private SaleService $sales) {}

    public function saveRule(array $data): IngredientSubstitution
    {
        if ((int) $data['ingredient_id'] === (int) $data['substitute_ingredient_id']) {
            throw new RuntimeException('An ingredient cannot be a substitute for itself.');
        }

        return IngredientSubstitution::updateOrCreate(
            [
                'ingredient_id'            => $data['ingredient_id'],
                'substitute_ingredient_id' => $data['substitute_ingredient_id'],
            ],
            [
                'conversion_ratio' => $data['conversion_ratio'],
                'notes'            => $data['notes'] ?? null,
                'is_active'        => true,
            ]
        );
    }

    public function toggleRule(IngredientSubstitution $rule): IngredientSubstitution
    {
        $rule->update(['is_active' => !$rule->is_active]);

        return $rule;
    }

    /**
     * Work out how the shortages of a sale could be covered.
     * Returns one line per short ingredient. A line has 'rule' = null when no
     * active substitute has enough stock.
     */
    public function plan(Dish $dish, int $quantity): array
    {
        $dish->loadMissing('recipeIngredients.ingredient.batches');
        $availability = $dish->checkStockAvailability($quantity);
        $lines = [];

        foreach ($availability['shortages'] as $shortage) {
            $line = $shortage + ['rule' => null, 'substitute_quantity' => null];

            $rules = IngredientSubstitution::with('substitute.batches')
                ->where('ingredient_id', $shortage['ingredient_id'])
                ->where('is_active', true)
                ->get();

            foreach ($rules as $rule) {
                $needed = round((float) $shortage['shortage'] * (float) $rule->conversion_ratio, 2);
                if ($rule->substitute->usable_stock >= $needed) {
                    $line['rule'] = $rule;
                    $line['substitute_quantity'] = $needed;
                    break;
                }
            }

            $lines[] = $line;
        }

        return $lines;
    }

    public function requestForSale(int $dishId, int $quantity, int $userId): SubstitutionRequest
    {
        $dish = Dish::findOrFail($dishId);
        $plan = $this->plan($dish, $quantity);

        if (!$plan) {
            throw new RuntimeException('There is enough stock for this sale. Record it normally instead.');
        }

        $uncovered = array_filter($plan, fn ($line) => $line['rule'] === null);
        if ($uncovered) {
            $names = implode(', ', array_column($uncovered, 'ingredient'));
            throw new RuntimeException("No approved substitute with enough stock for: {$names}.");
        }

        return DB::transaction(function () use ($dish, $quantity, $userId, $plan) {
            $request = SubstitutionRequest::create([
                'dish_id'       => $dish->id,
                'dish_quantity' => $quantity,
                'status'        => 'pending',
                'requested_by'  => $userId,
            ]);

            foreach ($plan as $line) {
                $request->items()->create([
                    'ingredient_substitution_id' => $line['rule']->id,
                    'ingredient_id'              => $line['ingredient_id'],
                    'substitute_ingredient_id'   => $line['rule']->substitute_ingredient_id,
                    'shortage_quantity'          => $line['shortage'],
                    'substitute_quantity'        => $line['substitute_quantity'],
                ]);
            }

            return $request->load('items');
        });
    }

    /**
     * Approve: record the sale with the substitutes. SaleService re-checks
     * stock, so a request that became stale since it was raised is refused.
     */
    public function approve(SubstitutionRequest $request, int $managerId, ?string $notes = null): SubstitutionRequest
    {
        if (!$request->isPending()) {
            throw new RuntimeException('Only pending substitution requests can be approved.');
        }

        return DB::transaction(function () use ($request, $managerId, $notes) {
            $swaps = [];
            foreach ($request->items as $item) {
                $swaps[$item->ingredient_id] = [
                    'substitute_id'       => $item->substitute_ingredient_id,
                    'shortage'            => (float) $item->shortage_quantity,
                    'substitute_quantity' => (float) $item->substitute_quantity,
                ];
            }

            $sale = $this->sales->recordSale(
                $request->dish_id,
                $request->dish_quantity,
                $managerId,
                "Recorded with approved substitution request #{$request->id}",
                $swaps
            );

            $request->update([
                'status'        => 'approved',
                'decided_by'    => $managerId,
                'decided_at'    => now(),
                'manager_notes' => $notes,
                'sale_id'       => $sale->id,
            ]);

            return $request;
        });
    }

    public function reject(SubstitutionRequest $request, int $managerId, ?string $notes = null): SubstitutionRequest
    {
        if (!$request->isPending()) {
            throw new RuntimeException('Only pending substitution requests can be rejected.');
        }

        $request->update([
            'status'        => 'rejected',
            'decided_by'    => $managerId,
            'decided_at'    => now(),
            'manager_notes' => $notes,
        ]);

        return $request;
    }
}
