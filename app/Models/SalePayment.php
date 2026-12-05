<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalePayment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'date',
        'payment_account_code',
        'amount',
        'payment_type',
        'reference_no',
        'notes',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_code', 'code');
    }
}
