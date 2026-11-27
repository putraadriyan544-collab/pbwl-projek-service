<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RisikoUnit extends Model
{
    protected $table = 'risiko_unit';

    protected $fillable = [
        'id_struk',
        'bagian',
        'keterangan_risiko',
        'id_sparepart',
        'jumlah',
        'harga_beli',
        'harga_jual',
        'id_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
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

    public function persetujuan(): BelongsTo
    {
        return $this->belongsTo(Persetujuan::class, 'id_persetujuan');
    }

    public function kerusakanDiluarDiagnosa(): HasMany
    {
        return $this->hasMany(KerusakanDiluarDiagnosa::class, 'id_risiko');
    }
}
