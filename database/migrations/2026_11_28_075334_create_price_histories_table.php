<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_histories', function (Blueprint $table) {
            $table->id();
            $table->morphs('priceable'); // local_product_id, local_product_type
            $table->decimal('price', 15, 2)->comment('قیمت در آن لحظه');
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->decimal('margin_percent', 5, 2)->nullable();
            $table->foreignId('changed_by')->constrained('users')->comment('کاربر تغییر‌دهنده');
            $table->text('reason')->nullable()->comment('دلیل تغییر قیمت');
            $table->timestamps();

            $table->index(['priceable_type', 'priceable_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_histories');
    }
};