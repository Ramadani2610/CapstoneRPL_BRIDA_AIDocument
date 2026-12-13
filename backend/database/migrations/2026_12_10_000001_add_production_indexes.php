<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan index sekunder untuk query panas di PostgreSQL (FK tidak di-index otomatis).
     */
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'idx_submissions_user_status');
            $table->index(['status', 'submitted_at'], 'idx_submissions_status_submitted');
            $table->index('tahun', 'idx_submissions_tahun');
            $table->index('verifikator_id', 'idx_submissions_verifikator');
        });

        Schema::table('evidences', function (Blueprint $table) {
            $table->index(['submission_id', 'indicator_id'], 'idx_evidences_sub_ind');
            $table->index('status_ocr', 'idx_evidences_status_ocr');
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->index(['submission_id', 'indicator_id'], 'idx_ai_assessments_sub_ind');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'idx_audit_logs_user_created');
            $table->index('aksi', 'idx_audit_logs_aksi');
        });

        Schema::table('submission_status_histories', function (Blueprint $table) {
            $table->index(['submission_id', 'created_at'], 'idx_status_histories_sub_created');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex('idx_submissions_user_status');
            $table->dropIndex('idx_submissions_status_submitted');
            $table->dropIndex('idx_submissions_tahun');
            $table->dropIndex('idx_submissions_verifikator');
        });

        Schema::table('evidences', function (Blueprint $table) {
            $table->dropIndex('idx_evidences_sub_ind');
            $table->dropIndex('idx_evidences_status_ocr');
        });

        Schema::table('ai_assessments', function (Blueprint $table) {
            $table->dropIndex('idx_ai_assessments_sub_ind');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_logs_user_created');
            $table->dropIndex('idx_audit_logs_aksi');
        });

        Schema::table('submission_status_histories', function (Blueprint $table) {
            $table->dropIndex('idx_status_histories_sub_created');
        });
    }
};
