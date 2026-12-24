<?php

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Contact extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'name',
//         'type', // 'Customer' atau 'Supplier'
//         'phone',
//         'email',
//         'address'
//     ];
// }

// namespace App\Models;

// use Illuminate\Database\Eloquent\Model;

// class Contact extends Model
// {
//     public $timestamps = false;

//     protected $fillable = [
//         'name',
//         'type', // 'Customer' atau 'Supplier'
//         'tax_id_type',   // 'NIK' atau 'NPWP'
//         'tax_id_number',
//         'phone',
//         'email',
//         'address',
//     ];
// }

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'type', // 'Customer' atau 'Supplier'
        'tax_id_type',   // 'NIK' atau 'NPWP'
        'tax_id_number',
        'bank_account_number',
        'phone',
        'email',
        'address',
    ];
}
