<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mobile')->unique()->comment('شماره موبایل - یکتا');
            $table->string('email')->nullable()->unique();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('national_code')->nullable()->unique()->comment('کد ملی');
            $table->text('address')->nullable()->comment('آدرس کامل');
            $table->string('city')->nullable()->comment('شهر');
            $table->string('province')->nullable()->comment('استان');
            $table->string('postal_code')->nullable()->comment('کد پستی');
            $table->date('birth_date')->nullable()->comment('تاریخ تولد');
            $table->enum('gender', ['male', 'female'])->nullable()->comment('جنسیت');
            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active')->comment('وضعیت مشتری');
            $table->json('notes')->nullable()->comment('یادداشت‌های داخلی');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['mobile']);
            $table->index(['status']);
            $table->index(['city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};