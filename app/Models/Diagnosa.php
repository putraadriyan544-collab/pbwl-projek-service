<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Diagnosa extends Model
{
    protected $table = 'diagnosa';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'hasil_diagnosa',
        'catatan_kondisi',
        'tanggal_diagnosa',
        // Kolom baru algoritma v2
        'wajib_dp',
        'nominal_dp',
        'tagihan_sparepart',
        'keuntungan_sparepart',
        'deskripsi_kerusakan',
        'catatan_teknisi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_diagnosa'    => 'datetime',
            'wajib_dp'            => 'boolean',
            'nominal_dp'          => 'integer',
            'tagihan_sparepart'   => 'integer',
            'keuntungan_sparepart'=> 'integer',
        ];
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_teknisi');
    }

    public function sparepartDiagnosa(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SparepartDiagnosa::class, 'id_diagnosa');
    }
}
