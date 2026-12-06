<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReferenceStore;
use App\Models\Category;
use App\Jobs\SyncCategoryProducts;
use App\Jobs\SyncAllStoresProducts;
use App\Jobs\SyncStoreProducts;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    public function index(): JsonResponse
    {
        $stores = ReferenceStore::query()->where('is_active', true)->withCount('products')->get();
        return response()->json($stores);
    }

    public function show(ReferenceStore $store): JsonResponse
    {
        $store->load(['products.product']);
        return response()->json($store);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:reference_stores,code',
            'url' => 'nullable|url|max:500',
            'type' => 'sometimes|string|in:okala,afagh_koroush,custom',
            'meta' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $store = ReferenceStore::create($request->only([
            'name', 'code', 'url', 'type', 'meta', 'is_active'
        ]));

        return response()->json($store, 201);
    }

    public function update(Request $request, ReferenceStore $store): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:reference_stores,code,' . $store->id,
            'url' => 'nullable|url|max:500',
            'type' => 'sometimes|string|in:okala,afagh_koroush,custom',
            'meta' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $store->update($request->only([
            'name', 'code', 'url', 'type', 'meta', 'is_active'
        ]));

        return response()->json($store);
    }

    public function destroy(ReferenceStore $store): JsonResponse
    {
        $store->delete();
        return response()->json(['message' => 'Reference store deleted']);
    }

    public function syncProducts(Request $request, ReferenceStore $store): JsonResponse
    {
        $categories = Category::where('level', 2)->get();

        foreach ($categories as $category) {
            SyncCategoryProducts::dispatch($store->id, $category->id)
                ->onQueue('sync')
                ->delay(now()->addSeconds(rand(1, 10)));
        }

        return response()->json([
            'message' => 'Sync jobs dispatched',
            'reference_store_id' => $store->id,
            'categories_count' => $categories->count()
        ]);
    }

    public function syncAll(): JsonResponse
    {
        SyncAllStoresProducts::dispatch()->onQueue('sync');

        return response()->json([
            'message' => 'Full sync job dispatched'
        ]);
    }

    public function productsCount(ReferenceStore $store): JsonResponse
    {
        return response()->json([
            'reference_store_id' => $store->id,
            'count' => $store->products()->count()
        ]);
    }
}