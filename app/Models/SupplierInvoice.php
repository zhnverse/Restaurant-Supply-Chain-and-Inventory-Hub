<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F15 supplier invoice (table created with F7–F15). Model added for F16 posting.
 */
class SupplierInvoice extends Model
{
    protected $fillable = [
        'purchase_order_id', 'invoice_number', 'supplier', 'invoice_date',
        'total_amount', 'match_status', 'match_results',
    ];

    protected $casts = [
        'invoice_date'  => 'date',
        'total_amount'  => 'decimal:2',
        'match_results' => 'array',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items()
    {
        return $this->hasMany(SupplierInvoiceItem::class);
    }

    public function disputes()
    {
        return $this->hasMany(InvoiceDispute::class);
    }

    public function hasOpenDispute(): bool
    {
        return $this->disputes()->where('status', 'open')->exists();
    }

    /** F15/F14: settle only invoices that matched and have no open dispute. */
    public function isSettlementEligible(): bool
    {
        return in_array($this->match_status, ['matched', 'accepted_after_dispute'], true) && !$this->hasOpenDispute();
    }
}
