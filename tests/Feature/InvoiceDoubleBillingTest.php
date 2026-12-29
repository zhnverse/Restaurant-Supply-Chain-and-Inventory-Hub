<?php

namespace Tests\Feature;

use App\Models\InvoiceDispute;
use App\Models\SupplierInvoice;
use App\Models\SupplierLedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F15 — Three-way matching: goods that were already billed cannot be matched again. */
class InvoiceDoubleBillingTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    private function bill($po, int $itemId, string $number, float $qty, float $price)
    {
        return $this->actingAs($this->user('staff'))->post(route('invoices.store', $po), [
            'invoice_number' => $number, 'invoice_date' => now()->toDateString(),
            'lines' => [$itemId => ['invoiced_quantity' => $qty, 'invoiced_unit_price' => $price]],
        ]);
    }

    public function test_a_second_invoice_for_the_same_goods_is_a_discrepancy(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Flour', 0), 10, 50);
        $item = $this->deliverAndReceive($manager, $po, 10)->purchase_order_item_id;

        $this->bill($po, $item, 'INV-A', 10, 50)->assertSessionHasNoErrors();
        $this->bill($po, $item, 'INV-B', 10, 50)->assertSessionHasNoErrors();

        $first = SupplierInvoice::where('invoice_number', 'INV-A')->sole();
        $second = SupplierInvoice::where('invoice_number', 'INV-B')->sole();
        $this->assertSame('matched', $first->match_status);
        $this->assertSame('discrepancy', $second->match_status);
        $this->assertEquals(10.0, $second->match_results[0]['already_invoiced']);
        $this->assertEquals(0.0, $second->match_results[0]['billable']);

        // Only the first invoice can be posted to the supplier ledger (F16).
        $this->actingAs($manager)->post(route('ledger.invoices.post', $first))->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('ledger.invoices.post', $second))->assertSessionHasErrors('ledger');
        $this->assertSame(1, SupplierLedgerEntry::count());

        // The invoice page tells the user why the second one failed.
        $this->actingAs($manager)->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('10 already billed');
    }

    public function test_billing_on_one_order_does_not_affect_another_order(): void
    {
        $manager = $this->user('manager');
        $sugar = $this->ingredient('Sugar', 0);
        $first = $this->approvedOrder($sugar, 10, 30);
        $second = $this->approvedOrder($sugar, 10, 30);
        $firstItem = $this->deliverAndReceive($manager, $first, 10)->purchase_order_item_id;
        $secondItem = $this->deliverAndReceive($manager, $second, 10)->purchase_order_item_id;

        // Same ingredient, same supplier, but two separate deliveries: both bills are correct.
        $this->bill($first, $firstItem, 'INV-1', 10, 30)->assertSessionHasNoErrors();
        $this->bill($second, $secondItem, 'INV-2', 10, 30)->assertSessionHasNoErrors();

        $this->assertSame(['matched', 'matched'], SupplierInvoice::orderBy('id')->pluck('match_status')->all());
    }

    public function test_an_invoice_accepted_after_a_dispute_also_counts_as_billed(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Oil', 0), 10, 80);
        $item = $this->deliverAndReceive($manager, $po, 8, 2)->purchase_order_item_id;

        // Supplier bills 10 for 8 accepted; the manager accepts it after a dispute.
        $this->bill($po, $item, 'INV-X', 10, 80)->assertSessionHasNoErrors();
        $invoice = SupplierInvoice::sole();
        $this->actingAs($manager)->post(route('disputes.store'), [
            'supplier_invoice_id' => $invoice->id, 'subject' => 'Billed for damaged oil', 'description' => '2 damaged',
        ])->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('disputes.resolve', InvoiceDispute::sole()), [
            'resolution' => 'Pay as billed', 'accept_invoice' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame('accepted_after_dispute', $invoice->fresh()->match_status);

        // The 8 accepted are now fully billed, so a new invoice for 8 is a discrepancy.
        $this->bill($po, $item, 'INV-Y', 8, 80)->assertSessionHasNoErrors();
        $this->assertSame('discrepancy', SupplierInvoice::where('invoice_number', 'INV-Y')->sole()->match_status);
    }

    public function test_an_invoice_still_in_discrepancy_does_not_use_up_the_goods(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Rice', 0), 10, 60);
        $item = $this->deliverAndReceive($manager, $po, 10)->purchase_order_item_id;

        // A wrong invoice (wrong price) is not payable, so the corrected one can still match.
        $this->bill($po, $item, 'INV-WRONG', 10, 65)->assertSessionHasNoErrors();
        $this->bill($po, $item, 'INV-FIXED', 10, 60)->assertSessionHasNoErrors();

        $this->assertSame('discrepancy', SupplierInvoice::where('invoice_number', 'INV-WRONG')->sole()->match_status);
        $this->assertSame('matched', SupplierInvoice::where('invoice_number', 'INV-FIXED')->sole()->match_status);
    }
}
