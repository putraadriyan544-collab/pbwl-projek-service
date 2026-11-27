<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sparepart extends Model
{
    protected $table = 'sparepart';

    protected $fillable = [
        'nama_sparepart',
        'harga_beli',
        'harga_jual',
        'stok',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'stok' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_sparepart');
    }

    public function sparepartDiagnosa(): HasMany
    {
        return $this->hasMany(SparepartDiagnosa::class, 'id_sparepart');
    }

    public function penggunaanDiluarDiagnosa(): HasMany
    {
        return $this->hasMany(PenggunaanSparepartDiluarDiagnosa::class, 'id_sparepart');
    }

    public function risikoUnit(): HasMany
    {
        return $this->hasMany(RisikoUnit::class, 'id_sparepart');
    }

    public function kepastianSparepart(): HasMany
    {
        return $this->hasMany(KepastianSparepart::class, 'id_sparepart');
    }
}
