# Local Market Manager - AI Agent Handoff Document

## Project Overview
**Local Market Manager** - سیستم مدیریت فروشگاه‌های محلی با سینک محصولات از فروشگاه‌های مرجع (اوکالا، افق کوروش) و مدیریت مرچنت‌ها، سفارشات، و تسویه‌حساب.

**Tech Stack:**
- Laravel 13.x (PHP 8.5)
- Filament 3.x (Admin Panel)
- Livewire 3 (Real-time UI)
- SQLite (Development) / PostgreSQL (Production ready)
- Redis (Queue/Horizon) - Optional
- Livewire 3 (Real-time UI components)
- Filament 3 (Admin Panel)

---

## 🏗 معماری دیتابیس (11 جدول)

### مدل‌ها و روابط:
```
ReferenceStore (فروشگاه‌های مرجع/منبع: اوکالا، افق کوروش)
    │
    ├── hasMany → StoreProduct (قیمت/موجودی در فروشگاه مرجع)
    └── hasMany → Order (سفارشات از این فروشگاه مرجع)

Merchant (فروشگاه‌های ما/مرچنت‌ها)
    ├── hasMany → MerchantProduct (کالای اختصاصی مرچنت)
    └── hasMany → Order (سفارشات مرچنت)

Product (محصولات پایه - store-agnostic)
    ├── belongsToMany → ReferenceStore (via store_products)
    └── hasMany → LocalProduct (کالای محلی مرچنت)

LocalProduct (کالای منحصر به فرد مرچنت)
    └── belongsTo Merchant

MerchantProduct (قیمت/موجودی سفارشی مرچنت)
    └── belongsTo Merchant + StoreProduct

Category (دسته‌بندی درختی - Level 1/2)
    └── self-referencing (parent_ids)

Order → OrderItem
    ├── belongsTo Customer
    ├── belongsTo Merchant
    ├── belongsTo ReferenceStore (reference_store_id)
    └── hasMany OrderItem

MerchantProduct (قیمت/موجودی سفارشی مرچنت)
    └── belongsTo Merchant + StoreProduct

Category (دسته‌بندی درختی - Level 1/2)
    └── self-referencing (parent_ids)

Order → OrderItem
    ├── belongsTo Customer
    ├── belongsTo Merchant
    ├── belongsTo ReferenceStore (reference_store_id)
    └── hasMany OrderItem

LedgerEntry (حسابداری - Polymorphic)
    ├── morphTo reference (Order, Settlement, etc)
    ├── belongsTo Merchant

Settlement (تسویه‌حساب هفتگی)
    └── belongsTo Merchant

PriceHistory (تاریخچه قیمت - Polymorphic)
    └── morphTo priceable (LocalProduct/StoreProduct)

AuditLog (لاگ تغییرات - Polymorphic)
    └── morphTo auditable
```

---

## 🔑 مدل‌های کلیدی و روابط

### ReferenceStore (فروشگاه‌های مرجع/منبع)
```php
// فروشگاه‌های مرجع مثل اوکالا (6997)، افق کوروش (51628)
- code (unique): کد در سیستم منبع
- name, url, type (okala, afagh_koroush, custom)
- is_active, last_synced_at
- hasMany: StoreProduct, Order
```

### Store (فروشگاه مرجع - محصولات و قیمت)
```php
// محصولات در هر فروشگاه مرجع با قیمت/موجودی
ReferenceStore -> hasMany StoreProduct
Product <- belongsToMany ReferenceStore (via store_products)

StoreProduct fields:
- reference_store_id, product_id
- price, ok_price, discount_percent
- quantity, supply_status, max_order_limit
- cost_price, vat_rate, last_synced_at
```

### Merchant (مرچنت‌های ما)
```php
// فروشگاه‌های ما (لبنیات آذربایجان)
- name, code, address, phone
- settings (margin_percent, commission_rate, etc)
- hasMany: MerchantProduct, Order, Settlement
```

### LocalProduct (کالای منحصر به فرد مرچنت)
```php
// کالایی که فقط در مرچنت ما وجود دارد (مثل ماست سنتی)
- merchant_id, name, sku, barcode
- price, cost_price, margin_percent
- quantity, supply_status
- attributes (JSON)
```

### Order (سفارش)
```php
// فیلدهای مهم:
- order_number, customer_id, merchant_id, reference_store_id
- status (pending/confirmed/packed/shipped/delivered/cancelled/returned)
- subtotal, discount_amount, tax_amount, shipping_amount, total_amount
- status: pending/confirmed/packed/shipped/delivered/cancelled/returned
```

---

## 🔄 جاب‌های صف (Queue Jobs)

