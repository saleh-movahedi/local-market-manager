<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\LocalProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReferenceStore;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreProduct;
use App\Models\MerchantProduct;
use App\Models\Settlement;
use App\Models\LedgerEntry;
use App\Models\PriceHistory;
use App\Models\AuditLog;

class FilamentResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        \Spatie\Permission\Models\Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $permissions = \Spatie\Permission\Models\Permission::all();
        \Spatie\Permission\Models\Role::findByName('super_admin', 'web')->givePermissionTo($permissions);
        $this->user->assignRole('super_admin');
        $this->actingAs($this->user);

        // Bypass Filament's auth for testing
        $this->withoutMiddleware(\Filament\Http\Middleware\Authenticate::class);

        // Create test data manually since not all models have factories
        $this->customer = Customer::create([
            'name' => 'Test Customer',
            'mobile' => '09123456789',
            'status' => 'active',
        ]);

        $this->merchant = Merchant::create([
            'name' => 'Test Merchant',
            'code' => 'TM-001',
            'address' => 'Test Address',
            'settings' => ['service_fee' => 15000, 'courier_fee' => 10000, 'commission_rate' => 0.10],
            'is_active' => true,
        ]);

        $this->referenceStore = ReferenceStore::create([
            'name' => 'Test Reference Store',
            'code' => 'TRS-001',
            'type' => 'okala',
            'is_active' => true,
        ]);

        $this->category = Category::create([
            'name' => 'Test Category',
            'level' => 1,
        ]);

        $this->product = Product::create([
            'name' => 'Test Product',
        ]);

        $this->storeProduct = StoreProduct::create([
            'reference_store_id' => $this->referenceStore->id,
            'product_id' => $this->product->id,
            'price' => 100000,
            'ok_price' => 90000,
            'discount_percent' => 10,
            'quantity' => 50,
            'supply_status' => 'available',
        ]);

        $this->localProduct = LocalProduct::create([
            'merchant_id' => $this->merchant->id,
            'name' => 'Test Local Product',
            'slug' => 'test-local-product',
            'price' => 50000,
            'quantity' => 100,
            'supply_status' => 'available',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $this->merchantProduct = MerchantProduct::create([
            'merchant_id' => $this->merchant->id,
            'store_product_id' => $this->storeProduct->id,
            'quantity' => 20,
        ]);

        $this->order = Order::create([
            'order_number' => 'ORD-TEST-' . time(),
            'customer_id' => $this->customer->id,
            'status' => 'pending',
            'subtotal' => 100000,
            'tax_amount' => 9000,
            'service_fee' => 15000,
            'courier_fee' => 10000,
            'total_amount' => 134000,
        ]);

        $this->orderItem = OrderItem::create([
            'order_id' => $this->order->id,
            'merchant_id' => $this->merchant->id,
            'local_product_id' => $this->localProduct->id,
            'quantity' => 2,
            'unit_price' => 50000,
            'unit_ok_price' => 50000,
            'line_total' => 100000,
        ]);

        $this->settlement = Settlement::create([
            'merchant_id' => $this->merchant->id,
            'period_start' => now()->startOfWeek(),
            'period_end' => now()->endOfWeek(),
            'total_sales' => 100000,
            'total_commission' => 10000,
            'net_payable' => 90000,
            'status' => 'draft',
        ]);

        $this->ledgerEntry = LedgerEntry::create([
            'merchant_id' => $this->merchant->id,
            'type' => 'sale',
            'amount' => 100000,
            'balance_after' => 100000,
            'occurred_at' => now(),
        ]);

        $this->priceHistory = PriceHistory::create([
            'priceable_type' => LocalProduct::class,
            'priceable_id' => $this->localProduct->id,
            'price' => 50000,
            'changed_by' => $this->user->id,
        ]);

        $this->auditLog = AuditLog::create([
            'user_id' => $this->user->id,
            'action' => 'create',
            'model_type' => LocalProduct::class,
            'model_id' => $this->localProduct->id,
        ]);
    }

    public function test_customer_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.customers.index'));
        $response->assertStatus(200);
        $response->assertSee('مشتریان');
    }

    public function test_customer_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.customers.create'));
        $response->assertStatus(200);
        $response->assertSee('نام کامل');
    }

    public function test_customer_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.customers.edit', $this->customer));
        $response->assertStatus(200);
        $response->assertSee($this->customer->name);
    }


    public function test_merchant_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchants.index'));
        $response->assertStatus(200);
        $response->assertSee('فروشندگان');
    }

    public function test_merchant_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchants.create'));
        $response->assertStatus(200);
        $response->assertSee('نام فروشنده');
    }

    public function test_merchant_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchants.edit', $this->merchant));
        $response->assertStatus(200);
        $response->assertSee($this->merchant->name);
    }

    public function test_merchant_product_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchant-products.index'));
        $response->assertStatus(200);
        $response->assertSee('محصولات فروشندگان');
    }

    public function test_merchant_product_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchant-products.create'));
        $response->assertStatus(200);
        $response->assertSee('فروشنده');
        $response->assertSee('محصول از فروشگاه مرجع');
    }

    public function test_merchant_product_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.merchant-products.edit', $this->merchantProduct));
        $response->assertStatus(200);
    }

    public function test_local_product_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.local-products.index'));
        $response->assertStatus(200);
        $response->assertSee('کالای محلی');
    }

    public function test_local_product_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.local-products.create'));
        $response->assertStatus(200);
        $response->assertSee('نام محصول');
    }

    public function test_local_product_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.local-products.edit', $this->localProduct));
        $response->assertStatus(200);
        $response->assertSee($this->localProduct->name);
    }

    public function test_order_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.orders.index'));
        $response->assertStatus(200);
        $response->assertSee('سفارشات');
    }

    public function test_order_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.orders.create'));
        $response->assertStatus(200);
        $response->assertSee('مشتری');
    }

    public function test_order_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.orders.edit', $this->order));
        $response->assertStatus(200);
        $response->assertSee('مشتری');
    }

    public function test_reference_store_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.reference-stores.index'));
        $response->assertStatus(200);
        $response->assertSee('فروشگاه‌های مرجع');
    }

    public function test_reference_store_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.reference-stores.create'));
        $response->assertStatus(200);
        $response->assertSee('نام فروشگاه');
    }

    public function test_reference_store_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.reference-stores.edit', $this->referenceStore));
        $response->assertStatus(200);
        $response->assertSee($this->referenceStore->name);
    }

    public function test_product_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.products.index'));
        $response->assertStatus(200);
        $response->assertSee('کالای پایه');
    }

    public function test_product_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.products.create'));
        $response->assertStatus(200);
        $response->assertSee('نام محصول');
    }

    public function test_product_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.products.edit', $this->product));
        $response->assertStatus(200);
    }

    public function test_store_product_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.store-products.index'));
        $response->assertStatus(200);
        $response->assertSee('محصولات فروشگاه مرجع');
    }

    public function test_store_product_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.store-products.create'));
        $response->assertStatus(200);
        $response->assertSee('فروشگاه مرجع');
    }

    public function test_store_product_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.store-products.edit', $this->storeProduct));
        $response->assertStatus(200);
    }

    public function test_category_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.categories.index'));
        $response->assertStatus(200);
        $response->assertSee('دسته‌بندی‌ها');
    }

    public function test_category_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.categories.create'));
        $response->assertStatus(200);
        $response->assertSee('نام دسته‌بندی');
    }

    public function test_category_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.categories.edit', $this->category));
        $response->assertStatus(200);
    }

    public function test_settlement_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.settlements.index'));
        $response->assertStatus(200);
        $response->assertSee('تسویه‌حساب‌ها');
    }

    public function test_settlement_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.settlements.create'));
        $response->assertStatus(200);
        $response->assertSee('فروشنده');
    }

    public function test_settlement_resource_edit_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.settlements.edit', $this->settlement));
        $response->assertStatus(200);
    }

    public function test_price_history_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.price-histories.index'));
        $response->assertStatus(200);
    }

    public function test_price_history_resource_create_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.price-histories.create'));
        $response->assertStatus(200);
    }

    public function test_audit_log_resource_index_page_loads(): void
    {
        $response = $this->get(route('filament.admin.resources.audit-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('لاگ‌های تغییرات');
    }
}