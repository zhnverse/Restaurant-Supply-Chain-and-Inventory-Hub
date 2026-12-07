<?php

namespace App\Services;

use App\Models\SupplierPriceTier;
use App\Models\SupplierProduct;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F11: Supplier volume-based pricing.
 * A supplier's offering has quantity tiers; the applicable price is the tier
 * with the highest minimum quantity not above the ordered quantity. The price
 * is copied onto the purchase-order line, so later catalogue changes do not
 * alter an approved order.
 */
class SupplierPricingService
{
    /** @param array<int, array{minimum_quantity: float, unit_price: float}> $tiers */
    public function saveTiers(string $supplier, int $ingredientId, array $tiers): SupplierProduct
    {
        $tiers = array_values(array_filter(
            $tiers,
            fn ($t) => isset($t['minimum_quantity'], $t['unit_price']) && $t['minimum_quantity'] !== '' && $t['unit_price'] !== ''
        ));
        if (!$tiers) {
            throw new RuntimeException('Enter at least one complete price tier.');
        }

        $minimums = array_map(fn ($t) => (float) $t['minimum_quantity'], $tiers);
        if (count($minimums) !== count(array_unique($minimums))) {
            throw new RuntimeException('Two tiers cannot start at the same quantity.');
        }

        return DB::transaction(function () use ($supplier, $ingredientId, $tiers) {
            $product = SupplierProduct::firstOrCreate(
                ['supplier' => $supplier, 'ingredient_id' => $ingredientId],
                ['active' => true]
            );
            $product->tiers()->delete();
            foreach ($tiers as $tier) {
                $product->tiers()->create([
                    'minimum_quantity' => $tier['minimum_quantity'],
                    'unit_price'       => $tier['unit_price'],
                ]);
            }

            return $product->load('tiers');
        });
    }

    /** Unit price for this quantity, or null when the supplier has no tier for it. */
    public function priceFor(string $supplier, int $ingredientId, float $quantity): ?float
    {
        $price = SupplierPriceTier::query()
            ->whereHas('product', fn ($q) => $q->where('supplier', $supplier)->where('ingredient_id', $ingredientId)->where('active', true))
            ->where('minimum_quantity', '<=', $quantity)
            ->orderByDesc('minimum_quantity')
            ->value('unit_price');

        return $price === null ? null : (float) $price;
    }
}
