<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F10 regression (status column CHECK constraint) and F9 movement logging. */
class OrderTrackingTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    public function test_order_moves_through_all_statuses_and_receipt_adds_accepted_only(): void
    {
        $manager = $this->user('manager');
        $tomato = $this->ingredient('Tomato', 0);
        $po = $this->approvedOrder($tomato, 20, 5);

        $this->deliverAndReceive($manager, $po, 15, 3, 2);

        $po->refresh();
        $this->assertSame('reconciled', $po->status);
        $this->assertNotNull($po->delivered_at);
        $this->assertEquals(15.0, (float) $tomato->fresh()->current_stock);
        $this->assertSame(1, StockMovement::where('ingredient_id', $tomato->id)->where('type', 'receipt')->count());
        $this->assertSame(
            ['accepted', 'packing', 'dispatched', 'delivered', 'reconciled'],
            $po->statusHistory()->pluck('to_status')->all()
        );
    }

    public function test_receipt_quantities_must_add_up_to_ordered(): void
    {
        $manager = $this->user('manager');
        $tomato = $this->ingredient('Tomato', 0);
        $po = $this->approvedOrder($tomato, 20, 5);
        foreach (['accepted', 'packing', 'dispatched', 'delivered'] as $status) {
            $this->actingAs($manager)->post(route('order-tracking.update', $po), ['status' => $status]);
        }
        $item = $po->items()->first();

        $this->actingAs($manager)->post(route('delivery-receipts.store', $po), [
            'lines' => [$item->id => ['accepted_quantity' => 18, 'damaged_quantity' => 0, 'missing_quantity' => 0]],
        ])->assertSessionHasErrors('receipt');

        $this->assertSame('delivered', $po->fresh()->status);
        $this->assertEquals(0.0, (float) $tomato->fresh()->current_stock);
    }

    public function test_receipt_requires_delivered_order(): void
    {
        $po = $this->approvedOrder($this->ingredient('Leek', 0), 5, 5);
        $item = $po->items()->first();

        $this->actingAs($this->user('staff'))->post(route('delivery-receipts.store', $po), [
            'lines' => [$item->id => ['accepted_quantity' => 5]],
        ])->assertSessionHasErrors('receipt');
    }

    public function test_skipping_a_status_is_rejected(): void
    {
        $po = $this->approvedOrder($this->ingredient('Onion', 0), 5, 5);

        $this->actingAs($this->user('manager'))
            ->post(route('order-tracking.update', $po), ['status' => 'dispatched'])
            ->assertSessionHasErrors('status');

        $this->assertSame('approved', $po->fresh()->status);
    }
}
