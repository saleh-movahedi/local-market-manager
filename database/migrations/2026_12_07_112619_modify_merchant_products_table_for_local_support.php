<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            // Only add columns that don't exist yet
            if (! Schema::hasColumn('merchant_products', 'name')) {
                $table->string('name')->nullable()->after('store_product_id');
            }
            if (! Schema::hasColumn('merchant_products', 'slug')) {
                $table->string('slug')->nullable()->after('name');
            }
            if (! Schema::hasColumn('merchant_products', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (! Schema::hasColumn('merchant_products', 'image_url')) {
                $table->string('image_url')->nullable()->after('description');
            }
            if (! Schema::hasColumn('merchant_products', 'sku')) {
                $table->string('sku')->nullable()->after('image_url');
            }
            if (! Schema::hasColumn('merchant_products', 'barcode')) {
                $table->string('barcode')->nullable()->after('sku');
            }
            if (! Schema::hasColumn('merchant_products', 'price')) {
                $table->decimal('price', 12, 2)->nullable()->after('barcode');
            }
            if (! Schema::hasColumn('merchant_products', 'cost_price')) {
                $table->decimal('cost_price', 12, 2)->nullable()->after('price');
            }
            if (! Schema::hasColumn('merchant_products', 'margin_percent')) {
                $table->decimal('margin_percent', 5, 2)->nullable()->after('cost_price');
            }
            if (! Schema::hasColumn('merchant_products', 'supply_status')) {
                $table->enum('supply_status', ['available', 'unavailable', 'low'])->default('available')->after('margin_percent');
            }
            if (! Schema::hasColumn('merchant_products', 'max_order_limit')) {
                $table->unsignedInteger('max_order_limit')->nullable()->after('supply_status');
            }
            if (! Schema::hasColumn('merchant_products', 'vat_rate')) {
                $table->decimal('vat_rate', 5, 2)->nullable()->after('max_order_limit');
            }
            if (! Schema::hasColumn('merchant_products', 'attributes')) {
                $table->json('attributes')->nullable()->after('vat_rate');
            }
            if (! Schema::hasColumn('merchant_products', 'reference_store_product_id')) {
                $table->foreignId('reference_store_product_id')
                    ->nullable()
                    ->constrained('store_products')
                    ->nullOnDelete()
                    ->after('store_product_id');
            }
            if (! Schema::hasColumn('merchant_products', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('updated_by');
            }
            if (! Schema::hasColumn('merchant_products', 'updated_by')) {
                $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            }

            // Indexes
            $table->index('reference_store_product_id');
            $table->index('name');
            $table->index('slug');
            $table->index('supply_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            $table->dropForeign(['reference_store_product_id']);
            $table->dropColumn([
                'name', 'slug', 'description', 'image_url', 'sku', 'barcode',
                'price', 'cost_price', 'margin_percent', 'supply_status',
                'max_order_limit', 'vat_rate', 'attributes', 'reference_store_product_id',
                'created_by', 'updated_by'
            ]);
        });
    }
};
