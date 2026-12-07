<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F8: a weekly or monthly supply order. items is a list of
 * ['ingredient_id' => int, 'quantity' => float].
 */
class RecurringOrderSchedule extends Model
{
    public const FREQUENCIES = ['weekly', 'monthly'];

    protected $fillable = ['supplier', 'frequency', 'next_run_at', 'items', 'is_active', 'created_by'];

    protected $casts = [
        'next_run_at' => 'date',
        'items'       => 'array',
        'is_active'   => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDue(): bool
    {
        return $this->is_active && $this->next_run_at->lte(today());
    }

    public function followingRunDate()
    {
        return $this->frequency === 'weekly' ? $this->next_run_at->copy()->addWeek() : $this->next_run_at->copy()->addMonthNoOverflow();
    }
}
