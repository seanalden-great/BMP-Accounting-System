<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'product_sku',
        'quantity',
        'price',
        'discount',
        'sub_total',
        'tax_rate',
        'tax_amount',
        'delivered_qty'
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_sku', 'sku');
    }
}
