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
    ];

    protected function casts(): array
    {
        return [
            'tampil_pelanggan' => 'boolean',
            'ditagihkan' => 'boolean',
            'persen_potongan' => 'integer',
        ];
    }

    public function kerusakanDiluarDiagnosa(): HasMany
    {
        return $this->hasMany(KerusakanDiluarDiagnosa::class, 'id_kategori_kerusakan');
    }
}
