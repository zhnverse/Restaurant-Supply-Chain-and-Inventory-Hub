<?php

namespace Tests\Feature;

use App\Models\ProcurementRequest;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\RecurringOrderSchedule;
use App\Services\SupplierPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F7, F8, F11 */
class ProcurementTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_quotations_are_compared_and_only_one_is_awarded(): void
    {
        $manager = $this->user('manager');
        $this->actingAs($manager)->post(route('procurement-requests.store'), ['title' => 'Weekly vegetables'])
            ->assertSessionHasNoErrors();
        $request = ProcurementRequest::sole();

        foreach ([['Agro', 5000, 5], ['Fresh', 4500, 7], ['Green', 4800, 2]] as [$supplier, $total, $days]) {
            $this->actingAs($manager)->post(route('quotations.store'), [
                'procurement_request_id' => $request->id, 'supplier' => $supplier,
                'total_amount' => $total, 'delivery_date' => now()->addDays($days)->toDateString(),
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($manager)->get(route('quotations.index'))
            ->assertOk()->assertSeeInOrder(['Fresh', 'Lowest', 'Green', 'Earliest']);

        $green = Quotation::where('supplier', 'Green')->sole();
        $this->actingAs($manager)->post(route('quotations.award', $green))->assertSessionHasNoErrors();

        $this->assertSame('awarded', $green->fresh()->status);
        $this->assertSame(2, Quotation::where('status', 'not_awarded')->count());
        $this->assertSame('awarded', $request->fresh()->status);

        // closed: no new quotations, no second award
        $this->actingAs($manager)->post(route('quotations.store'), [
            'procurement_request_id' => $request->id, 'supplier' => 'Late', 'total_amount' => 1,
            'delivery_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('quotation');
        $this->actingAs($manager)->post(route('quotations.award', Quotation::where('supplier', 'Agro')->sole()))
            ->assertSessionHasErrors('quotation');
    }

    public function test_staff_cannot_award(): void
    {
        $request = ProcurementRequest::create(['title' => 'X', 'status' => 'open']);
        $quote = $request->quotations()->create(['supplier' => 'A', 'total_amount' => 10, 'status' => 'submitted']);

        $this->actingAs($this->user('staff'))->post(route('quotations.award', $quote))->assertForbidden();
    }

    public function test_due_schedule_creates_one_draft_and_moves_to_next_date(): void
    {
        $manager = $this->user('manager');
        $milk = $this->ingredient('Milk', 0, 90);

        $this->actingAs($manager)->post(route('recurring-orders.store'), [
            'supplier' => 'Dairy Co', 'frequency' => 'weekly', 'next_run_at' => today()->toDateString(),
            'items' => [['ingredient_id' => $milk->id, 'quantity' => 12], ['ingredient_id' => '', 'quantity' => '']],
        ])->assertSessionHasNoErrors();
        $schedule = RecurringOrderSchedule::sole();

        $this->actingAs($manager)->post(route('recurring-orders.run'));
        $this->actingAs($manager)->post(route('recurring-orders.run'));
        $this->artisan('orders:generate-recurring')->assertSuccessful();

        $this->assertSame(1, PurchaseOrder::count(), 'running again on the same day does not duplicate');
        $po = PurchaseOrder::sole();
        $this->assertSame('draft', $po->status);
        $this->assertEquals(1080.0, (float) $po->total_amount);
        $this->assertSame(today()->addWeek()->toDateString(), $schedule->fresh()->next_run_at->toDateString());
    }

    public function test_schedule_can_be_paused_and_modified(): void
    {
        $manager = $this->user('manager');
        $milk = $this->ingredient('Milk', 0);
        $schedule = RecurringOrderSchedule::create([
            'supplier' => 'Dairy Co', 'frequency' => 'weekly', 'next_run_at' => today(),
            'items' => [['ingredient_id' => $milk->id, 'quantity' => 5]], 'is_active' => true,
        ]);

        $this->actingAs($manager)->post(route('recurring-orders.toggle', $schedule));
        $this->actingAs($manager)->post(route('recurring-orders.run'));
        $this->assertSame(0, PurchaseOrder::count(), 'paused schedules are skipped');

        $this->actingAs($manager)->put(route('recurring-orders.update', $schedule), [
            'supplier' => 'Dairy Co', 'frequency' => 'monthly', 'next_run_at' => today()->addDays(3)->toDateString(),
            'items' => [['ingredient_id' => $milk->id, 'quantity' => 8]],
        ])->assertSessionHasNoErrors();

        $schedule->refresh();
        $this->assertSame('monthly', $schedule->frequency);
        $this->assertEquals(8, $schedule->items[0]['quantity']);
    }

    public function test_tier_price_is_selected_and_kept_on_the_order(): void
    {
        $manager = $this->user('manager');
        $onion = $this->ingredient('Onion', 0, 60);

        $this->actingAs($manager)->post(route('supplier-pricing.store'), [
            'supplier' => 'Agro', 'ingredient_id' => $onion->id,
            'tiers' => [
                ['minimum_quantity' => 1, 'unit_price' => 50],
                ['minimum_quantity' => 10, 'unit_price' => 45],
                ['minimum_quantity' => 50, 'unit_price' => 40],
            ],
        ])->assertSessionHasNoErrors();

        $pricing = app(SupplierPricingService::class);
        $this->assertEquals(50.0, $pricing->priceFor('Agro', $onion->id, 5));
        $this->assertEquals(45.0, $pricing->priceFor('Agro', $onion->id, 49));
        $this->assertEquals(40.0, $pricing->priceFor('Agro', $onion->id, 50));
        $this->assertNull($pricing->priceFor('Other', $onion->id, 50));

        $this->actingAs($manager)->post(route('purchase-orders.store'), [
            'supplier' => 'Agro', 'items' => [['ingredient_id' => $onion->id, 'quantity' => 20, 'unit_cost' => 60]],
        ]);
        $item = PurchaseOrder::sole()->items()->sole();
        $this->assertEquals(45.0, (float) $item->unit_cost);

        // catalogue changes later; the order keeps its agreed price
        $this->actingAs($manager)->post(route('supplier-pricing.store'), [
            'supplier' => 'Agro', 'ingredient_id' => $onion->id, 'tiers' => [['minimum_quantity' => 1, 'unit_price' => 70]],
        ]);
        $this->assertEquals(45.0, (float) $item->fresh()->unit_cost);
    }

    public function test_duplicate_tier_minimums_are_refused(): void
    {
        $onion = $this->ingredient('Onion', 0);

        $this->actingAs($this->user('manager'))->post(route('supplier-pricing.store'), [
            'supplier' => 'Agro', 'ingredient_id' => $onion->id,
            'tiers' => [['minimum_quantity' => 10, 'unit_price' => 5], ['minimum_quantity' => 10, 'unit_price' => 4]],
        ])->assertSessionHasErrors('tiers');
    }
}
