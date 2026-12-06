<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique()->comment('کد در سیستم منبع (مثل 6997 در اوکالا)');
            $table->string('url')->nullable()->comment('آدرس کامل فروشگاه در سیستم منبع');
            $table->string('type')->default('okala')->comment('نوع منبع: okala, afagh_koroush, etc');
            $table->json('meta')->nullable()->comment('تنظیمات API، credentials، sync config');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_stores');
    }
};