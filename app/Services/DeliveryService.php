<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\PurchaseOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F12: Delivery assignment and proof of delivery.
 * A dispatched order is assigned to one delivery person at a time. Proof
 * (photo + notes + time) marks the order delivered through F10. Stock is not
 * touched here: it only changes when the restaurant records the receipt (F9).
 */
class DeliveryService
{
    public function __construct(private OrderStatusService $status) {}

    public function assign(PurchaseOrder $order, string $person, ?string $phone): DeliveryAssignment
    {
        if ($order->status !== 'dispatched') {
            throw new RuntimeException('Only dispatched orders can be assigned for delivery.');
        }
        if ($order->deliveryAssignments()->where('status', 'assigned')->exists()) {
            throw new RuntimeException("Order {$order->po_number} already has an open delivery assignment.");
        }

        return $order->deliveryAssignments()->create([
            'delivery_person' => $person,
            'phone'           => $phone,
            'status'          => 'assigned',
            'assigned_at'     => now(),
        ]);
    }

    public function recordProof(DeliveryAssignment $assignment, ?UploadedFile $photo, ?string $notes, int $userId): DeliveryAssignment
    {
        if (!$assignment->isOpen()) {
            throw new RuntimeException('Proof has already been recorded for this delivery.');
        }

        $path = $photo?->store('delivery-proofs', 'public');

        return DB::transaction(function () use ($assignment, $path, $notes, $userId) {
            $assignment->proofs()->create(['file_path' => $path, 'notes' => $notes, 'delivered_at' => now()]);
            $assignment->update(['status' => 'delivered']);
            $this->status->transition($assignment->purchaseOrder, 'delivered', $userId, 'Proof of delivery submitted by ' . $assignment->delivery_person);

            return $assignment;
        });
    }
}
