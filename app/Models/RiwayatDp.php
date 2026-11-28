<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatDp extends Model
{
    protected $table = 'riwayat_dp';

    protected $fillable = [
        'id_struk',
        'id_pelanggan',
        'dp_masuk',
        'nominal_dp',
        'metode',
        'catatan',
        'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'dp_masuk'   => 'integer',
            'nominal_dp' => 'integer',
        ];
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_pelanggan');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dicatat_oleh');
    }
}
