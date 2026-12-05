<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchasePayment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'purchase_id',
        'date',
        'payment_account_code',
        'amount',
        'payment_type',
        'reference_no',
        'notes',
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id', 'id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_code', 'code');
    }
}
