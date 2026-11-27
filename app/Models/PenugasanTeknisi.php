<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanTeknisi extends Model
{
    protected $table = 'penugasan_teknisi';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'mulai',
        'selesai',
        'alasan',
        'id_admin',
    ];

    protected function casts(): array
    {
        return [
            'mulai' => 'datetime',
            'selesai' => 'datetime',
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
