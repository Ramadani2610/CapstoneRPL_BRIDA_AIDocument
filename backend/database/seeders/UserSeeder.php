<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make((string) env('SEED_PASSWORD', 'password'));

        $akun = [
            [
                'name' => 'Administrator',
                'email' => 'admin@brida.test',
                'role' => User::ROLE_ADMIN,
                'instansi' => 'BRIDA Kota Makassar',
            ],
            [
                'name' => 'Verifikator Satu',
                'email' => 'verifikator@brida.test',
                'role' => User::ROLE_VERIFIKATOR,
                'instansi' => 'BRIDA Kota Makassar',
            ],
            [
                'name' => 'Inovator Satu',
                'email' => 'inovator@brida.test',
                'role' => User::ROLE_INOVATOR,
                'instansi' => 'Dinas Kominfo',
            ],
        ];

        foreach ($akun as $data) {
            // firstOrCreate: aman dijalankan ulang tanpa menimpa kata sandi atau mengaktifkan ulang akun nonaktif.
            User::firstOrCreate(
                ['email' => $data['email']],
                [...$data, 'password' => $password, 'aktif' => true],
            );
        }
    }
}
