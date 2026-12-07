<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptItem extends Model
{
    protected $fillable = [
        'goods_receipt_id', 'purchase_order_item_id', 'ordered_quantity',
        'accepted_quantity', 'damaged_quantity', 'missing_quantity', 'notes',
    ];

    protected $casts = [
        'ordered_quantity'  => 'decimal:2',
        'accepted_quantity' => 'decimal:2',
        'damaged_quantity'  => 'decimal:2',
        'missing_quantity'  => 'decimal:2',
    ];

    public function receipt()
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function returns()
    {
        return $this->hasMany(SupplierReturn::class);
    }

    /** Accepted quantity not already claimed by a non-rejected return. */
    public function returnableQuantity(): float
    {
        $claimed = (float) $this->returns()->where('status', '!=', 'rejected')->sum('quantity');

        return max(0, round((float) $this->accepted_quantity - $claimed, 2));
    }
}
