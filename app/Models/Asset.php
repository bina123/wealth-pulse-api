<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    protected $fillable = [
        'symbol', 'name', 'asset_class', 'currency', 'current_price', 'price_updated_at',
    ];

    protected $casts = [
        'current_price' => 'decimal:2',
        'price_updated_at' => 'datetime',
    ];

    public function holdings(): HasMany
    {
        return $this->hasMany(Holding::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }
}
