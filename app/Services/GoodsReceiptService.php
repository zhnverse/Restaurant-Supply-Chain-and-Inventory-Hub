<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\IngredientBatch;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F9: Delivery receipt and discrepancy handling.
 * For each order line staff record accepted, damaged and missing quantities.
 * Only accepted goods enter stock (as a new batch, logged for F20). The order
 * then moves to 'reconciled' through F10.
 */
class GoodsReceiptService
{
    public function __construct(
        private StockMovementService $movements,
        private OrderStatusService $status
    ) {}

    /** @param array<int, array{accepted_quantity: float, damaged_quantity?: float, missing_quantity?: float}> $lines keyed by purchase_order_item_id */
    public function receive(PurchaseOrder $order, array $lines, int $userId, ?string $notes = null): GoodsReceipt
    {
        if ($order->status !== 'delivered') {
            throw new RuntimeException('The purchase order must be marked delivered before receiving goods.');
        }

        return DB::transaction(function () use ($order, $lines, $userId, $notes) {
            $receipt = GoodsReceipt::create([
                'purchase_order_id' => $order->id,
                'received_by'       => $userId,
                'receipt_number'    => 'GRN-' . now()->format('YmdHis') . '-' . $order->id,
                'notes'             => $notes,
                'received_at'       => now(),
            ]);

            foreach ($order->items()->with('ingredient')->get() as $item) {
                $line = $lines[$item->id] ?? null;
                if ($line === null) {
                    throw new RuntimeException("Enter received quantities for every line ({$item->ingredient->name} is missing).");
                }

                $accepted = (float) $line['accepted_quantity'];
                $damaged = (float) ($line['damaged_quantity'] ?? 0);
                $missing = (float) ($line['missing_quantity'] ?? 0);
                if (abs($accepted + $damaged + $missing - (float) $item->quantity) > 0.001) {
                    throw new RuntimeException("{$item->ingredient->name}: accepted + damaged + missing must equal the ordered {$item->quantity}.");
                }

                $receipt->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'ordered_quantity'       => $item->quantity,
                    'accepted_quantity'      => $accepted,
                    'damaged_quantity'       => $damaged,
                    'missing_quantity'       => $missing,
                ]);

                if ($accepted > 0) {
                    $batch = IngredientBatch::create([
                        'ingredient_id'      => $item->ingredient_id,
                        'batch_number'       => 'GRN-' . $receipt->id . '-' . $item->id,
                        'quantity'           => $accepted,
                        'remaining_quantity' => $accepted,
                        'expiry_date'        => $line['expiry_date'] ?? null,
                        'cost_per_unit'      => $item->unit_cost,
                        'supplier'           => $order->supplier,
                    ]);
                    $this->movements->apply($item->ingredient, $accepted, 'receipt', $receipt, $batch->id, $userId, "Accepted on {$order->po_number}");
                }
            }

            $this->status->transition($order, 'reconciled', $userId, "Goods receipt {$receipt->receipt_number} recorded");

            return $receipt->load('items');
        });
    }
}
