<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F12: evidence that an assigned delivery was made. */
class DeliveryProof extends Model
{
    protected $fillable = ['delivery_assignment_id', 'file_path', 'notes', 'delivered_at'];

    protected $casts = ['delivered_at' => 'datetime'];

    public function assignment()
    {
        return $this->belongsTo(DeliveryAssignment::class, 'delivery_assignment_id');
    }
}
