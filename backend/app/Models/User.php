<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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
}
