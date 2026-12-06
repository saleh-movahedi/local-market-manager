<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            // Change period_start/end to just date (daily settlement)
            // Keep as date but logic will be daily
        });
    }

    public function down(): void
    {
        // No structural changes needed
    }
};
