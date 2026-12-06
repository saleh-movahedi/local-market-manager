<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique()->comment('شماره سفارش: ORD-2024-001234');
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->decimal('subtotal', 15, 2)->default(0)->comment('مبلغ کالاها');
            $table->decimal('discount_amount', 15, 2)->default(0)->comment('مبلغ تخفیف');
            $table->decimal('tax_amount', 15, 2)->default(0)->comment('مالیات');
            $table->decimal('shipping_amount', 15, 2)->default(0)->comment('هزینه ارسال');
            $table->decimal('service_fee', 15, 2)->default(0)->comment('هزینه خدمات');
            $table->decimal('courier_fee', 15, 2)->default(0)->comment('هزینه پیک');
            $table->decimal('total_amount', 15, 2)->default(0)->comment('مبلغ نهایی');
            $table->json('shipping_address')->nullable()->comment('آدرس ارسال');
            $table->text('customer_note')->nullable()->comment('توضیح مشتری');
            $table->text('internal_note')->nullable()->comment('یادداشت داخلی');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'status']);
            $table->index(['order_number']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};