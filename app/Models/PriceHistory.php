<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    protected $fillable = [
        'priceable_type',
        'priceable_id',
        'price',
        'cost_price',
        'margin_percent',
        'changed_by',
        'reason',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'margin_percent' => 'decimal:2',
    ];

    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getMarginAmountAttribute(): ?float
    {
        if ($this->cost_price && $this->price > 0) {
            return round($this->price - $this->cost_price, 2);
        }
        return null;
    }
}