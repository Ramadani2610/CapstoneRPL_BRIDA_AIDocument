
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Guard idempotency: some environments already have these columns.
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
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropColumn([
                'username',
                'role',
                'instansi',
                'aktif',
            ]);
        });
    }
};
