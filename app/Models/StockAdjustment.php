<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StockAdjustment extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $fillable = [
        'date',
        'warehouse_id', // Tambahan baru untuk menyimpan ID Gudang
        'product_sku',
        'type',
        'quantity',
        'reason',
        'total_value',
        'purpose',
        'status',
        'evidence_photo'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_sku', 'sku');
    }

    // Relasi baru ke model Warehouse
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }
}
