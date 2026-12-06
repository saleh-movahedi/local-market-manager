<?php

namespace App\Jobs;

use App\Models\ReferenceStore;
use App\Models\Category;
use App\Jobs\SyncCategoryProducts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncAllStoresProducts implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 3600; // 1 hour max

    public function handle(): void
    {
        $referenceStores = ReferenceStore::active()->get();

        foreach ($referenceStores as $referenceStore) {
            $categories = Category::where('level', 2)->get(); // زیرمجموعه‌ها

            foreach ($categories as $category) {
                SyncCategoryProducts::dispatch($referenceStore->id, $category->id)
                    ->onQueue('sync')
                    ->delay(now()->addSeconds(rand(1, 30))); // Stagger requests
            }
        }

        Log::info("Dispatched sync jobs for all reference stores", [
            'stores_count' => $referenceStores->count(),
            'categories_count' => Category::where('level', 2)->count(),
        ]);
    }
}