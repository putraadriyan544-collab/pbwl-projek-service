<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyesuaianTagihan extends Model
{
    protected $table = 'penyesuaian_tagihan';

    protected $fillable = [
        'id_struk',
        'nominal',
        'alasan',
        'bukti_persetujuan',
        'id_admin',
        'waktu',
        'dibatalkan_pada',
        'dibatalkan_oleh',
        'alasan_pembatalan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'waktu' => 'datetime',
            'dibatalkan_pada' => 'datetime',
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

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibatalkan_oleh');
    }
}
