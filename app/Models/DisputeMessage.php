<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F14: one message, with optional evidence file, in a dispute thread. */
class DisputeMessage extends Model
{
    protected $fillable = ['invoice_dispute_id', 'user_id', 'sender', 'message', 'attachment_path'];

    public function dispute()
    {
        return $this->belongsTo(InvoiceDispute::class, 'invoice_dispute_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
