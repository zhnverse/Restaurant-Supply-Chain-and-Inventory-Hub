<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubstitutionRequestItem extends Model
{
    protected $fillable = [
        'substitution_request_id', 'ingredient_substitution_id', 'ingredient_id',
        'substitute_ingredient_id', 'shortage_quantity', 'substitute_quantity',
    ];

    protected $casts = [
        'shortage_quantity'   => 'decimal:2',
        'substitute_quantity' => 'decimal:2',
    ];

    public function request()
    {
        return $this->belongsTo(SubstitutionRequest::class, 'substitution_request_id');
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function substitute()
    {
        return $this->belongsTo(Ingredient::class, 'substitute_ingredient_id');
    }
}
