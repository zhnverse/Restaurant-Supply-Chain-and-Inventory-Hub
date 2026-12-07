<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F15: one invoiced line, linked to the purchase-order line it bills. */
class SupplierInvoiceItem extends Model
{
    protected $fillable = ['supplier_invoice_id', 'purchase_order_item_id', 'invoiced_quantity', 'invoiced_unit_price'];

    protected $casts = [
        'invoiced_quantity'   => 'decimal:2',
        'invoiced_unit_price' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }
}
