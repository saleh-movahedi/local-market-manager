<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('image_url')->nullable();
            $table->string('sku')->nullable()->comment('کد محصول داخلی مرچنت');
            $table->string('barcode')->nullable()->comment('بارکد محصول');
            $table->decimal('price', 15, 2)->default(0)->comment('قیمت فروش');
            $table->decimal('cost_price', 15, 2)->nullable()->comment('بهای تمام‌شده');
            $table->decimal('margin_percent', 5, 2)->nullable()->comment('حاشیه سود (%)');
            $table->unsignedInteger('quantity')->default(0);
            $table->enum('supply_status', ['available', 'unavailable', 'low'])->default('available');
            $table->unsignedInteger('max_order_limit')->default(5);
            $table->decimal('vat_rate', 5, 2)->default(9);
            $table->text('description')->nullable();
            $table->json('attributes')->nullable()->comment('ویژگی‌های محصول (رنگ، سایز، و...)');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['merchant_id', 'name']);
            $table->index(['merchant_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_products');
    }
};