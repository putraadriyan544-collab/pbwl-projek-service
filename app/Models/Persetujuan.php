<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    protected $fillable = [
        'id_struk',
        'versi',
        'status_pengajuan',
        'keputusan',
        'cara',
        'id_akun_pemberi',
        'estimasi_tanpa_ku',
        'estimasi_dengan_ku',
        'catatan',
        'waktu',
        'snapshot_estimasi',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'estimasi_tanpa_ku' => 'integer',
            'estimasi_dengan_ku' => 'integer',
            'waktu' => 'datetime',
            'snapshot_estimasi' => 'array',
        ];
    }

    public function struk(): BelongsTo
    {
        return $this->belongsTo(Struk::class, 'id_struk');
    }

    public function akunPemberi(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun_pemberi');
    }

    public function sparepartDiagnosa(): HasMany
    {
        return $this->hasMany(SparepartDiagnosa::class, 'id_persetujuan');
    }

    public function risikoUnit(): HasMany
    {
        return $this->hasMany(RisikoUnit::class, 'id_persetujuan');
    }
}
