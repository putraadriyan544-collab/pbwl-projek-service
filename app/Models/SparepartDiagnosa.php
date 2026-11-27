<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparepartDiagnosa extends Model
{
    protected $table = 'sparepart_diagnosa';

    protected $fillable = [
        'id_struk',
        'id_sparepart',
        'jumlah',
        'harga_beli',
        'harga_jual',
        'id_persetujuan',
        'id_diagnosa_tambahan',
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

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class, 'id_sparepart');
    }

    public function persetujuan(): BelongsTo
    {
        return $this->belongsTo(Persetujuan::class, 'id_persetujuan');
    }

    public function diagnosaTambahan(): BelongsTo
    {
        return $this->belongsTo(DiagnosaTambahan::class, 'id_diagnosa_tambahan');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dikonfirmasi_oleh');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_sparepart_diagnosa');
    }
}
