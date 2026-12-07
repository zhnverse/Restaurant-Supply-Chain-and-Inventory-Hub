<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F12: a dispatched order assigned to a delivery person. */
class DeliveryAssignment extends Model
{
    protected $fillable = ['purchase_order_id', 'delivery_person', 'phone', 'status', 'assigned_at'];

    protected $casts = ['assigned_at' => 'datetime'];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function proofs()
    {
        return $this->hasMany(DeliveryProof::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'assigned';
    }
}
