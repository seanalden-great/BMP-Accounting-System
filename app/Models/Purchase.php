<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Purchase extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'date',
//         'due_date',
//         'reference_no',
//         'contact_id',
//         'status',
//         'total',
//         'notes',
//         'payment_account_code',
//         'total_tax'
//     ];

//     public function contact()
//     {
//         return $this->belongsTo(Contact::class, 'contact_id', 'id');
//     }

//     public function items()
//     {
//         return $this->hasMany(PurchaseItem::class, 'purchase_id', 'id');
//     }

//     public function paymentAccount()
//     {
//         return $this->belongsTo(Account::class, 'payment_account_code', 'code');
//     }
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'date',
        'due_date',
        'reference_no',
        'contact_id',
        'status',
        'total',
        'paid_amount',
        'notes',
        'payment_account_code',
        'total_tax',
        'total_discount',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id', 'id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_code', 'code');
    }

    public function payments()
    {
        return $this->hasMany(PurchasePayment::class, 'purchase_id', 'id')->orderBy('date', 'asc')->orderBy('id', 'asc');
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0, (float) $this->total - (float) $this->paid_amount);
    }
}
