<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleDelivery extends Model
{
    protected $fillable = [
        'sj_number',
        'contact_id',
        'delivery_date',
        'driver_info',
        'notes',
        'status',
        'created_by',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleDeliveryItem::class, 'sale_delivery_id');
    }
}
