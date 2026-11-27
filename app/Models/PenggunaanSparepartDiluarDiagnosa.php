<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenggunaanSparepartDiluarDiagnosa extends Model
{
    protected $table = 'penggunaan_sparepart_diluar_diagnosa';

    protected $fillable = [
        'id_kerusakan_diluar_diagnosa',
        'id_sparepart',
        'jumlah',
        'harga_beli',
        'harga_jual',
        'waktu_dikeluarkan',
        'waktu_dikembalikan',
        'dikonfirmasi_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'waktu_dikeluarkan' => 'datetime',
            'waktu_dikembalikan' => 'datetime',
        ];
    }

    public function kerusakanDiluarDiagnosa(): BelongsTo
    {
        return $this->belongsTo(KerusakanDiluarDiagnosa::class, 'id_kerusakan_diluar_diagnosa');
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class, 'id_sparepart');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dikonfirmasi_oleh');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_penggunaan');
    }
}
