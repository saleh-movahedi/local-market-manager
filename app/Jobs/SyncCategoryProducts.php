<?php

namespace App\Jobs;

use App\Models\ReferenceStore;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreProduct;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncCategoryProducts implements ShouldQueue
{
    use Queueable;

    public int $referenceStoreId;
    public int $categoryId;
    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(int $referenceStoreId, int $categoryId)
    {
        $this->referenceStoreId = $referenceStoreId;
        $this->categoryId = $categoryId;
    }

    public function handle(): void
    {
        $referenceStore = \App\Models\ReferenceStore::findOrFail($this->referenceStoreId);
        $category = \App\Models\Category::findOrFail($this->categoryId);

        if (!$referenceStore->is_active) {
            Log::warning("Reference store {$referenceStore->code} is not active, skipping sync");
            return;
        }

        $cacheKey = "sync_progress_{$referenceStore->id}";

        // Initialize progress cache
        $totalCategories = 1; // This job handles 1 category
        $this->updateProgressCache($referenceStore->id, [
            'total_categories' => 1,
            'synced_count' => 0,
            'failed_count' => 0,
            'current_category' => $category->name,
            'is_syncing' => true,
            'logs' => ["شروع سینک: {$category->name}"],
        ]);

        $response = Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'Accept' => 'application/json',
            'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
        ])->timeout(30)->get("https://apigateway.okala.com/api/unicorn/v2/products/store/{$referenceStore->code}", [
            'pC_Id' => $category->id,
            'slug' => $category->slug,
        ]);

        if (!$response->successful()) {
            Log::error("Failed to fetch products for reference store {$referenceStore->code} category {$category->name}: {$response->status()}");
            $this->updateProgressCache($referenceStore->id, [
                'is_syncing' => false,
                'failed_count' => 1,
                'logs' => ["خطا در دریافت محصولات: {$response->status()}"],
            ]);
            return;
        }

        $products = $response->json('data') ?? [];
        $synced = 0;
        $errors = 0;

        foreach ($products as $p) {
            try {
                DB::transaction(function () use ($p, $referenceStore, &$synced) {
                    // Master product
                    $product = \App\Models\Product::updateOrCreate(
                        ['id' => $p['id']],
                        [
                            'name' => $p['name'],
                            'slug' => $p['slug'] ?? null,
                            'description' => null,
                            'image_url' => $p['imageUrl'] ?? null,
                            'master_product_id' => $p['masterProductId'] ?? null,
                            'doc_rank_t' => $p['docRankT'] ?? null,
                            'is_bundle' => $p['isBundle'] ?? false,
                            'attributes' => $p['attributes'] ?? null,
                        ]
                    );

                    // Reference store product (financial data)
                    \App\Models\StoreProduct::updateOrCreate(
                        ['reference_store_id' => $referenceStore->id, 'product_id' => $product->id],
                        [
                            'price' => $p['price'] ?? 0,
                            'ok_price' => $p['okPrice'] ?? $p['price'] ?? 0,
                            'discount_percent' => $p['discountPercent'] ?? 0,
                            'quantity' => $p['quantity'] ?? 0,
                            'supply_status' => match($p['supplyStatus'] ?? 1) {
                                1 => 'available', 2 => 'unavailable', default => 'low'
                            },
                            'max_order_limit' => $p['maxOrderLimit'] ?? 5,
                            'cost_price' => null,
                            'vat_rate' => 9,
                            'last_synced_at' => now(),
                        ]
                    );
                    $synced++;
                });
            } catch (\Exception $e) {
                $errors++;
                Log::error("Failed to sync product {$p['id']}: {$e->getMessage()}");
            }
        }

        $category->update(['last_synced_at' => now()]);

        // Update progress cache with final results
        $this->updateProgressCache($referenceStore->id, [
            'synced_count' => $synced,
            'failed_count' => $errors,
            'is_syncing' => false,
            'current_category' => 'تمام شد ✅',
            'logs' => array_merge(
                ["شروع سینک: {$category->name}"],
                ["✅ {$synced} محصول سینک شد"],
                $errors > 0 ? ["❌ {$errors} خطا رخ داد"] : []
            ),
        ]);

        Log::info("Synced {$synced} products for reference store {$referenceStore->code} category {$category->name}", [
            'reference_store_id' => $referenceStore->id,
            'category_id' => $category->id,
            'synced' => $synced,
            'errors' => $errors,
        ]);
    }

    protected function updateProgressCache(int $storeId, array $updates): void
    {
        $cacheKey = "sync_progress_{$storeId}";
        $current = Cache::get($cacheKey, [
            'percent' => 0,
            'current_category' => 'منتظر شروع...',
            'synced_count' => 0,
            'failed_count' => 0,
            'total_categories' => 1,
            'logs' => [],
            'is_syncing' => false,
        ]);

        $merged = array_merge($current, $updates);

        // Calculate percent
        if ($merged['total_categories'] > 0) {
            $merged['percent'] = $merged['total_categories'] > 0
                ? min(100, round(($merged['synced_count'] / max(1, $merged['total_categories'])) * 100))
                : 0;
        }

        // Keep only last 20 logs
        if (isset($merged['logs']) && count($merged['logs']) > 20) {
            $merged['logs'] = array_slice($merged['logs'], -20);
        }

        Cache::put($cacheKey, $merged, now()->addHours(24));
    }
}