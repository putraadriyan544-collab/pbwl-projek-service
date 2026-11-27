<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiagnosaTambahan extends Model
{
    protected $table = 'diagnosa_tambahan';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'temuan',
        'foto',
        'id_kerumitan_usulan',
        'id_persetujuan',
        'status',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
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

    public function kerumitanUsulan(): BelongsTo
    {
        return $this->belongsTo(TingkatKerumitan::class, 'id_kerumitan_usulan');
    }

    public function persetujuan(): BelongsTo
    {
        return $this->belongsTo(Persetujuan::class, 'id_persetujuan');
    }

    public function sparepartDiagnosa(): HasMany
    {
        return $this->hasMany(SparepartDiagnosa::class, 'id_diagnosa_tambahan');
    }
}
