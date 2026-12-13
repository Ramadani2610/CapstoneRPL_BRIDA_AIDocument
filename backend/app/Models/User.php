<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_INOVATOR = 'inovator';

    public const ROLE_VERIFIKATOR = 'verifikator';

    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'instansi',
        'aktif',
        'login_terakhir',

        // Informasi pribadi
        'phone',
        'jabatan',
        'nip',
        'profile_photo_path',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'login_terakhir' => 'datetime',
        ];
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function decisions()
    {
        return $this->hasMany(VerificatorDecision::class, 'diputuskan_oleh');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(SubmissionStatusHistory::class, 'oleh_user_id');
    }

    public function assignedSubmissions()
    {
        return $this->hasMany(Submission::class, 'verifikator_id');
    }

    /**
     * Apakah akun ini punya jejak historis di tabel mana pun yang memakai FK ke users.
     */
    public function punyaRiwayat(): bool
    {
        return $this->submissions()->exists()
            || $this->assignedSubmissions()->exists()
            || $this->decisions()->exists()
            || $this->auditLogs()->exists()
            || $this->statusHistories()->exists();
    }

    /**
     * Cabut semua sesi aktif web (database sessions) dan seluruh token Sanctum.
     */
    public function cabutSemuaSesi(): void
    {
        $this->tokens()->delete();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $this->id)->delete();
        }
    }

    /**
     * Inisial 2 huruf dari nama pengguna — satu sumber untuk seluruh layout & view.
     */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($parts[0] ?? 'U', 0, 2));
    }
}
