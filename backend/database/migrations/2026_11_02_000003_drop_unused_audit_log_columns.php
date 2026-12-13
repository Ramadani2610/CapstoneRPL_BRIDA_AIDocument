<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function ($table) {
            $table->dropColumn(['data_sebelum', 'data_sesudah']);
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function ($table) {
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
        });
    }
};
