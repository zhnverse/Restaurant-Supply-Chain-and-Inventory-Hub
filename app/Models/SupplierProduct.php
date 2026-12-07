<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F11: an ingredient a supplier offers, with quantity price tiers. */
class SupplierProduct extends Model
{
    protected $fillable = ['supplier', 'ingredient_id', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function tiers()
    {
        return $this->hasMany(SupplierPriceTier::class)->orderBy('minimum_quantity');
    }
}
