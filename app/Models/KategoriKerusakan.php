<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriKerusakan extends Model
{
    protected $table = 'kategori_kerusakan';

    protected $fillable = [
        'kode',
        'label',
        'deskripsi',
        'penanggung',
        'tampil_pelanggan',
        'ditagihkan',
        'persen_potongan',
        // Kolom baru algoritma v2: persentase dua sisi (teknisi & layanan)
        'persentase_teknisi',
        'persentase_layanan',
    ];

    protected function casts(): array
    {
        return [
            'tampil_pelanggan'  => 'boolean',
            'ditagihkan'        => 'boolean',
            'persen_potongan'   => 'integer',
            'persentase_teknisi'=> 'integer',
            'persentase_layanan'=> 'integer',
        ];
    }

    /**
     * Label yang terkunci: hanya deskripsi_label yang boleh diubah.
     * CD, KK, KU tidak boleh diubah persentasenya.
     */
    public function isTerkunci(): bool
    {
        return in_array($this->kode, ['CD', 'KK', 'KU']);
    }

    /**
     * Label ini ditagihkan ke pelanggan (hanya KU).
     */
    public function ditagihkanKePelanggan(): bool
    {
        return $this->kode === 'KU';
    }

    public function kerusakanDiluarDiagnosa(): HasMany
    {
        return $this->hasMany(KerusakanDiluarDiagnosa::class, 'id_kategori_kerusakan');
    }

    public function penggunaanSparepart(): HasMany
    {
        return $this->hasMany(PenggunaanSparepartDiluarDiagnosa::class, 'id_label_kerusakan');
    }
}
