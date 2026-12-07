<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F9 goods receipt (table created with F7–F15). Model added so F17, F19 and
 * F20 can use relationships instead of raw queries.
 */
class GoodsReceipt extends Model
{
    protected $fillable = [
        'purchase_order_id', 'received_by', 'receipt_number', 'notes', 'received_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }
}
