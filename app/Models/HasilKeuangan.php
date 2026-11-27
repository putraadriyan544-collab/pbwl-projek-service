<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilKeuangan extends Model
{
    protected $table = 'hasil_keuangan';

    protected $fillable = [
        'id_struk',
        'jenis_penutupan',
        'tanggal_tutup',
        'nominal_manual',
        'total_sparepart_jual',
        'total_modal_ditagihkan',
        'pendapatan_jasa',
        'total_tagihan',
        'potongan_tagihan',
        'biaya_diagnosa',
        'teknisi_awal',
        'potongan_teknisi',
        'teknisi_akhir',
        'toko_dari_jasa_atau_diagnosa',
        'untung_sparepart',
        'kerugian_sparepart',
        'hasil_toko',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_tutup' => 'datetime',
            'nominal_manual' => 'integer',
            'total_sparepart_jual' => 'integer',
            'total_modal_ditagihkan' => 'integer',
            'pendapatan_jasa' => 'integer',
            'total_tagihan' => 'integer',
            'potongan_tagihan' => 'integer',
            'biaya_diagnosa' => 'integer',
            'teknisi_awal' => 'integer',
            'potongan_teknisi' => 'integer',
            'teknisi_akhir' => 'integer',
            'toko_dari_jasa_atau_diagnosa' => 'integer',
            'untung_sparepart' => 'integer',
            'kerugian_sparepart' => 'integer',
            'hasil_toko' => 'integer',
        ];
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }
}
