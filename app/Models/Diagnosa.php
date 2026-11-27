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
    ];

    protected function casts(): array
    {
        return [
            'tanggal_diagnosa' => 'datetime',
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
}
