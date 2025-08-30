<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'barcode',
        'cost_price', 'sell_price',
        'price', // optional legacy, biar aman kalau masih ada kolom lama
        'stock'
    ];
}
