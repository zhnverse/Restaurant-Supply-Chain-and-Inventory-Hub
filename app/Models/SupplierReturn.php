<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F17: goods sent back to a supplier after they were accepted on a receipt.
 */
class SupplierReturn extends Model
{
    protected $fillable = [
        'goods_receipt_item_id', 'purchase_order_id', 'ingredient_id', 'supplier',
        'quantity', 'unit_cost', 'reason', 'status', 'requested_by', 'approved_by',
        'approved_at', 'manager_notes', 'dispatched_at', 'credit_amount',
        'credit_reference', 'credited_at',
    ];

    protected $casts = [
        'quantity'      => 'decimal:2',
        'unit_cost'     => 'decimal:2',
        'credit_amount' => 'decimal:2',
        'approved_at'   => 'datetime',
        'dispatched_at' => 'datetime',
        'credited_at'   => 'datetime',
    ];

    public function receiptItem()
    {
        return $this->belongsTo(GoodsReceiptItem::class, 'goods_receipt_item_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getExpectedCreditAttribute(): float
    {
        return round((float) $this->quantity * (float) $this->unit_cost, 2);
    }
}
