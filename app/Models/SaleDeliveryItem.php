<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleDeliveryItem extends Model
{
    protected $fillable = [
        'sale_delivery_id',
        'sale_id',
        'sale_item_id',
        'product_sku',
        'quantity',
        'hpp_unit',
        'warehouse_log',
    ];

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(SaleDelivery::class, 'sale_delivery_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class, 'sale_item_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_sku', 'sku');
    }
}
