<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Akun extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'akun';

    protected $fillable = [
        'username',
        'nomor_telepon',
        'password',
        'wajib_ganti_password',
        'nama_pengguna',
        'role',
        'id_jabatan',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // TODO: wajib hash sebelum production
    protected function casts(): array
    {
        return [
            'wajib_ganti_password' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan');
    }

    public function strukSebagaiPelanggan(): HasMany
    {
        return $this->hasMany(Struk::class, 'id_pelanggan');
    }

    public function strukSebagaiTeknisi(): HasMany
    {
        return $this->hasMany(Struk::class, 'id_teknisi');
    }

    public function strukSebagaiAdmin(): HasMany
    {
        return $this->hasMany(Struk::class, 'id_admin');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' && (int) $this->id_jabatan === 5;
    }

    public function isTeknisi(): bool
    {
        return $this->role === 'teknisi' && in_array((int) $this->id_jabatan, [1, 2, 3], true);
    }

    public function isPelanggan(): bool
    {
        return $this->role === 'pelanggan' && (int) $this->id_jabatan === 4;
    }
}
