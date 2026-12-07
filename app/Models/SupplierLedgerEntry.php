<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F16: one financial posting on a supplier's account.
 * Invoices are positive, payments and credits negative.
 */
class SupplierLedgerEntry extends Model
{
    protected $fillable = [
        'supplier', 'entry_type', 'amount', 'reference', 'posting_key',
        'source_type', 'source_id', 'entry_date', 'notes', 'recorded_by',
    ];

    protected $casts = [
        'amount'     => 'decimal:2',
        'entry_date' => 'date',
    ];

    public function source()
    {
        return $this->morphTo();
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
