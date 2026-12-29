<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use App\Models\WasteReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F6 — Waste reporting and approval: stock is checked again when the manager approves. */
class WasteApprovalTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    /** Staff reports $quantity of milk (10 in stock, one batch) as spoiled from that batch. */
    private function reportMilk(float $quantity): array
    {
        $staff = $this->user('staff');
        $milk = $this->ingredient('Milk', 10, 90);
        $batch = $milk->batches()->sole();

        $this->actingAs($staff)->post(route('waste-reports.store'), [
            'ingredient_id' => $milk->id, 'batch_id' => $batch->id,
            'quantity' => $quantity, 'reason' => 'spoiled',
        ])->assertSessionHasNoErrors();

        return [$milk, $batch, WasteReport::sole()];
    }

    public function test_approval_is_refused_when_the_batch_was_used_up_after_reporting(): void
    {
        [$milk, $batch, $report] = $this->reportMilk(4);

        // 8 of the 10 are sold before the manager looks at the report; 2 remain.
        $dish = $this->dish('Milkshake', [$milk->id => 1]);
        $this->actingAs($this->user('staff'))
            ->post(route('sales.store'), ['dish_id' => $dish->id, 'quantity' => 8])
            ->assertSessionHasNoErrors();
        $this->assertEquals(2.0, (float) $batch->fresh()->remaining_quantity);

        $this->actingAs($this->user('manager'))
            ->post(route('waste-reports.approve', $report->id))
            ->assertSessionHasErrors('error');

        // Nothing changed: the report waits, stock and batch stay at 2, no waste movement logged.
        $this->assertSame('pending', $report->fresh()->status);
        $this->assertEquals(2.0, (float) $milk->fresh()->current_stock);
        $this->assertEquals(2.0, (float) $batch->fresh()->remaining_quantity);
        $this->assertSame(0, StockMovement::where('type', 'waste')->count());
    }

    public function test_approval_is_refused_when_stock_without_a_batch_ran_out(): void
    {
        $staff = $this->user('staff');
        $oil = $this->ingredient('Oil', 0);
        $oil->update(['current_stock' => 5]); // stock held outside any batch

        $this->actingAs($staff)->post(route('waste-reports.store'), [
            'ingredient_id' => $oil->id, 'quantity' => 3, 'reason' => 'contaminated',
        ])->assertSessionHasNoErrors();
        $report = WasteReport::sole();

        $oil->update(['current_stock' => 1]); // stock dropped before approval

        $this->actingAs($this->user('manager'))
            ->post(route('waste-reports.approve', $report->id))
            ->assertSessionHasErrors('error');

        $this->assertSame('pending', $report->fresh()->status);
        $this->assertEquals(1.0, (float) $oil->fresh()->current_stock);
    }

    public function test_approved_quantity_matches_the_logged_movement(): void
    {
        [$milk, $batch, $report] = $this->reportMilk(4);

        $this->actingAs($this->user('manager'))
            ->post(route('waste-reports.approve', $report->id))
            ->assertSessionHasNoErrors();

        $movement = StockMovement::where('type', 'waste')->sole();
        $this->assertEquals(-4.0, (float) $movement->quantity);
        $this->assertSame($batch->id, $movement->batch_id);
        $this->assertEquals(6.0, (float) $milk->fresh()->current_stock);
        $this->assertEquals(6.0, (float) $batch->fresh()->remaining_quantity);
    }

    public function test_a_report_cannot_be_approved_twice(): void
    {
        [$milk, , $report] = $this->reportMilk(4);
        $manager = $this->user('manager');

        $this->actingAs($manager)->post(route('waste-reports.approve', $report->id))->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('waste-reports.approve', $report->id))->assertSessionHasErrors('error');

        $this->assertEquals(6.0, (float) $milk->fresh()->current_stock, 'stock is reduced only once');
        $this->assertSame(1, StockMovement::where('type', 'waste')->count());
    }

    public function test_the_approving_manager_is_recorded(): void
    {
        [, , $report] = $this->reportMilk(1);
        $manager = $this->user('manager');

        $this->actingAs($manager)->post(route('waste-reports.approve', $report->id), ['manager_notes' => 'Fridge failure'])
            ->assertSessionHasNoErrors();

        $report->refresh();
        $this->assertSame($manager->id, $report->approved_by);
        $this->assertSame('Fridge failure', $report->manager_notes);
    }
}