| Job | توضیح | Queue |
|-----|-------|-------|
| `SyncCategoriesFromApi` | سینک دسته‌بندی‌ها از API اوکالا | sync |
| `SyncStoreProducts` | dispatch برای همه دسته‌بندی یک فروشگاه مرجع | sync |
| `SyncCategoryProducts` | سینک محصولات یک دسته‌بندی در یک فروشگاه مرجع | sync |
| `CalculateSettlements` | محاسبه تسویه‌حساب هفتگی مرچنت‌ها | financial |
| `CalculateWeeklySettlements` | کرون‌جاب هفتگی تسویه‌حساب | scheduler |

**صف‌ها:**
- `sync` - سینک محصولات/دسته‌بندی‌ها
- `financial` - تسویه‌حساب، لجر
- `default` - بقیه

---

## 🔄 فرآیند سینک (Sync Flow)

```
1. SyncCategoriesFromApi (per reference store)
   └── دریافت دسته‌بندی‌ها از API اوکالا
   └── updateOrCreate Category (recursive for children)

2. SyncStoreProducts (per ReferenceStore)
   └── Dispatch SyncCategoryProducts for each level-2 category

3. SyncCategoryProducts (per ReferenceStore + Category)
   → GET /api/unicorn/v2/products/store/{storeCode}?pC_Id={catId}&slug={slug}
   → updateOrCreate Product (master)
   → StoreProduct::updateOrCreate (price, ok_price, discount, qty, status)
```

---

## 🌐 API Endpoints کلیدی

| Endpoint | توضیح |
|----------|-------|
| `GET /api/reference-stores` | لیست فروشگاه‌های مرجع |
| `POST /api/reference-stores/{id}/sync` | سینک تمام دسته‌بندی‌ها |
| `POST /api/categories/{id}/sync` | سینک محصولات یک دسته |
| `POST /api/categories/sync-all` | سینک همه دسته‌بندی‌ها |
| `GET /api/comparison?store1=51628&store2=6997` | مقایسه قیمت دو فروشگاه |
| `GET /api/sync-progress/{storeId}/stream` | SSE real-time progress |
| `GET /api/sync-progress/{storeId}/progress` | JSON progress |

---

## 🎯 صفحات Filament کلیدی

| Resource | مسیر | قابلیت |
|----------|------|---------|
| ReferenceStore | `/admin/reference-stores` | CRUD + دکمه Sync + Import from URL |
| StoreProduct | `/admin/store-products` | مدیریت محصولات در فروشگاه‌ها |
| Merchant | `/admin/merchants` | CRUD مرچنت‌ها |
| MerchantProduct | `/admin/merchant-products` | قیمت/موجودی سفارشی مرچنت |
| LocalProduct | `/admin/local-products` | کالای اختصاصی مرچنت |
| Order | `/admin/orders` | مدیریت سفارشات |
| Order (Relation) | ItemsRelationManager | آیتم‌های سفارش |
| Category | `/admin/categories` | CRUD + Sync |
| Order | `/admin/orders` | مدیریت سفارشات |
| Settlement | `/admin/settlements` | تسویه‌حساب |

---

## 🔄 صفحات سفارشی (Custom Pages)

### ViewReferenceStore (`/admin/reference-stores/{id}`)
- نمایش اطلاعات فروشگاه مرجع
- دکمه **"سینک محصولات"** → مودال انتخاب دسته‌بندی‌ها → Redirect به `/admin/reference-stores/{id}/sync`

### SyncProgress (`/admin/reference-stores/{id}/sync`)
- **Livewire Component** + **SSE (Server-Sent Events)**
- انتخاب دسته‌بندی‌ها (checkbox + Shift+Click range select)
- Real-time Progress Bar + Live Logs
- دکمه "شروع سینک" → Dispatch `SyncStoreProducts` job

---

## 🔌 API Endpoints مهم

| Endpoint | Method | توضیح |
|----------|--------|-------|
| `GET /api/reference-stores` | GET | لیست فروشگاه‌های مرجع |
| `POST /api/reference-stores/{id}/sync` | POST | سینک تمام دسته‌بندی‌ها |
| `POST /api/categories/{id}/sync` | POST | سینک یک دسته‌بندی |
| `GET /api/sync-progress/{storeId}/stream` | GET | SSE Stream (real-time) |
| `GET /api/sync-progress/{id}/progress` | GET | JSON progress |
| `GET /api/comparison?store1=51628&store2=6997` | GET | مقایسه قیمت دو فروشگاه |
| `POST /api/categories/{id}/sync` | POST | سینک یک دسته‌بندی |
| `POST /api/categories/sync-all` | POST | سینک همه دسته‌بندی‌ها |

---

