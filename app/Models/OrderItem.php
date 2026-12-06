<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_id',
        'merchant_id',
        'store_product_id',
        'merchant_product_id',
        'local_product_id',
        'quantity',
        'unit_price',
        'unit_ok_price',
        'discount_percent',
        'line_total',
        'status',
        'note',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'unit_ok_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'discount_percent' => 'integer',
        'quantity' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function merchantProduct(): BelongsTo
    {
        return $this->belongsTo(MerchantProduct::class);
    }

    public function localProduct(): BelongsTo
    {
        return $this->belongsTo(LocalProduct::class);
    }

    public function getProfitAmountAttribute(): ?float
    {
        $cost = $this->storeProduct?->cost_price ?? $this->localProduct?->cost_price;
        $sell = $this->unit_ok_price;
        if ($cost && $sell > 0) {
            return round(($sell - $cost) * $this->quantity, 2);
        }
        return null;
    }
}