<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F18: an approved alternative for an ingredient.
 * conversion_ratio = units of the substitute that replace 1 unit of the original.
 */
class IngredientSubstitution extends Model
{
    protected $fillable = [
        'ingredient_id', 'substitute_ingredient_id', 'conversion_ratio', 'is_active', 'notes',
    ];

    protected $casts = [
        'conversion_ratio' => 'decimal:4',
        'is_active'        => 'boolean',
    ];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function substitute()
    {
        return $this->belongsTo(Ingredient::class, 'substitute_ingredient_id');
    }
}
