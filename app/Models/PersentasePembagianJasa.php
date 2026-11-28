<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersentasePembagianJasa extends Model
{
    protected $table = 'persentase_pembagian_jasa';

    protected $fillable = [
        'nama_komisi',
        'persentase',
    ];

    protected function casts(): array
    {
        return [
            'persentase' => 'integer',
        ];
    }

    /**
     * Ambil persentase teknisi dari tabel konfigurasi.
     */
    public static function persenTeknisi(): int
    {
        return (int) static::where('nama_komisi', 'Teknisi')->value('persentase') ?? 80;
    }

    /**
     * Ambil persentase layanan dari tabel konfigurasi.
     */
    public static function persenLayanan(): int
    {
        return (int) static::where('nama_komisi', 'Layanan')->value('persentase') ?? 20;
    }
}
