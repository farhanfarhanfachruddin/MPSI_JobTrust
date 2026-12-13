<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PERUSAHAAN = 'perusahaan';

    public const ROLE_PENCARI_KERJA = 'pencari_kerja';

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'aktif',
        'foto_profil_path',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'aktif' => 'boolean',
    ];

    public function perusahaan(): HasOne
    {
        return $this->hasOne(Perusahaan::class, 'user_id');
    }

    public function pencariKerja(): HasOne
    {
        return $this->hasOne(PencariKerja::class, 'user_id');
    }

    public function verifikasiLowongans(): HasMany
    {
        return $this->hasMany(VerifikasiLowongan::class, 'admin_id');
    }

    public function laporanDitangani(): HasMany
    {
        return $this->hasMany(LaporanPengaduan::class, 'ditangani_oleh');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function logSistems(): HasMany
    {
        return $this->hasMany(LogSistem::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPerusahaan(): bool
    {
        return $this->role === self::ROLE_PERUSAHAAN;
    }

    public function isPencariKerja(): bool
    {
        return $this->role === self::ROLE_PENCARI_KERJA;
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_PERUSAHAAN => 'perusahaan.dashboard',
            default => 'pelamar.dashboard',
        };
    }

    public function fotoProfilUrl(): ?string
    {
        if (empty($this->foto_profil_path)) {
            return null;
        }

        return route('public.user.avatar', [
            'user' => $this,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }
}
