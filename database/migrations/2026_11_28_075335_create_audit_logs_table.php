<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->comment('کاربر انجام‌دهنده');
            $table->string('action')->comment('عملیات: create, update, delete, sync, etc');
            $table->string('model_type')->comment('مدل مورد تغییر');
            $table->unsignedBigInteger('model_id')->nullable();
            $table->json('old_values')->nullable()->comment('مقادیر قبل از تغییر');
            $table->json('new_values')->nullable()->comment('مقادیر بعد از تغییر');
            $table->text('description')->nullable()->comment('توضیح کاربر');
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};