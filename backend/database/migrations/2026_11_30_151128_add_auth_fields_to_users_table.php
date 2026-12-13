<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Guard idempotency: role/instansi/aktif already exist from 2026_10_05_000001.
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('inovator')->index();
            }
            if (! Schema::hasColumn('users', 'instansi')) {
                $table->string('instansi')->nullable();
            }
            if (! Schema::hasColumn('users', 'aktif')) {
                $table->boolean('aktif')->default(true);
            }
        });
    }

    public function down(): void
    {
        // Only drop `username`, since `role`/`instansi`/`aktif` belong to 2026_10_05_000001.
        if (Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }
    }
};
