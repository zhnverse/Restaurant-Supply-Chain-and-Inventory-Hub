<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F7: a manager's request for supplier quotations. */
class ProcurementRequest extends Model
{
    protected $fillable = ['title', 'details', 'delivery_deadline', 'status', 'created_by'];

    protected $casts = ['delivery_deadline' => 'date'];

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
