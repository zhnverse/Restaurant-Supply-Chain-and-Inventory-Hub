<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\IngredientBatch;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Sale;
use App\Models\StockReconciliation;
use App\Models\WasteReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F1, F3, F4, F5 */
class InventoryCoreTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_sale_rejected_when_stock_is_short_and_nothing_is_deducted(): void
    {
        $beef = $this->ingredient('Beef', 3);
        $bun = $this->ingredient('Bun', 10);
        $dish = $this->dish('Burger', [$beef->id => 2, $bun->id => 1]);

        $this->actingAs($this->user('staff'))
            ->post(route('sales.store'), ['dish_id' => $dish->id, 'quantity' => 2])
            ->assertSessionHasErrors('stock_error');

        $this->assertSame(0, Sale::count());
        $this->assertEquals(3.0, (float) $beef->fresh()->current_stock);
        $this->assertEquals(10.0, (float) $bun->fresh()->current_stock);
    }
    public function test_successful_sale_deducts_recipe_quantities_from_inventory(): void
    {
      $staff = $this->user('staff');

      $beef = $this->ingredient('Beef', 20);
      $bun = $this->ingredient('Bun', 10);

      $dish = $this->dish('Burger', [
        $beef->id => 2,
        $bun->id => 1,
        ], 250);

      $this->actingAs($staff)
          ->post(route('sales.store'), [
              'dish_id' => $dish->id,
              'quantity' => 3,
             ])
          ->assertSessionHasNoErrors()
          ->assertRedirect(route('sales.index'));

      $sale = Sale::sole();

      // Check the recorded sale
      $this->assertSame(3, (int) $sale->quantity);
      $this->assertEquals(750, (float) $sale->total_amount);

      // Check ingredient stock deduction
      $this->assertEquals(14, (float) $beef->fresh()->current_stock);
      $this->assertEquals(7, (float) $bun->fresh()->current_stock);

      // Check batch quantities
      $this->assertEquals(
         14,
         (float) $beef->batches()->sole()->remaining_quantity
         );

      $this->assertEquals(
          7,
          (float) $bun->batches()->sole()->remaining_quantity
         );

      // Check recorded deduction quantities
      $this->assertEquals(
          6,
          (float) $sale->deductions()
            ->where('ingredient_id', $beef->id)
            ->value('quantity_deducted')
         );

      $this->assertEquals(
         3,
         (float) $sale->deductions()
            ->where('ingredient_id', $bun->id)
            ->value('quantity_deducted')
         );
    }
    public function test_auto_reorder_drafts_to_target_and_does_not_duplicate(): void
    {
        $manager = $this->user('manager');
        $rice = $this->ingredient('Rice', 5, 80);
        $rice->update(['reorder_threshold' => 10, 'target_stock' => 30]);
        $this->ingredient('Salt', 50)->update(['reorder_threshold' => 10]);

        $this->actingAs($manager)->post(route('purchase-orders.auto-draft'));
        $this->actingAs($manager)->post(route('purchase-orders.auto-draft'));

        $this->assertSame(1, PurchaseOrder::count());
        $item = PurchaseOrder::first()->items()->sole();
        $this->assertSame($rice->id, $item->ingredient_id);
        $this->assertEquals(25.0, (float) $item->quantity);
    }

    public function test_manager_adjusts_and_approves_draft_and_rejection_needs_draft(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Oil', 0), 10, 100);
        $po->update(['status' => 'draft']);
        $item = $po->items()->first();

        $this->actingAs($manager)->post(route('purchase-orders.approve', $po->id), [
            'items' => [$item->id => ['quantity' => 4]],
            'manager_notes' => 'Smaller order this week',
            'expected_delivery_date' => now()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $po->refresh();
        $this->assertSame('approved', $po->status);
        $this->assertEquals(400.0, (float) $po->total_amount);
        $this->assertSame($manager->id, $po->approved_by);
        $this->assertNotNull($po->expected_delivery_date);

        $this->actingAs($manager)->post(route('purchase-orders.reject', $po->id), ['manager_notes' => 'x'])
            ->assertSessionHasErrors();
        $this->assertSame('approved', $po->fresh()->status);
    }

    public function test_approved_count_adjusts_stock_and_batches_rejected_count_does_not(): void
    {
        $manager = $this->user('manager');
        $flour = $this->ingredient('Flour', 20);
        $staff = $this->user('staff');

        $this->actingAs($staff)->post(route('stock-reconciliations.store'), [
            'items' => [$flour->id => ['physical_count' => 17, 'reason' => 'Spilled']],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $first = StockReconciliation::latest('id')->first();

        $this->actingAs($manager)->post(route('stock-reconciliations.approve', $first->id))->assertSessionHasNoErrors();
        $this->assertEquals(17.0, (float) $flour->fresh()->current_stock);
        $this->assertEquals(17.0, (float) $flour->batches()->sum('remaining_quantity'), 'batches follow the count');

        $this->actingAs($staff)->post(route('stock-reconciliations.store'), [
            'items' => [$flour->id => ['physical_count' => 5]],
        ]);
        $second = StockReconciliation::latest('id')->first();
        $this->actingAs($manager)->post(route('stock-reconciliations.reject', $second->id), ['manager_notes' => 'Recount'])
            ->assertSessionHasNoErrors();

        $this->assertEquals(17.0, (float) $flour->fresh()->current_stock);
    }

    public function test_waste_report_flow_and_validation(): void
    {
        $manager = $this->user('manager');
        $staff = $this->user('staff');
        $milk = $this->ingredient('Milk', 10, 90);
        $bread = $this->ingredient('Bread', 5);
        $batch = $milk->batches()->first();

        // more than in stock, or a batch of another ingredient
        $this->actingAs($staff)->post(route('waste-reports.store'), [
            'ingredient_id' => $milk->id, 'quantity' => 11, 'reason' => 'spoiled',
        ])->assertSessionHasErrors('quantity');
        $this->actingAs($staff)->post(route('waste-reports.store'), [
            'ingredient_id' => $milk->id, 'batch_id' => $bread->batches()->first()->id, 'quantity' => 1, 'reason' => 'spoiled',
        ])->assertSessionHasErrors('batch_id');

        $this->actingAs($staff)->post(route('waste-reports.store'), [
            'ingredient_id' => $milk->id, 'batch_id' => $batch->id, 'quantity' => 2, 'reason' => 'spoiled',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $report = WasteReport::sole();
        $this->assertEquals(180.0, (float) $report->estimated_loss);
        $this->assertEquals(10.0, (float) $milk->fresh()->current_stock, 'pending report changes nothing');

        $this->actingAs($staff)->post(route('waste-reports.approve', $report->id))->assertForbidden();
        $this->actingAs($manager)->post(route('waste-reports.approve', $report->id))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('approved', $report->fresh()->status);
        $this->assertEquals(8.0, (float) $milk->fresh()->current_stock);
        $this->assertEquals(8.0, (float) $batch->fresh()->remaining_quantity);
    }

    public function test_dish_recipe_is_saved(): void
    {
        $flour = $this->ingredient('Flour', 10);

        $this->actingAs($this->user('manager'))->post(route('dishes.store'), [
            'name' => 'Roti', 'price' => 20, 'recipes' => [['ingredient_id' => $flour->id, 'quantity' => 0.1]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertEquals(0.1, (float) Dish::where('name', 'Roti')->sole()->recipeIngredients()->sole()->quantity);
    }

    public function test_batch_registration_adds_stock_and_expired_stock_is_not_usable(): void
    {
        $staff = $this->user('staff');
        $egg = $this->ingredient('Egg', 0);

        $this->actingAs($staff)->post(route('batches.store'), [
            'ingredient_id' => $egg->id, 'batch_number' => 'EGG-1', 'quantity' => 30,
            'expiry_date' => now()->addDays(5)->toDateString(), 'cost_per_unit' => 12,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, StockMovement::where('batch_id', IngredientBatch::where('batch_number', 'EGG-1')->value('id'))->count());

        IngredientBatch::where('batch_number', 'EGG-1')->update(['expiry_date' => now()->subDay()->toDateString()]);
        $egg->refresh();
        $this->assertEquals(30.0, (float) $egg->current_stock);
        $this->assertEquals(0.0, $egg->usable_stock);

        $this->actingAs($staff)->get(route('batches.index', ['status' => 'expired']))->assertOk()->assertSee('EGG-1');
        $this->actingAs($staff)->get(route('batches.index', ['status' => 'warning', 'window' => 14]))->assertOk()->assertDontSee('EGG-1');
    }
}
