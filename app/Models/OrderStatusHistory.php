<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F10: one status change of a purchase order. */
class OrderStatusHistory extends Model
{
    protected $fillable = ['purchase_order_id', 'from_status', 'to_status', 'changed_by', 'notes'];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
