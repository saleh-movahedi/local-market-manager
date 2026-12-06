<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            $table->boolean('is_local')->default(false)->after('supply_status')
                ->comment('آیا این کالا فقط در فروشگاه مرچنت وجود دارد (محصول محلی)');
            $table->text('local_name')->nullable()->after('is_local')
                ->comment('نام محصول به صورت محلی (برای کالای اختصاصی مرچنت)');
            $table->text('local_description')->nullable()->after('local_name');
            $table->string('local_image_url')->nullable()->after('local_description');
            $table->decimal('local_price', 15, 2)->nullable()->after('local_image_url');
            $table->decimal('local_cost_price', 15, 2)->nullable()->after('local_price');
            $table->decimal('local_margin_percent', 5, 2)->nullable()->after('local_cost_price');
        });
    }

    public function down(): void
    {
        Schema::table('merchant_products', function (Blueprint $table) {
            $table->dropColumn([
                'is_local',
                'local_name',
                'local_description',
                'local_image_url',
                'local_price',
                'local_cost_price',
                'local_margin_percent',
            ]);
        });
    }
};
