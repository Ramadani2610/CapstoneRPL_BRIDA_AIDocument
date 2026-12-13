<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->boolean('is_latest')->default(true)->after('keluaran_mentah');
            $table->index(['submission_id', 'is_latest', 'indicator_id'], 'ai_assessments_sub_latest_ind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->dropIndex('ai_assessments_sub_latest_ind_idx');
            $table->dropColumn('is_latest');
        });
    }
};
