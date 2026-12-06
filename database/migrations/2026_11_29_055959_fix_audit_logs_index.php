<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_auditable_type_auditable_id_index');
            $table->index(['model_type', 'model_id'], 'audit_logs_model_type_model_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('audit_logs_model_type_model_id_index');
            $table->index(['model_type', 'model_id'], 'audit_logs_auditable_type_auditable_id_index');
        });
    }
};
