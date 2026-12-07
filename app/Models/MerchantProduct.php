<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantProduct extends Model
{
    protected $fillable = [
        'merchant_id',
        'store_product_id',
        'reference_store_product_id',
        'name',
        'slug',
        'description',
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
        'attributes',
        'custom_price',
        'custom_ok_price',
        'custom_discount',
        'margin_percent',
        'quantity',
        'supply_status',
        'max_order_limit',
        'vat_rate',
        'attributes',
        'custom_price',
        'custom_ok_price',
        'custom_discount',
        'margin_percent',
        'source_type',
        'reference_store_product_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'custom_price' => 'decimal:2',
        'custom_ok_price' => 'decimal:2',
        'custom_discount' => 'integer',
        'margin_percent' => 'decimal:2',
        'quantity' => 'integer',
        'source_type' => 'string',
        'attributes' => 'array',
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'margin_percent' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'attributes' => 'array',
    ];

    protected $appends = ['effective_price', 'effective_discount', 'profit_amount'];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function storeProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function referenceStoreProduct(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'reference_store_product_id');
    }

    public function getEffectivePriceAttribute(): float
    {
        if ($this->custom_ok_price !== null) {
            return $this->custom_ok_price;
        }
        if ($this->storeProduct && $this->storeProduct->ok_price !== null) {
            return $this->storeProduct->ok_price;
        }
        return $this->price ?? 0;
    }

    public function getEffectiveDiscountAttribute(): int
    {
        if ($this->custom_discount !== null) {
            return $this->custom_discount;
        }
        if ($this->storeProduct && $this->storeProduct->discount_percent !== null) {
            return $this->storeProduct->discount_percent;
        }
        return 0;
    }

    public function getProfitAmountAttribute(): ?float
    {
        $cost = $this->cost_price ?? ($this->storeProduct?->cost_price ?? 0);
        $sell = $this->effective_price;
        if ($cost && $sell > 0) {
            return round($sell - $cost, 2);
        }
        return null;
    }
}