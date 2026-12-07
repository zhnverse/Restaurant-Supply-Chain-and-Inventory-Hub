<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F20: one change to an ingredient's stock, with the record that caused it.
 */
class StockMovement extends Model
{
    public const TYPES = [
        'opening'      => 'Opening balance',
        'receipt'      => 'Goods received',
        'sale'         => 'Sale deduction',
        'substitution' => 'Used as substitute',
        'waste'        => 'Approved waste',
        'adjustment'   => 'Stock count adjustment',
        'return'       => 'Returned to supplier',
    ];

    protected $fillable = [
        'ingredient_id', 'batch_id', 'type', 'quantity', 'balance_after',
        'source_type', 'source_id', 'user_id', 'notes',
    ];

    protected $casts = [
        'quantity'      => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function batch()
    {
        return $this->belongsTo(IngredientBatch::class, 'batch_id');
    }

    public function source()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    /** Short human label for the source record, e.g. "Sale #12". */
    public function getSourceLabelAttribute(): string
    {
        if (!$this->source_type) {
            return '—';
        }

        return class_basename($this->source_type) . ' #' . $this->source_id;
    }
}
