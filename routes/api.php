<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\MerchantProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SettlementController;
use App\Http\Controllers\Api\ComparisonController;
use App\Http\Controllers\Api\SyncProgressController;
use App\Http\Controllers\Api\CustomerController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Reference Stores (فروشگاه‌های مرجع/منبع داده)
Route::apiResource('reference-stores', StoreController::class)->only(['index', 'show', 'store', 'update', 'destroy'])->names('reference-stores');
Route::post('reference-stores/{reference_store}/sync', [StoreController::class, 'syncProducts'])->name('reference-stores.sync');
Route::post('reference-stores/sync-all', [StoreController::class, 'syncAll'])->name('reference-stores.sync-all');

// Products
Route::apiResource('products', ProductController::class)->only(['index', 'show'])->names('api.products');

// Reference Store Products
Route::prefix('reference-stores/{reference_store}')->group(function () {
    Route::apiResource('products', ProductController::class)->only(['index', 'show'])->names('reference-store.products');
    Route::get('products/{product}', [ProductController::class, 'showInStore'])->name('reference-store.products.show');
});

// Categories
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::get('categories/{category}/products', [CategoryController::class, 'products']);
Route::post('categories/{category}/sync', [CategoryController::class, 'syncProducts'])->name('categories.sync');
Route::post('categories/sync-all', [CategoryController::class, 'syncAll'])->name('categories.sync-all');

// Merchants
Route::apiResource('merchants', MerchantController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::prefix('merchants/{merchant}')->group(function () {
    Route::apiResource('products', MerchantProductController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::get('orders', [MerchantController::class, 'orders']);
    Route::get('ledger', [MerchantController::class, 'ledger']);
    Route::get('settlements', [MerchantController::class, 'settlements']);
    Route::get('balance', [MerchantController::class, 'balance']);
});

// Customers
Route::apiResource('customers', CustomerController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::get('customers/{customer}/orders', [CustomerController::class, 'orders'])->name('customers.orders');

// Orders
Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store', 'update']);
Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);

// Settlements
Route::apiResource('settlements', SettlementController::class)->only(['index', 'show']);
Route::post('settlements/{settlement}/confirm', [SettlementController::class, 'confirm']);
Route::patch('settlements/{settlement}/pay', [SettlementController::class, 'markAsPaid']);

// Comparison API
Route::get('comparison', [ComparisonController::class, 'compare']);
Route::get('reference-stores', [StoreController::class, 'index']);
Route::get('reference-stores/{reference_store}/products/count', [StoreController::class, 'productsCount']);

// Sync Progress
Route::get('sync-progress/{reference_store_id}', [SyncProgressController::class, 'stream'])->name('sync.stream');
Route::get('sync-progress/{reference_store_id}/progress', [SyncProgressController::class, 'getProgress']);