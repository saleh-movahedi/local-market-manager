<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreProduct;
use App\Models\MerchantProduct;
use App\Models\LocalProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['customer', 'items.merchant', 'items.storeProduct.product', 'items.merchantProduct', 'items.localProduct']);

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(20);
        return response()->json($orders);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer', 'items.merchant', 'items.storeProduct.product', 'items.merchantProduct.storeProduct.product', 'items.localProduct']);
        return response()->json($order);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.merchant_id' => 'required|exists:merchants,id',
            'items.*.store_product_id' => 'nullable|exists:store_products,id',
            'items.*.merchant_product_id' => 'nullable|exists:merchant_products,id',
            'items.*.local_product_id' => 'nullable|exists:local_products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'nullable|array',
            'service_fee' => 'nullable|numeric|min:0',
            'courier_fee' => 'nullable|numeric|min:0',
        ]);

        $order = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $subtotal = 0;

            // Get service_fee and courier_fee from merchant settings if not provided
            $merchantIds = collect($request->items)->pluck('merchant_id')->unique();
            $defaultServiceFee = 0;
            $defaultCourierFee = 0;

            if ($merchantIds->count() === 1) {
                $merchant = \App\Models\Merchant::find($merchantIds->first());
                $defaultServiceFee = $merchant->settings['service_fee'] ?? 0;
                $defaultCourierFee = $merchant->settings['courier_fee'] ?? 0;
            }

            $serviceFee = $request->get('service_fee', $defaultServiceFee);
            $courierFee = $request->get('courier_fee', $defaultCourierFee);

            $order = Order::create([
                'order_number' => 'ORD-' . date('Ymd') . '-' . str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'customer_id' => $request->customer_id,
                'status' => 'pending',
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'shipping_amount' => 0,
                'service_fee' => $serviceFee,
                'courier_fee' => $courierFee,
                'total_amount' => 0,
                'shipping_address' => $request->shipping_address ?? [],
            ]);

            foreach ($request->items as $item) {
                $merchantId = $item['merchant_id'];
                $quantity = $item['quantity'];

                if (isset($item['store_product_id'])) {
                    $storeProduct = StoreProduct::findOrFail($item['store_product_id']);
                    $unitOkPrice = $storeProduct->ok_price;
                    $discount = $storeProduct->discount_percent;
                    $unitPrice = $storeProduct->price;
                } elseif (isset($item['merchant_product_id'])) {
                    $merchantProduct = MerchantProduct::with('storeProduct')->findOrFail($item['merchant_product_id']);
                    $unitOkPrice = $merchantProduct->effective_price;
                    $discount = $merchantProduct->effective_discount;
                    $unitPrice = $merchantProduct->custom_price ?? $merchantProduct->storeProduct->price;
                } elseif (isset($item['local_product_id'])) {
                    $localProduct = LocalProduct::findOrFail($item['local_product_id']);
                    $unitOkPrice = $localProduct->price;
                    $discount = 0;
                    $unitPrice = $localProduct->price;
                } else {
                    throw new \Exception('One of store_product_id, merchant_product_id, or local_product_id is required');
                }

                $lineTotal = round($unitOkPrice * $quantity, 2);

                OrderItem::create([
                    'order_id' => $order->id,
                    'merchant_id' => $merchantId,
                    'store_product_id' => $item['store_product_id'] ?? null,
                    'merchant_product_id' => $item['merchant_product_id'] ?? null,
                    'local_product_id' => $item['local_product_id'] ?? null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_ok_price' => $unitOkPrice,
                    'discount_percent' => $discount,
                    'line_total' => $lineTotal,
                ]);

                $subtotal += $lineTotal;
            }

            $taxAmount = round($subtotal * 0.09, 2);
            $totalAmount = round($subtotal + $taxAmount + $serviceFee + $courierFee, 2);

            $order->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'service_fee' => $serviceFee,
                'courier_fee' => $courierFee,
                'total_amount' => $totalAmount,
            ]);

            return $order;
        });

        return response()->json($order->load(['customer', 'items.merchant', 'items.storeProduct.product', 'items.merchantProduct.storeProduct.product', 'items.localProduct']), 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'shipping_address' => 'sometimes|array',
        ]);

        $order->update($request->only(['shipping_address']));
        return response()->json($order->load(['customer', 'items.merchant', 'items.storeProduct.product', 'items.merchantProduct.storeProduct.product', 'items.localProduct']));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,packed,shipped,delivered,cancelled,returned',
        ]);

        $order->update([
            'status' => $request->status,
            'confirmed_at' => $request->status === 'confirmed' ? now() : $order->confirmed_at,
            'delivered_at' => $request->status === 'delivered' ? now() : $order->delivered_at,
        ]);

        return response()->json($order->load(['customer', 'items.merchant', 'items.storeProduct.product', 'items.merchantProduct.storeProduct.product', 'items.localProduct']));
    }

    public function destroy(Order $order): JsonResponse
    {
        if (!in_array($order->status, ['pending', 'cancelled'])) {
            return response()->json(['message' => 'Only pending or cancelled orders can be deleted'], 422);
        }

        $order->delete();
        return response()->json(['message' => 'Order deleted']);
    }
}