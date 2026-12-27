<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pgate extends Model
{
    use HasFactory;

    protected $table = 'tbl_pgate';
    protected $primaryKey = 'id_pgat';
    public $timestamps = false;

    protected $fillable = [
        'id_pgat',
        'provider',
        'tclientkey',
        'tserverkey',
        'mode',
        'duitku_merchant_code',
        'duitku_api_key',
        'duitku_mode',
        'duitku_qris_method',
        'duitku_va_method',
        'duitku_retail_method',
    ];
}
