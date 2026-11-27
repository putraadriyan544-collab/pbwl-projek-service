<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KepastianSparepart extends Model
{
    protected $table = 'kepastian_sparepart';

    protected $fillable = [
        'id_struk',
        'id_sparepart',
        'status_pesanan',
        'estimasi_tiba',
        'tanggal_kabar_berikutnya',
        'id_admin',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_tiba' => 'date',
            'tanggal_kabar_berikutnya' => 'date',
            'waktu' => 'datetime',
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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin');
    }
}
