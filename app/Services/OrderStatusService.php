<?php

namespace App\Services;

use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F10: Controlled order-status tracking.
 * Approved → Accepted → Packing → Dispatched → Delivered → Reconciled.
 * Every change goes through transition(), which allows only the next status
 * and writes the timeline entry. F9 and F12 use it too.
 */
class OrderStatusService
{
    public function transition(PurchaseOrder $order, string $to, ?int $userId = null, ?string $notes = null): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $to, $userId, $notes) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($order->id);
            $from = $order->status;

            if ($order->nextStatus() !== $to) {
                throw new RuntimeException("Order {$order->po_number} cannot move from '{$from}' to '{$to}'.");
            }

            OrderStatusHistory::create([
                'purchase_order_id' => $order->id,
                'from_status'       => $from,
                'to_status'         => $to,
                'changed_by'        => $userId,
                'notes'             => $notes,
            ]);

            $order->update(['status' => $to] + ($to === 'delivered' ? ['delivered_at' => now()] : []));

            return $order;
        });
    }
}
