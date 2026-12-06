<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            $table->enum('source_type', ['synced', 'custom'])
                ->default('synced')
                ->comment('منبع محصول: synced=از فروشگاه مرجع، custom=اضافه شده دستی')
                ->after('store_product_id');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            $table->dropColumn('source_type');
        });
    }
};