<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StoreProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['storeProducts.referenceStore']);

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('reference_store_id')) {
            $query->whereHas('storeProducts', function ($q) use ($request) {
                $q->where('reference_store_id', $request->reference_store_id);
            });
        }

        $products = $query->paginate($request->get('per_page', 20));
        return response()->json($products);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['storeProducts.referenceStore']);
        return response()->json($product);
    }

    public function showInStore(Request $request, $referenceStoreId, Product $product): JsonResponse
    {
        $storeProduct = StoreProduct::where('reference_store_id', $referenceStoreId)
            ->where('product_id', $product->id)
            ->with('product')
            ->firstOrFail();

        return response()->json($storeProduct);
    }
}