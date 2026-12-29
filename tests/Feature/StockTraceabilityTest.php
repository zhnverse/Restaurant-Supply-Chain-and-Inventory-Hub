<?php

namespace Tests\Feature;

use App\Models\IngredientBatch;
use App\Models\StockMovement;
use App\Models\WasteReport;
use App\Services\SaleService;
use App\Services\StockMovementService;
use App\Services\WasteReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F20 + the F1 / F6 hooks that feed it. */
class StockTraceabilityTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_sale_and_waste_are_logged_and_history_reconciles(): void
    {
        $user = $this->user('manager');
        $flour = $this->ingredient('Flour', 100);
        $dish = $this->dish('Naan', [$flour->id => 10]);

        app(SaleService::class)->recordSale($dish->id, 3, $user->id);

        $report = WasteReport::create([
            'ingredient_id' => $flour->id, 'reported_by' => $user->id, 'quantity' => 5,
            'reason' => 'spoiled', 'estimated_loss' => 50, 'status' => 'pending',
        ]);
        app(WasteReportService::class)->approve($report, $user->id);

        $flour->refresh();
        $this->assertEquals(65.0, (float) $flour->current_stock);

        $history = app(StockMovementService::class)->history($flour->id);
        $this->assertSame(['receipt', 'sale', 'waste'], $history['movements']->pluck('type')->all());
        $this->assertEquals(100.0, $history['total_in']);
        $this->assertEquals(-35.0, $history['total_out']);
        $this->assertEquals((float) $flour->current_stock, $history['closing']);
    }

    public function test_opening_balance_is_the_sum_before_the_period(): void
    {
        $user = $this->user('manager');
        $oil = $this->ingredient('Oil', 50);
        StockMovement::query()->update(['created_at' => now()->subDays(10)]);

        $dish = $this->dish('Fries', [$oil->id => 5]);
        app(SaleService::class)->recordSale($dish->id, 2, $user->id);

        $history = app(StockMovementService::class)->history($oil->id, null, now()->subDay()->toDateString());

        $this->assertEquals(50.0, $history['opening']);
        $this->assertCount(1, $history['movements']);
        $this->assertEquals(40.0, $history['closing']);
    }

    public function test_sales_never_consume_expired_batches(): void
    {
        $user = $this->user('manager');
        $milk = $this->ingredient('Milk', 20);
        $expired = IngredientBatch::create([
            'ingredient_id' => $milk->id, 'batch_number' => 'OLD-1', 'quantity' => 30,
            'remaining_quantity' => 30, 'expiry_date' => now()->subDays(2)->toDateString(),
        ]);
        app(StockMovementService::class)->apply($milk, 30, 'receipt', $expired, $expired->id);

        $dish = $this->dish('Tea', [$milk->id => 10]);
        app(SaleService::class)->recordSale($dish->id, 2, $user->id);

        $this->assertEquals(30.0, (float) $expired->fresh()->remaining_quantity);
        $this->assertEquals(30.0, (float) $milk->fresh()->current_stock);
    }

    public function test_batch_filter_shows_only_that_batch(): void
    {
        $rice = $this->ingredient('Rice', 40);
        $batch = $rice->batches()->first();

        $history = app(StockMovementService::class)->history($rice->id, $batch->id);

        $this->assertCount(1, $history['movements']);
        $this->assertEquals(40.0, $history['closing']);
    }

    
    public function test_date_range_filter_calculates_opening_and_closing_balances(): void
    {
        $user = $this->user('manager');
        $oil = $this->ingredient('Oil', 50);
    
        // Move the original stock entry 10 days into the past.
        StockMovement::query()
            ->where('ingredient_id', $oil->id)
            ->update(['created_at' => now()->subDays(10)]);
    
        $service = app(StockMovementService::class);
    
        // Add 20 units of stock 5 days ago.
        $receipt = $service->apply(
            $oil, 20, 'receipt', null, null, $user->id
        );
    
        $receipt->created_at = now()->subDays(5);
        $receipt->save();
    
        // Remove 5 units of stock 2 days ago.
        $adjustment = $service->apply(
            $oil, -5, 'adjustment', null, null, $user->id
        );
    
        $adjustment->created_at = now()->subDays(2);
        $adjustment->save();
    
        // Show only movements from 3 days ago until yesterday.
        $history = $service->history(
            $oil->id,
            null,
            now()->subDays(3)->toDateString(),
            now()->subDay()->toDateString()
        );
    
        $this->assertEquals(70.0, $history['opening']);
        $this->assertCount(1, $history['movements']);
        $this->assertEquals(-5.0, $history['movements']->first()->quantity);
        $this->assertEquals(65.0, $history['movements']->first()->running_balance);
        $this->assertEquals(65.0, $history['closing']);
        $this->assertEquals(-5.0, $history['total_out']);
    }
}
