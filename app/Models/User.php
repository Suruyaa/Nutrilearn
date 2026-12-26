<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'username', 'name', 'email', 'password', 'role', 'prodi', 'akg_standard_id',
    'jenis_kelamin', 'umur_tahun', 'umur_bulan', 'berat_badan_kg', 'tinggi_badan_cm', 'lingkar_pinggang_cm',
    'auth_provider', 'uym_external_id',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'umur_tahun' => 'integer',
            'umur_bulan' => 'integer',
            'berat_badan_kg' => 'float',
            'tinggi_badan_cm' => 'float',
            'lingkar_pinggang_cm' => 'float',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function canAuditMemory(): bool
    {
        return in_array($this->role, ['admin', 'dosen'], true);
    }

    public function akgStandard(): BelongsTo
    {
        return $this->belongsTo(AkgStandard::class, 'akg_standard_id');
    }

    public function mealLogs(): HasMany
    {
        return $this->hasMany(MealLog::class, 'user_id');
    }
}
