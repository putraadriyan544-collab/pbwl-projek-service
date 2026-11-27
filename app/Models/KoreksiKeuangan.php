<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoreksiKeuangan extends Model
{
    protected $table = 'koreksi_keuangan';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'selisih_total_tagihan',
        'selisih_teknisi',
        'selisih_toko',
        'id_pembayaran',
        'id_mutasi',
        'alasan',
        'id_admin',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'selisih_total_tagihan' => 'integer',
            'selisih_teknisi' => 'integer',
            'selisih_toko' => 'integer',
            'waktu' => 'datetime',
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

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran');
    }

    public function mutasi(): BelongsTo
    {
        return $this->belongsTo(MutasiStok::class, 'id_mutasi');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin');
    }
}
