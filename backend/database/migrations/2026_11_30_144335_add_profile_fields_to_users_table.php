<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom informasi profil pengguna.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (! Schema::hasColumn('users', 'jabatan')) {
                $table->string('jabatan', 150)->nullable();
            }
            if (! Schema::hasColumn('users', 'nip')) {
                $table->string('nip', 40)->nullable();
            }
            if (! Schema::hasColumn('users', 'profile_photo_path')) {
                $table->string('profile_photo_path')->nullable();
            }
        });
    }

    /**
     * Menghapus kolom informasi profil.
     */
    public function down(): void
    {
        $kolom = array_values(array_filter(
            ['phone', 'jabatan', 'nip', 'profile_photo_path'],
            fn (string $col) => Schema::hasColumn('users', $col)
        ));

        if ($kolom !== []) {
            Schema::table('users', function (Blueprint $table) use ($kolom) {
                $table->dropColumn($kolom);
            });
        }
    }
};
