<?php

namespace App\Models;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use SoftDeletes;

    public $timestamps = false;
    // protected $fillable = ['code', 'name', 'location'];
    protected $fillable = ['code', 'name', 'location', 'pic_name'];
}
