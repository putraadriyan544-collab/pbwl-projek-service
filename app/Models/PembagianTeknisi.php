<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembagianTeknisi extends Model
{
    protected $table = 'pembagian_teknisi';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'jatah_awal',
        'potongan',
        'jatah_akhir',
        'alasan',
        'id_admin',
    ];

    protected function casts(): array
    {
        return [
            'jatah_awal' => 'integer',
            'potongan' => 'integer',
            'jatah_akhir' => 'integer',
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

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin');
    }
}
