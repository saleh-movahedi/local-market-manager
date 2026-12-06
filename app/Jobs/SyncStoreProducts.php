<?php

namespace App\Jobs;

use App\Models\ReferenceStore;
use App\Models\Category;
use App\Jobs\SyncCategoryProducts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncStoreProducts implements ShouldQueue
{
    use Queueable;

    public int $referenceStoreId;
    public int $tries = 3;
    public int $timeout = 3600; // 1 hour max

    public function __construct(int $referenceStoreId)
    {
        $this->referenceStoreId = $referenceStoreId;
    }

    public function handle(): void
    {
        $referenceStore = ReferenceStore::findOrFail($this->referenceStoreId);

        if (!$referenceStore->is_active) {
            Log::warning("Reference store {$referenceStore->code} is not active, skipping sync");
            return;
        }

        $categories = Category::where('level', 2)->get();

        foreach ($categories as $category) {
            SyncCategoryProducts::dispatch($this->referenceStoreId, $category->id)
                ->onQueue('sync')
                ->delay(now()->addSeconds(rand(1, 30))); // Stagger requests
        }

        Log::info("Dispatched sync jobs for reference store {$referenceStore->code}", [
            'reference_store_id' => $referenceStore->id,
            'total_categories' => $categories->count(),
        ]);
    }
}