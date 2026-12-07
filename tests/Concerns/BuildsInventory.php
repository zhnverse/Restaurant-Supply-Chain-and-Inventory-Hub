<?php

namespace Tests\Concerns;

use App\Models\Dish;
use App\Models\GoodsReceiptItem;
use App\Models\Ingredient;
use App\Models\IngredientBatch;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\StockMovementService;

/** Small builders shared by the feature tests. */
trait BuildsInventory
{
    protected function user(string $role = 'staff'): User
    {
        return User::create([
            'name'     => ucfirst($role) . ' ' . uniqid(),
            'email'    => uniqid($role) . '@example.test',
            'password' => 'password',
            'role'     => $role,
        ]);
    }

    /** Ingredient with $stock held in one unexpired batch, logged as a receipt. */
    protected function ingredient(string $name, float $stock, float $cost = 10, string $unit = 'g'): Ingredient
    {
        $ingredient = Ingredient::create([
            'name' => $name, 'unit' => $unit, 'current_stock' => 0,
            'reorder_threshold' => 0, 'target_stock' => 100, 'cost_per_unit' => $cost,
        ]);

        if ($stock > 0) {
            $batch = IngredientBatch::create([
                'ingredient_id' => $ingredient->id, 'batch_number' => uniqid('B-'),
                'quantity' => $stock, 'remaining_quantity' => $stock,
                'expiry_date' => now()->addDays(30)->toDateString(), 'cost_per_unit' => $cost,
            ]);
            app(StockMovementService::class)->apply($ingredient, $stock, 'receipt', $batch, $batch->id);
        }

        return $ingredient->fresh();
    }

    /** @param array<int, float> $recipe ingredient_id => quantity per dish */
    protected function dish(string $name, array $recipe, float $price = 200): Dish
    {
        $dish = Dish::create(['name' => $name, 'price' => $price, 'is_active' => true]);
        foreach ($recipe as $ingredientId => $qty) {
            $dish->recipeIngredients()->create(['ingredient_id' => $ingredientId, 'quantity' => $qty]);
        }

        return $dish;
    }

    protected function approvedOrder(Ingredient $ingredient, float $qty, float $unitCost, string $supplier = 'Fresh Farms', ?string $expected = null): PurchaseOrder
    {
        $po = PurchaseOrder::create([
            'po_number' => uniqid('PO-'), 'supplier' => $supplier, 'status' => 'approved',
            'total_amount' => $qty * $unitCost, 'approved_at' => now(),
            'expected_delivery_date' => $expected,
        ]);
        $po->items()->create([
            'ingredient_id' => $ingredient->id, 'current_stock' => 0, 'reorder_threshold' => 0,
            'target_stock' => 0, 'quantity' => $qty, 'unit_cost' => $unitCost, 'total_cost' => $qty * $unitCost,
        ]);

        return $po;
    }

    /** Walks an approved order through F10 to delivered, then records a F9 receipt over HTTP. */
    protected function deliverAndReceive(User $manager, PurchaseOrder $po, float $accepted, float $damaged = 0, float $missing = 0): GoodsReceiptItem
    {
        foreach (['accepted', 'packing', 'dispatched', 'delivered'] as $status) {
            $this->actingAs($manager)
                ->post(route('order-tracking.update', $po), ['status' => $status])
                ->assertSessionHasNoErrors();
        }

        $item = $po->items()->first();
        $this->actingAs($manager)->post(route('delivery-receipts.store', $po), [
            'lines' => [$item->id => [
                'accepted_quantity' => $accepted,
                'damaged_quantity' => $damaged,
                'missing_quantity' => $missing,
            ]],
        ])->assertSessionHasNoErrors();

        return GoodsReceiptItem::where('purchase_order_item_id', $item->id)->latest('id')->firstOrFail();
    }
}
