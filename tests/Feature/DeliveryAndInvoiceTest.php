<?php

namespace Tests\Feature;

use App\Models\DeliveryAssignment;
use App\Models\InvoiceDispute;
use App\Models\Setting;
use App\Models\SupplierInvoice;
use App\Models\SupplierLedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsInventory;
use Tests\TestCase;

/** F12, F13, F14, F15 (and their link to F16) */
class DeliveryAndInvoiceTest extends TestCase
{
    use RefreshDatabase, BuildsInventory;

    /** 1x1 PNG built from bytes, so the tests do not need the GD extension. */
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    public function test_assignment_and_proof_marks_delivered_without_touching_stock(): void
    {
        Storage::fake('public');
        $manager = $this->user('manager');
        $fish = $this->ingredient('Fish', 0);
        $po = $this->approvedOrder($fish, 10, 100);
        foreach (['accepted', 'packing', 'dispatched'] as $status) {
            $this->actingAs($manager)->post(route('order-tracking.update', $po), ['status' => $status]);
        }

        $this->actingAs($manager)->post(route('deliveries.store'), ['purchase_order_id' => $po->id, 'delivery_person' => 'Karim'])
            ->assertSessionHasNoErrors();
        $this->actingAs($manager)->post(route('deliveries.store'), ['purchase_order_id' => $po->id, 'delivery_person' => 'Other'])
            ->assertSessionHasErrors('delivery');
        $assignment = DeliveryAssignment::sole();

        $this->actingAs($manager)->post(route('deliveries.proof', $assignment), [
            'proof' => $this->png('door.png'), 'notes' => 'Left with chef',
        ])->assertSessionHasNoErrors();

        $po->refresh();
        $this->assertSame('delivered', $po->status);
        $this->assertNotNull($po->delivered_at);
        $this->assertEquals(0.0, (float) $fish->fresh()->current_stock, 'stock waits for the goods receipt');
        Storage::disk('public')->assertExists($assignment->proofs()->sole()->file_path);

        $this->actingAs($manager)->post(route('deliveries.proof', $assignment), ['proof' => $this->png('again.png')])
            ->assertSessionHasErrors('delivery');
    }

    public function test_only_dispatched_orders_can_be_assigned(): void
    {
        $po = $this->approvedOrder($this->ingredient('Fish', 0), 1, 1);

        $this->actingAs($this->user('manager'))
            ->post(route('deliveries.store'), ['purchase_order_id' => $po->id, 'delivery_person' => 'Karim'])
            ->assertSessionHasErrors('delivery');
    }

    public function test_margin_uses_manager_target(): void
    {
        $manager = $this->user('manager');
        $cheese = $this->ingredient('Cheese', 10, 30);
        $this->dish('Pizza', [$cheese->id => 2], 100);   // cost 60 → 40%

        $this->actingAs($manager)->get(route('margins.index'))->assertOk()->assertSee('40.0%')->assertSee('0 dish(es) below');

        $this->actingAs($manager)->post(route('margins.target'), ['margin_target_percent' => 45])->assertSessionHasNoErrors();
        $this->assertSame('45', Setting::get('margin_target_percent'));
        $this->actingAs($manager)->get(route('margins.index'))->assertSee('1 dish(es) below the 45');

        $this->actingAs($this->user('staff'))->post(route('margins.target'), ['margin_target_percent' => 5])->assertForbidden();
    }

