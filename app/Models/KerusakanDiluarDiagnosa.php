<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KerusakanDiluarDiagnosa extends Model
{
    use SoftDeletes;

    protected $table = 'kerusakan_diluar_diagnosa';

    protected $fillable = [
        'id_struk',
        'id_teknisi',
        'id_teknisi_penanggung',
        'deskripsi',
        'foto',
        'id_kategori_kerusakan',
        'persen_potongan',
        'id_admin_penentu',
        'waktu_ditentukan',
        'id_risiko',
        'dihapus_oleh',
        'alasan_hapus',
        // Kolom agregat baru (algoritma v2) — dihitung otomatis dari baris penggunaan
        'kerugian_teknisi',
        'kerugian_layanan',
        'tagihan_sparepart_ku',
    ];

    protected function casts(): array
    {
        return [
            'persen_potongan'    => 'integer',
            'waktu_ditentukan'   => 'datetime',
            'kerugian_teknisi'   => 'integer',
            'kerugian_layanan'   => 'integer',
            'tagihan_sparepart_ku' => 'integer',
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

    public function teknisiPenanggung(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_teknisi_penanggung');
    }

    public function adminPenentu(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin_penentu');
    }

    public function kategoriKerusakan(): BelongsTo
    {
        return $this->belongsTo(KategoriKerusakan::class, 'id_kategori_kerusakan');
    }

    public function risiko(): BelongsTo
    {
        return $this->belongsTo(RisikoUnit::class, 'id_risiko');
    }

    public function penggunaanSparepart(): HasMany
    {
        return $this->hasMany(PenggunaanSparepartDiluarDiagnosa::class, 'id_kerusakan_diluar_diagnosa');
    }

    public function akunPenghapus(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dihapus_oleh');
    }
}
