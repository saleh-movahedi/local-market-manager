<?php

namespace App\Jobs;

use App\Models\Category;
use App\Models\ReferenceStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncCategoriesFromApi implements ShouldQueue
{
    use Queueable;

    public int $referenceStoreId;
    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(int $referenceStoreId)
    {
        $this->referenceStoreId = $referenceStoreId;
    }

    public function handle(): void
    {
        $referenceStore = \App\Models\ReferenceStore::findOrFail($this->referenceStoreId);

        if (!$referenceStore->is_active) {
            \Illuminate\Support\Facades\Log::warning("Reference store {$referenceStore->code} is not active, skipping category sync");
            return;
        }

        $storeCode = $referenceStore->code;

        // دریافت دسته‌بندی‌ها از API orakala
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept' => 'application/json',
            'Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8',
        ])->timeout(30)->get("https://apigateway.okala.com/api/unicorn/v3/categories/nearby?sId={$referenceStore->code}");

        if (!$response->successful()) {
            \Illuminate\Support\Facades\Log::error("Failed to fetch categories for store {$referenceStore->code}: {$response->status()}");
            return;
        }

        $data = $response->json();
        $categories = $data['data']['categories'] ?? $data['data'] ?? [];

        $synced = 0;
        $errors = 0;

        foreach ($categories as $catData) {
            try {
                $this->syncCategory($referenceStore, $catData, null);
                \Illuminate\Support\Facades\Log::info("Category synced: {$catData['name']}");
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Failed to sync category: {$e->getMessage()}");
            }
        }
    }

    private function syncCategory(\App\Models\ReferenceStore $referenceStore, array $catData, ?int $parentId = null): \App\Models\Category
    {
        $category = \App\Models\Category::updateOrCreate(
            ['id' => $catData['id']],
            [
                'name' => $catData['name'],
                'slug' => $catData['slug'] ?? null,
                'level' => $catData['level'] ?? 1,
                'parent_ids' => isset($catData['parentIds']) ? implode(',', $catData['parentIds']) : null,
                'color' => $catData['backgroundColor'] ?? null,
                'display_order' => $catData['displayOrder'] ?? 0,
            ]
        );

        // Handle children recursively
        if (isset($catData['children']) && is_array($catData['children'])) {
            foreach ($catData['children'] as $childData) {
                $this->syncCategory(\App\Models\ReferenceStore::findOrFail($this->referenceStoreId), $childData, $catData['id']);
            }
        }

        return $category;
    }
}