    public function test_invoice_match_dispute_and_ledger_work_together(): void
    {
        Storage::fake('public');
        $manager = $this->user('manager');
        $staff = $this->user('staff');
        $rice = $this->ingredient('Rice', 0);
        $po = $this->approvedOrder($rice, 10, 80);
        $line = $this->deliverAndReceive($manager, $po, 8, 2);
        $itemId = $line->purchase_order_item_id;

        // F15: billed 10 but only 8 accepted → discrepancy
        $this->actingAs($staff)->post(route('invoices.store', $po), [
            'invoice_number' => 'INV-9', 'invoice_date' => now()->toDateString(),
            'lines' => [$itemId => ['invoiced_quantity' => 10, 'invoiced_unit_price' => 80]],
        ])->assertSessionHasNoErrors();
        $invoice = SupplierInvoice::sole();
        $this->assertSame('discrepancy', $invoice->match_status);

        $this->actingAs($manager)->post(route('ledger.invoices.post', $invoice))->assertSessionHasErrors('ledger');

        // F14: dispute thread with evidence
        $this->actingAs($staff)->post(route('disputes.store'), [
            'supplier_invoice_id' => $invoice->id, 'subject' => 'Billed for damaged rice', 'description' => '2 kg were damaged',
        ])->assertSessionHasNoErrors();
        $dispute = InvoiceDispute::sole();
        $this->assertSame('Fresh Farms', $dispute->supplier);

        $this->actingAs($staff)->post(route('disputes.messages', $dispute), [
            'message' => 'Photo attached', 'attachment' => $this->png('bags.png'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post(route('disputes.resolve', $dispute), ['resolution' => 'x'])->assertForbidden();

        $this->actingAs($manager)->post(route('disputes.resolve', $dispute), [
            'resolution' => 'Supplier agreed; pay as billed, credit next order', 'accept_invoice' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('resolved', $dispute->fresh()->status);
        $this->assertSame($staff->id, $dispute->messages()->sole()->user_id);
        $this->actingAs($staff)->post(route('disputes.messages', $dispute), ['message' => 'late'])->assertSessionHasErrors('dispute');

        // now settlement is allowed
        $this->actingAs($manager)->post(route('ledger.invoices.post', $invoice))->assertSessionHasNoErrors();
        $this->assertSame(1, SupplierLedgerEntry::count());
        $this->actingAs($manager)->get(route('disputes.show', $dispute))->assertOk()->assertSee('Photo attached');
        $this->actingAs($manager)->get(route('invoices.index', ['order' => $po->id]))->assertOk()->assertSee('INV-9');
    }

    public function test_matching_invoice_is_eligible_and_open_dispute_blocks_it(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Salt', 0), 5, 20);
        $line = $this->deliverAndReceive($manager, $po, 5);

        $this->actingAs($manager)->post(route('invoices.store', $po), [
            'invoice_number' => 'INV-1', 'invoice_date' => now()->toDateString(),
            'lines' => [$line->purchase_order_item_id => ['invoiced_quantity' => 5, 'invoiced_unit_price' => 20]],
        ]);
        $invoice = SupplierInvoice::sole();
        $this->assertSame('matched', $invoice->match_status);

        $this->actingAs($manager)->post(route('disputes.store'), [
            'supplier_invoice_id' => $invoice->id, 'subject' => 'Wrong date', 'description' => 'Check date',
        ]);
        $this->assertFalse($invoice->fresh()->isSettlementEligible());
        $this->actingAs($manager)->post(route('ledger.invoices.post', $invoice))->assertSessionHasErrors('ledger');

        // a second open dispute on the same invoice is refused
        $this->actingAs($manager)->post(route('disputes.store'), [
            'supplier_invoice_id' => $invoice->id, 'subject' => 'Again', 'description' => 'Again',
        ])->assertSessionHasErrors('dispute');
    }

    public function test_price_mismatch_is_flagged(): void
    {
        $manager = $this->user('manager');
        $po = $this->approvedOrder($this->ingredient('Sugar', 0), 5, 20);
        $line = $this->deliverAndReceive($manager, $po, 5);

        $this->actingAs($manager)->post(route('invoices.store', $po), [
            'invoice_number' => 'INV-2', 'invoice_date' => now()->toDateString(),
            'lines' => [$line->purchase_order_item_id => ['invoiced_quantity' => 5, 'invoiced_unit_price' => 22]],
        ])->assertSessionHas('warning');

        $result = SupplierInvoice::sole()->match_results[0];
        $this->assertTrue($result['quantity_match']);
        $this->assertFalse($result['price_match']);
    }
}
