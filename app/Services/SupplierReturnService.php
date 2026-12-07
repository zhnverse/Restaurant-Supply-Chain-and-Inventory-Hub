<?php

namespace App\Services;

use App\Models\GoodsReceiptItem;
use App\Models\IngredientBatch;
use App\Models\SupplierReturn;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F17: Supplier return and credit workflow.
 *
 * requested -> approved -> dispatched -> credited, or requested -> rejected.
 * Stock is deducted exactly once, at dispatch. The credit step posts to the
 * supplier ledger (F16) and does not touch stock.
 */
class SupplierReturnService
{
    public function __construct(
        private StockMovementService $movements,
        private SupplierLedgerService $ledger
    ) {}

    public function request(int $receiptItemId, float $quantity, string $reason, int $userId): SupplierReturn
    {
        return DB::transaction(function () use ($receiptItemId, $quantity, $reason, $userId) {
            $receiptItem = GoodsReceiptItem::with('purchaseOrderItem', 'receipt.purchaseOrder')
                ->lockForUpdate()
                ->findOrFail($receiptItemId);

            $returnable = $receiptItem->returnableQuantity();
            if ($quantity <= 0 || $quantity > $returnable + 0.001) {
                throw new RuntimeException("You can return at most {$returnable} of this accepted line.");
            }

            $batch = $this->receivedBatch($receiptItem);
            if ($batch === null || (float) $batch->remaining_quantity + 0.001 < $quantity) {
                $left = $batch ? (float) $batch->remaining_quantity : 0;
                throw new RuntimeException("Only {$left} of these goods are still in their received batch; the rest has been used or written off.");
            }

            $po = $receiptItem->receipt->purchaseOrder;

            return SupplierReturn::create([
                'goods_receipt_item_id' => $receiptItem->id,
                'purchase_order_id'     => $po->id,
                'ingredient_id'         => $receiptItem->purchaseOrderItem->ingredient_id,
                'supplier'              => $po->supplier,
                'quantity'              => $quantity,
                'unit_cost'             => $receiptItem->purchaseOrderItem->unit_cost,
                'reason'                => $reason,
                'status'                => 'requested',
                'requested_by'          => $userId,
            ]);
        });
    }

    public function approve(SupplierReturn $return, int $managerId, ?string $notes = null): SupplierReturn
    {
        $this->expectStatus($return, 'requested', 'approved');
        $return->update([
            'status'        => 'approved',
            'approved_by'   => $managerId,
            'approved_at'   => now(),
            'manager_notes' => $notes,
        ]);

        return $return;
    }

    public function reject(SupplierReturn $return, int $managerId, ?string $notes = null): SupplierReturn
    {
        $this->expectStatus($return, 'requested', 'rejected');
        $return->update([
            'status'        => 'rejected',
            'approved_by'   => $managerId,
            'approved_at'   => now(),
            'manager_notes' => $notes,
        ]);

        return $return;
    }

    /** Goods leave the restaurant: the only step that changes stock. */
    public function dispatch(SupplierReturn $return, int $userId): SupplierReturn
    {
        return DB::transaction(function () use ($return, $userId) {
            $return = SupplierReturn::lockForUpdate()->findOrFail($return->id);
            $this->expectStatus($return, 'approved', 'dispatched');

            $ingredient = $return->ingredient;
            $batch = $this->receivedBatch($return->receiptItem);
            $quantity = (float) $return->quantity;

            // The goods must still be in the batch they arrived in; part of it may
            // already have been used or written off since the request was made.
            if ($batch === null) {
                throw new RuntimeException('The batch these goods were received into no longer exists; the return cannot be dispatched.');
            }
            if ((float) $batch->remaining_quantity + 0.001 < $quantity) {
                throw new RuntimeException("Only {$batch->remaining_quantity} {$ingredient->unit} is left in batch {$batch->batch_number}; cannot dispatch {$quantity}.");
            }
            if ((float) $ingredient->current_stock + 0.001 < $quantity) {
                throw new RuntimeException("Only {$ingredient->current_stock} {$ingredient->unit} of {$ingredient->name} is in stock; cannot dispatch {$quantity}.");
            }

            $batch->remaining_quantity = round((float) $batch->remaining_quantity - $quantity, 2);
            $batch->save();

            $this->movements->apply(
                $ingredient,
                -(float) $return->quantity,
                'return',
                $return,
                $batch->id,
                $userId,
                "Returned to {$return->supplier}: {$return->reason}"
            );

            $return->update(['status' => 'dispatched', 'dispatched_at' => now()]);

            return $return;
        });
    }

    /** Supplier confirms the credit note; posted to the ledger once. */
    public function confirmCredit(SupplierReturn $return, float $amount, string $reference, int $userId): SupplierReturn
    {
        return DB::transaction(function () use ($return, $amount, $reference, $userId) {
            $return = SupplierReturn::lockForUpdate()->findOrFail($return->id);
            $this->expectStatus($return, 'dispatched', 'credited');

            if ($amount <= 0) {
                throw new RuntimeException('Credit amount must be greater than zero.');
            }

            $this->ledger->postCredit($return->supplier, $amount, $reference, "return:{$return->id}", $return, $userId);

            $return->update([
                'status'           => 'credited',
                'credit_amount'    => $amount,
                'credit_reference' => $reference,
                'credited_at'      => now(),
            ]);

            return $return;
        });
    }

    /** The batch created for this receipt line by GoodsReceiptService (F9). */
    private function receivedBatch(GoodsReceiptItem $receiptItem): ?IngredientBatch
    {
        return IngredientBatch::where('ingredient_id', $receiptItem->purchaseOrderItem->ingredient_id)
            ->where('batch_number', 'GRN-' . $receiptItem->goods_receipt_id . '-' . $receiptItem->purchase_order_item_id)
            ->lockForUpdate()
            ->first();
    }

    private function expectStatus(SupplierReturn $return, string $expected, string $target): void
    {
        if ($return->status !== $expected) {
            throw new RuntimeException("A return must be '{$expected}' to become '{$target}'; this one is '{$return->status}'.");
        }
    }
}
