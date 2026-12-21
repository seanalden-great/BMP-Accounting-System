<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Expense extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'date',
//         'reference_no',
//         'contact_id',
//         'account_code',
//         'payment_code',
//         'amount',
//         'description'
//     ];

//     public function contact()
//     {
//         return $this->belongsTo(Contact::class, 'contact_id', 'id');
//     }

//     public function account()
//     {
//         return $this->belongsTo(Account::class, 'account_code', 'code');
//     }

//     public function paymentAccount()
//     {
//         return $this->belongsTo(Account::class, 'payment_code', 'code');
//     }
// }

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Expense extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'date',
//         'reference_no',
//         'kbd_no', // Tambahkan baris ini
//         'contact_id',
//         'account_code',
//         'payment_code',
//         'status',
//         'paid_at',
//         'payment_proof',
//         'amount',
//         'description'
//     ];

//     public function contact()
//     {
//         return $this->belongsTo(Contact::class, 'contact_id', 'id');
//     }

//     public function account()
//     {
//         return $this->belongsTo(Account::class, 'account_code', 'code');
//     }

//     public function paymentAccount()
//     {
//         return $this->belongsTo(Account::class, 'payment_code', 'code');
//     }
// }

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Expense extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'date',
//         'reference_no',
//         'kbd_no',
//         'contact_id',
//         'account_code',
//         'payment_code',
//         'status',
//         'paid_at',
//         'payment_proof',
//         'amount',
//         'ppn_amount',
//         'pph_amount',
//         'description',
//     ];

//     protected $casts = [
//         'amount'     => 'float',
//         'ppn_amount' => 'float',
//         'pph_amount' => 'float',
//     ];

//     public function contact()
//     {
//         return $this->belongsTo(Contact::class, 'contact_id', 'id');
//     }

//     public function account()
//     {
//         return $this->belongsTo(Account::class, 'account_code', 'code');
//     }

//     public function paymentAccount()
//     {
//         return $this->belongsTo(Account::class, 'payment_code', 'code');
//     }
// }

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Expense extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'date',
//         'reference_no',
//         'kbd_no',
//         'contact_id',
//         'account_code',
//         'payment_code',
//         'status',
//         'paid_at',
//         'payment_proof',
//         'amount',
//         'ppn_amount',
//         'ppn_account_code',
//         'pph_amount',
//         'pph_account_code',
//         'description',
//     ];

//     protected $casts = [
//         'amount'     => 'float',
//         'ppn_amount' => 'float',
//         'pph_amount' => 'float',
//     ];

//     public function contact()
//     {
//         return $this->belongsTo(Contact::class, 'contact_id', 'id');
//     }

//     public function account()
//     {
//         return $this->belongsTo(Account::class, 'account_code', 'code');
//     }

//     public function paymentAccount()
//     {
//         return $this->belongsTo(Account::class, 'payment_code', 'code');
//     }

//     public function ppnAccount()
//     {
//         return $this->belongsTo(Account::class, 'ppn_account_code', 'code');
//     }

//     public function pphAccount()
//     {
//         return $this->belongsTo(Account::class, 'pph_account_code', 'code');
//     }
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'date',
        'reference_no',
        'kbd_no',
        'kbd_type',
        'reimbursement_title',
        'section_order',
        'contact_id',
        'account_code',
        'payment_code',
        'status',
        'paid_at',
        'payment_proof',
        'amount',
        'ppn_amount',
        'ppn_account_code',
        'pph_amount',
        'pph_account_code',
        'description',
    ];

    protected $casts = [
        'amount'        => 'float',
        'ppn_amount'    => 'float',
        'pph_amount'    => 'float',
        'section_order' => 'integer',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id', 'id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_code', 'code');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_code', 'code');
    }

    public function ppnAccount()
    {
        return $this->belongsTo(Account::class, 'ppn_account_code', 'code');
    }

    public function pphAccount()
    {
        return $this->belongsTo(Account::class, 'pph_account_code', 'code');
    }
}
