<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F14: a dispute thread opened against a supplier invoice. */
class InvoiceDispute extends Model
{
    protected $fillable = [
        'supplier_invoice_id', 'purchase_order_id', 'invoice_number', 'supplier', 'subject',
        'description', 'status', 'resolution', 'opened_by', 'resolved_by', 'resolved_at',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    public function invoice()
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    public function messages()
    {
        return $this->hasMany(DisputeMessage::class)->oldest();
    }

    public function opener()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
