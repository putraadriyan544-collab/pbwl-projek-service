<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $fillable = [
        'id_sparepart',
        'jumlah',
        'jenis',
        'id_struk',
        'id_sparepart_diagnosa',
        'id_penggunaan',
        'alasan',
        'id_akun',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class, 'id_sparepart');
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function sparepartDiagnosa(): BelongsTo
    {
        return $this->belongsTo(SparepartDiagnosa::class, 'id_sparepart_diagnosa');
    }

    public function penggunaanDiluarDiagnosa(): BelongsTo
    {
        return $this->belongsTo(PenggunaanSparepartDiluarDiagnosa::class, 'id_penggunaan');
    }

    public function akun(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun');
    }
}
