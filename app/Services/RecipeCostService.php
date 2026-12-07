<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * F13: Recipe cost and margin analysis.
 * Ingredient cost per dish = sum(recipe quantity x current cost per unit).
 * Gross margin % = (price - cost) / price. Dishes under the manager-defined
 * target are flagged.
 */
class RecipeCostService
{
    public const TARGET_KEY = 'margin_target_percent';

    public function target(): float
    {
        return (float) Setting::get(self::TARGET_KEY, '20');
    }

    public function setTarget(float $percent): void
    {
        Setting::put(self::TARGET_KEY, (string) round($percent, 1));
    }

    public function analyse(): Collection
    {
        $target = $this->target();

        return Dish::with('recipeIngredients.ingredient')->orderBy('name')->get()->map(function (Dish $dish) use ($target) {
            $cost = round($dish->recipeIngredients->sum(
                fn ($ri) => (float) $ri->quantity * (float) $ri->ingredient->cost_per_unit
            ), 2);
            $price = (float) $dish->price;
            $marginPct = $price > 0 ? round(100 * ($price - $cost) / $price, 1) : 0.0;

            return [
                'dish'         => $dish,
                'cost'         => $cost,
                'margin'       => round($price - $cost, 2),
                'margin_pct'   => $marginPct,
                'below_target' => $marginPct < $target,
            ];
        });
    }
}
