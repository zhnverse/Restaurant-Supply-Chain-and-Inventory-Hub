<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F18: a request to record a sale using substitutes, waiting for manager approval.
 */
class SubstitutionRequest extends Model
{
    protected $fillable = [
        'dish_id', 'dish_quantity', 'status', 'requested_by', 'decided_by',
        'decided_at', 'manager_notes', 'sale_id',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function dish()
    {
        return $this->belongsTo(Dish::class);
    }

    public function items()
    {
        return $this->hasMany(SubstitutionRequestItem::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
