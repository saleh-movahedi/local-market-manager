<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('store_product_id')->nullable()->constrained('store_products')->nullOnDelete();
            $table->foreignId('merchant_product_id')->nullable()->constrained('merchant_products')->nullOnDelete();
            $table->foreignId('local_product_id')->nullable()->constrained('local_products')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2)->comment('قیمت واحد پایه');
            $table->decimal('unit_ok_price', 15, 2)->comment('قیمت واحد با تخفیف');
            $table->unsignedSmallInteger('discount_percent')->default(0);
            $table->decimal('line_total', 15, 2)->comment('مبلغ کل سطر');
            $table->enum('status', ['pending', 'confirmed', 'packed', 'shipped', 'delivered', 'cancelled', 'returned'])->default('pending');
            $table->text('note')->nullable()->comment('یادداشت');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};