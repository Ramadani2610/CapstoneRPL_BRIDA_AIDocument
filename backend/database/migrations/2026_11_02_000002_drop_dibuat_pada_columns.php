<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['ai_assessments', 'audit_logs', 'submission_status_histories'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasColumn($table, 'dibuat_pada')) {
                continue;
            }

            DB::table($table)
                ->whereNotNull('dibuat_pada')
                ->whereNull('created_at')
                ->update(['created_at' => DB::raw('dibuat_pada')]);

            Schema::table($table, function ($t) {
                $t->dropColumn('dibuat_pada');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'dibuat_pada')) {
                continue;
            }

            Schema::table($table, function ($t) {
                $t->timestamp('dibuat_pada')->nullable();
            });

            DB::table($table)
                ->whereNotNull('created_at')
                ->update(['dibuat_pada' => DB::raw('created_at')]);
        }
    }
};