## ⚙️ صف‌ها و جاب‌ها

```bash
# اجرای worker
php artisan queue:work --queue=sync,financial,default

# پردازش همه صف‌ها
php artisan queue:work --queue=sync,financial,default --stop-when-empty

# Horizon (اگر Redis نصب باشد)
php artisan horizon
```

**صف‌ها:**
| صف | جاب‌ها |
|-----|--------|
| `sync` | SyncCategoryProducts, SyncStoreProducts, SyncCategoriesFromApi |
| `financial` | CalculateSettlements, CalculateWeeklySettlements |
| `default` | بقیه جاب‌ها |

---

## 🔐 لاگین و دسترسی

**Admin Panel:** `http://127.0.0.1:8000/admin`
- **Email:** `admin@local-market.com`
- **Password:** `admin123456`

---

## 🗂 ساختار پوشه‌های مهم

```
app/
├── Filament/Resources/
│   ├── ReferenceStoreResource/     # فروشگاه‌های مرجع + Sync
│   ├── StoreProductResource/       # مدیریت محصولات فروشگاه
│   ├── MerchantResource/           # مرچنت‌ها
│   ├── MerchantProductResource/    # محصولات مرچنت
│   ├── LocalProductResource/       # کالای منحصر به فرد
│   ├── CategoryResource/           # دسته‌بندی‌ها + Sync
│   ├── OrderResource/              # سفارشات
│   ├── MerchantResource/           # مرچنت‌ها
│   └── ... (Order, Settlement, etc.)
├── Jobs/
│   ├── SyncCategoryProducts.php      # سینک یک دسته
│   ├── SyncStoreProducts.php         #.dispatch همه دسته‌های یک فروشگاه
│   ├── SyncAllStoresProducts.php     # تمام فروشگاه‌ها
│   ├── SyncCategoriesFromApi.php     # سینک دسته‌بندی‌ها از API
│   └── SyncCategoriesFromApi.php     # (legacy)
├── Services/
│   └── OkalaStoreService.php         # استخراج اطلاعات فروشگاه از URL
├── Http/Controllers/Api/
│   ├── SyncProgressController.php    # SSE endpoint
│   └── ComparisonController.php      # مقایسه قیمت
└── Livewire/
    └── SyncProgress.php              # Livewire component for SSE UI
```

---

## 🔧 دستورات پرکاربرد

```bash
# پاک کردن کش
php artisan optimize:clear

# اجرای صف (Terminal جداگانه)
php artisan queue:work --queue=sync,financial,default

# اجرای همه صف‌ها (daemon)
php artisan queue:work --queue=sync,financial,default --daemon

# Horizon (اگر Redis نصب باشد)
php artisan horizon

#Scheduler (Cron)
php artisan schedule:work

# پاک کردن کش
php artisan optimize:clear

# تست‌ها
php artisan test

# Sync دستی
php artisan queue:work --queue=sync,financial,default --stop-when-empty
```

---

## 🔧 Environment Variables (.env)

```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=local_market
# DB_USERNAME=postgres
# DB_PASSWORD=secret

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

QUEUE_CONNECTION=database
# QUEUE_CONNECTION=redis

CACHE_STORE=database
# CACHE_STORE=redis
```

---

## 📝 نکات مهم برای ایجنت‌های بعدی

1. **معماری:** `Store` حذف شده → `ReferenceStore` (منبع) + `Merchant` (ما) + `LocalProduct` (کالای اختصاصی)
2. **StoreProduct** حالا `reference_store_id` داره (نه `store_id`)
3. **Order** از `reference_store_id` استفاده می‌کنه (نه `store_id`)
4. **Store حذف شده** - جدول `stores` دراپ شده
3. **Sync** بر پایه `ReferenceStore` (فروشگاه مرجع) کار می‌کنه
4. **API Sync** از `apigateway.okala.com` - endpointهای مختلف تست شده
5. **SSE** برای real-time progress در `/admin/reference-stores/{id}/sync`
6. **Queue** روی `database` driver کار می‌کنه (Redis optional)

---

## 🚀 Quick Start برای ایجنت جدید

```bash
cd /home/smovahedi/projects/local-market-manager-laravel
php artisan optimize:clear
php artisan queue:work --queue=sync,financial,default
# در ترمینال دیگر:
php artisan serve --host=0.0.0.0 --port=8000
```

**Login:** `admin@local-market.com` / `admin123456`
**Admin Panel:** `http://127.0.0.1:8000/admin`

---

**GitHub:** https://github.com/saleh-movahedi/local-market-manager

---

*Last Updated: 2026-11-29 | Project: Local Market Manager v2*
*Location: /home/smovahedi/projects/local-market-manager-laravel*