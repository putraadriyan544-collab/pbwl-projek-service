<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomunikasiPelanggan extends Model
{
    protected $table = 'komunikasi_pelanggan';

    protected $fillable = [
        'id_struk',
        'id_admin',
        'waktu',
        'cara',
        'tujuan',
        'hasil',
        'bukti',
        'tanggal_tindak_lanjut',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'tanggal_tindak_lanjut' => 'date',
        ];
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin');
    }
}
