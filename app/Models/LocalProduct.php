<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LocalProduct extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id',
        'name',
        'slug',
        'image_url',
        'sku',
        'barcode',
        'price',
        'cost_price',
        'margin_percent',
        'quantity',
        'supply_status',
        'max_order_limit',
        'vat_rate',
        'description',
        'attributes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'margin_percent' => 'decimal:2',
        'quantity' => 'integer',
        'max_order_limit' => 'integer',
        'vat_rate' => 'decimal:2',
        'attributes' => 'array',
    ];

    protected $appends = ['margin_amount'];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function priceHistories(): MorphMany
    {
        return $this->morphMany(PriceHistory::class, 'priceable');
    }

    public function getMarginAmountAttribute(): ?float
    {
        if ($this->cost_price && $this->price > 0) {
            return round($this->price - $this->cost_price, 2);
        }
        return null;
    }

    public function getMarginPercentCalculatedAttribute(): ?float
    {
        if ($this->cost_price && $this->cost_price > 0 && $this->price > 0) {
            return round((($this->price - $this->cost_price) / $this->cost_price) * 100, 2);
        }
        return null;
    }

    public function getProfitMarginAttribute(): ?float
    {
        if ($this->cost_price && $this->price > 0) {
            return round((($this->price - $this->cost_price) / $this->price) * 100, 2);
        }
        return null;
    }

    public function scopeAvailable($query)
    {
        return $query->where('supply_status', 'available');
    }

    public function scopeLowStock($query, $threshold = 10)
    {
        return $query->where('quantity', '<', $threshold)
            ->where('supply_status', '!=', 'unavailable');
    }
}