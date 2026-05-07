<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Holding extends Model
{
    protected $fillable = [
        'user_id', 'asset_id', 'quantity', 'avg_cost', 'purchased_at',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'avg_cost' => 'decimal:2',
        'purchased_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function getCurrentValueAttributes(): float
    {
        return (float) ($this->quantity * $this->asset->current_price);
    }

    public function getCostBasisAttribute(): float
    {
        return (float) ($this->quantity * $this->avg_cost);
    }

    public function getUnrealizedPnlAttribute(): float
    {
        return $this->current_value - $this->cost_basis;
    }

    public function getUnrealizedPnlPercentAttribute(): float
    {
        return $this->cost_basis > 0
            ? round(($this->unrealized_pnl / $this->cost_basis) * 100, 2)
            : 0.0;
    }
}
