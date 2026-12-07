<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** F11: unit price that applies from minimum_quantity upwards. */
class SupplierPriceTier extends Model
{
    protected $fillable = ['supplier_product_id', 'minimum_quantity', 'unit_price'];

    protected $casts = [
        'minimum_quantity' => 'decimal:2',
        'unit_price'       => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(SupplierProduct::class, 'supplier_product_id');
    }
}
