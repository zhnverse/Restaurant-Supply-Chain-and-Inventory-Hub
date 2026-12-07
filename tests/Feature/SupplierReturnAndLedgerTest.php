<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use App\Models\SupplierInvoice;
use App\Models\SupplierLedgerEntry;
use App\Models\SupplierReturn;
use App\Services\SupplierLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F17 returns + F16 ledger. */
class SupplierReturnAndLedgerTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    private function invoice(int $poId, float $total, string $status = 'matched', string $number = 'INV-1'): SupplierInvoice
    {
        return SupplierInvoice::create([
            'purchase_order_id' => $poId, 'invoice_number' => $number, 'supplier' => 'Fresh Farms',
            'invoice_date' => now()->toDateString(), 'total_amount' => $total, 'match_status' => $status,
        ]);
    }

    public function test_full_return_flow_deducts_stock_once_and_credits_ledger(): void
    {
        $manager = $this->user('manager');
        $staff = $this->user('staff');
        $chicken = $this->ingredient('Chicken', 0, 300, 'kg');
        $po = $this->approvedOrder($chicken, 10, 300);
        $line = $this->deliverAndReceive($manager, $po, 10);

        $this->actingAs($manager)->post(route('ledger.invoices.post', $this->invoice($po->id, 3000)))->assertSessionHasNoErrors();

        $this->actingAs($staff)->post(route('returns.store'), [
            'goods_receipt_item_id' => $line->id, 'quantity' => 4, 'reason' => 'Bad smell',
        ])->assertSessionHasNoErrors();
        $return = SupplierReturn::firstOrFail();

        $this->actingAs($manager)->post(route('returns.approve', $return))->assertSessionHasNoErrors();
        $this->assertEquals(10.0, (float) $chicken->fresh()->current_stock, 'approval alone does not move stock');

        $this->actingAs($staff)->post(route('returns.dispatch', $return))->assertSessionHasNoErrors();
        $this->assertEquals(6.0, (float) $chicken->fresh()->current_stock);

        // dispatching again is refused, so stock cannot leave twice
        $this->actingAs($staff)->post(route('returns.dispatch', $return))->assertSessionHasErrors('return');
        $this->assertEquals(6.0, (float) $chicken->fresh()->current_stock);

        $this->actingAs($manager)->post(route('returns.credit', $return), [
            'credit_amount' => 1200, 'credit_reference' => 'CN-77',
        ])->assertSessionHasNoErrors();

        $this->assertSame('credited', $return->fresh()->status);
        $this->assertEquals(6.0, (float) $chicken->fresh()->current_stock, 'credit does not touch stock');
        $this->assertSame(1, StockMovement::where('type', 'return')->count());
        $this->assertEquals(1800.0, app(SupplierLedgerService::class)->outstanding('Fresh Farms'));

        // a second credit for the same return is refused
        $this->actingAs($manager)->post(route('returns.credit', $return), [
            'credit_amount' => 1200, 'credit_reference' => 'CN-78',
        ])->assertSessionHasErrors('return');
        $this->assertSame(1, SupplierLedgerEntry::where('entry_type', 'credit')->count());

        // pages render with this data
        $this->actingAs($manager)->get(route('returns.index'))->assertOk()->assertSee('CN-77');
        $this->actingAs($manager)->get(route('ledger.index', ['supplier' => 'Fresh Farms']))->assertOk()->assertSee('1,800.00');
        $this->actingAs($manager)->get(route('analytics.suppliers'))->assertOk()->assertSee('Fresh Farms');
        $this->actingAs($manager)->get(route('inventory.traceability', ['ingredient_id' => $chicken->id]))
            ->assertOk()->assertSee('Returned to supplier')->assertSee('Goods received');
    }

    public function test_cannot_return_more_than_accepted_minus_open_returns(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Fish', 0), 10, 50);
        $line = $this->deliverAndReceive($manager, $po, 8, 2);

        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 9, 'reason' => 'x'])
            ->assertSessionHasErrors('return');

        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 5, 'reason' => 'x'])
            ->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 4, 'reason' => 'x'])
            ->assertSessionHasErrors('return');
    }

    public function test_return_is_limited_to_goods_still_in_the_received_batch(): void
    {
        $manager = $this->user('manager');
        $rice = $this->ingredient('Rice', 0, 80, 'kg');
        $po = $this->approvedOrder($rice, 10, 80);
        $line = $this->deliverAndReceive($manager, $po, 10);
        $batch = \App\Models\IngredientBatch::where('batch_number', 'GRN-' . $line->goods_receipt_id . '-' . $line->purchase_order_item_id)->firstOrFail();

        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 6, 'reason' => 'Damp'])
            ->assertSessionHasNoErrors();
        $return = SupplierReturn::firstOrFail();
        $this->actingAs($manager)->post(route('returns.approve', $return))->assertSessionHasNoErrors();

        // 7 kg of that batch is used before dispatch: only 3 kg of the received goods are left
        app(\App\Services\StockMovementService::class)->deductFifo($rice->fresh(), 7, 'sale', null, $manager->id);
        $this->assertEquals(3.0, (float) $batch->fresh()->remaining_quantity);

        $this->actingAs($manager)->post(route('returns.dispatch', $return))->assertSessionHasErrors('return');
        $this->assertSame('approved', $return->fresh()->status);
        $this->assertEquals(3.0, (float) $rice->fresh()->current_stock, 'refused dispatch changes nothing');
        $this->assertEquals(3.0, (float) $batch->fresh()->remaining_quantity);

        // a new request larger than what is left in the batch is refused, a smaller one is fine
        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 4, 'reason' => 'x'])
            ->assertSessionHasErrors('return');
    }

    public function test_expired_received_goods_can_still_be_returned(): void
    {
        $manager = $this->user('manager');
        $milk = $this->ingredient('Milk', 0, 90, 'liters');
        $po = $this->approvedOrder($milk, 5, 90);
        $line = $this->deliverAndReceive($manager, $po, 5);
        \App\Models\IngredientBatch::where('ingredient_id', $milk->id)->update(['expiry_date' => now()->subDay()->toDateString()]);

        $this->actingAs($manager)->post(route('returns.store'), ['goods_receipt_item_id' => $line->id, 'quantity' => 5, 'reason' => 'Arrived near expiry'])
            ->assertSessionHasNoErrors();
        $return = SupplierReturn::firstOrFail();
        $this->actingAs($manager)->post(route('returns.approve', $return));
        $this->actingAs($manager)->post(route('returns.dispatch', $return))->assertSessionHasNoErrors();

        $this->assertSame('dispatched', $return->fresh()->status);
        $this->assertEquals(0.0, (float) $milk->fresh()->current_stock);
    }

    public function test_invoice_cannot_be_posted_twice_or_with_discrepancy(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Salt', 0), 1, 10);
        $good = $this->invoice($po->id, 10);
        $bad = $this->invoice($po->id, 99, 'discrepancy', 'INV-2');

        $this->actingAs($manager)->post(route('ledger.invoices.post', $good))->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('ledger.invoices.post', $good))->assertSessionHasErrors('ledger');
        $this->actingAs($manager)->post(route('ledger.invoices.post', $bad))->assertSessionHasErrors('ledger');

        $this->assertSame(1, SupplierLedgerEntry::count());
    }

    public function test_payments_reduce_balance_and_are_not_duplicated_or_overpaid(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Sugar', 0), 10, 100);
        app(SupplierLedgerService::class)->postInvoice($this->invoice($po->id, 1000), $manager->id);

        $pay = fn (float $amount, string $ref) => $this->actingAs($manager)->post(route('ledger.payments.store'), [
            'supplier' => 'Fresh Farms', 'amount' => $amount, 'reference' => $ref, 'entry_date' => now()->toDateString(),
        ]);

        $pay(400, 'CHQ-1')->assertSessionHasNoErrors();
        $pay(400, 'chq-1')->assertSessionHasErrors('ledger');   // same reference
        $pay(700, 'CHQ-2')->assertSessionHasErrors('ledger');   // more than the 600 still owed

        $this->assertEquals(600.0, app(SupplierLedgerService::class)->outstanding('Fresh Farms'));
    }
}
