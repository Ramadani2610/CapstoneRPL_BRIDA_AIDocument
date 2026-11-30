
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

            $table->string('phone', 30)->nullable();

            $table->string('jabatan', 150)->nullable();

            $table->string('nip', 40)->nullable();

            $table->string('profile_photo_path')->nullable();

        });
    }

    /**
     * Menghapus kolom informasi profil.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropColumn([
                'phone',
                'jabatan',
                'nip',
                'profile_photo_path',
            ]);

        });
    }
};
