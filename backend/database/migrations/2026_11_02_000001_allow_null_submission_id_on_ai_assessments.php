<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the old FK first: Postgres cannot ALTER a referenced column
        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->dropForeign(['submission_id']);
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->foreignId('submission_id')->nullable()->change();
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->foreign('submission_id')->references('id')->on('submissions')->cascadeOnDelete();
        });

        Schema::table('verificator_decisions', function (Blueprint $table) {
            $table->dropForeign(['ai_assessment_id']);
        });

        Schema::table('verificator_decisions', function (Blueprint $table) {
            $table->foreign('ai_assessment_id')->references('id')->on('ai_assessments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Rows without a submission cannot exist under the old constraint.
        DB::table('ai_assessments')->whereNull('submission_id')->delete();

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->dropForeign(['submission_id']);
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->foreignId('submission_id')->nullable(false)->change();
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->foreign('submission_id')->references('id')->on('submissions')->cascadeOnDelete();
        });

        Schema::table('verificator_decisions', function (Blueprint $table) {
            $table->dropForeign(['ai_assessment_id']);
        });

        Schema::table('verificator_decisions', function (Blueprint $table) {
            $table->foreign('ai_assessment_id')->references('id')->on('ai_assessments')->restrictOnDelete();
        });
    }
};
