<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReferenceStore extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'url',
        'type',
        'meta',
        'is_active',
        'last_synced_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'store_products')
            ->withPivot('price', 'ok_price', 'discount_percent', 'quantity', 'supply_status', 'max_order_limit', 'cost_price', 'vat_rate', 'last_synced_at')
            ->withTimestamps();
    }

    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class, 'reference_store_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'reference_store_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}