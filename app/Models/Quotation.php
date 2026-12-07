<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F7: one supplier's offer for a procurement request. */
class Quotation extends Model
{
    protected $fillable = [
        'procurement_request_id', 'supplier', 'total_amount', 'delivery_date', 'notes', 'status', 'awarded_at',
    ];

    protected $casts = [
        'total_amount'  => 'decimal:2',
        'delivery_date' => 'date',
        'awarded_at'    => 'datetime',
    ];

    public function procurementRequest()
    {
        return $this->belongsTo(ProcurementRequest::class);
    }
}
