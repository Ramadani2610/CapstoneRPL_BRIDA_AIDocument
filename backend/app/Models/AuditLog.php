<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    /**
     * Klasifikasi entitas audit beserta label tampilannya.
     * Satu sumber untuk controller dan badge dashboard, supaya tidak melenceng.
     */
    public const JENIS = [
        'auth' => 'Autentikasi',
        'pengguna' => 'Kelola pengguna',
        'indikator' => 'Kelola indikator',
        'analisis-ai' => 'Analisis AI selesai',
        'pengajuan' => 'Pengajuan',
    ];

    protected $fillable = [
        'user_id', 'aksi', 'entitas', 'entitas_id', 'ip',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Jenis aktivitas dari path request yang dicatat CatatAudit.
     *
     * CatatAudit merekam setiap request POST/PUT/PATCH/DELETE, jadi path
     * adalah satu-satunya penanda niat — bukan prefix route, karena semua
     * endpoint API berbagi prefix 'api/'.
     */
    public static function jenisDariPath(string $path): string
    {
        return match (true) {
            str_contains($path, 'login'), str_contains($path, 'logout') => 'auth',
            str_contains($path, 'admin/users'), str_contains($path, 'admin/pengguna') => 'pengguna',
            str_contains($path, 'admin/indicators'),
            str_contains($path, 'admin/indikator'),
            str_contains($path, 'admin/parameters'),
            str_contains($path, 'admin/predikat') => 'indikator',
            str_contains($path, 'run-ai'), str_contains($path, 'assess'), str_contains($path, 'retry') => 'analisis-ai',
            default => 'pengajuan',
        };
    }

    public function labelJenis(): string
    {
        return self::JENIS[self::jenisDariPath($this->entitas)] ?? 'Pengajuan';
    }
}
