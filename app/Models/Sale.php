<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'total',
        'discount_percent',
        'discount_value',
        'profit',
        'paid_at',
    ];

    public function items(): HasMany {
        return $this->hasMany(SaleItem::class);
    }

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }
}
