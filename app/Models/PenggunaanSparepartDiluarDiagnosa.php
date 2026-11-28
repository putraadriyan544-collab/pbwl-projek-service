<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenggunaanSparepartDiluarDiagnosa extends Model
{
    protected $table = 'penggunaan_sparepart_diluar_diagnosa';

    protected $fillable = [
        'id_kerusakan_diluar_diagnosa',
        'id_sparepart',
        'jumlah',
        'harga_beli',
        'harga_jual',
        // Kolom lama (kompatibilitas mundur)
        'waktu_dikeluarkan',
        'waktu_dikembalikan',
        'dikonfirmasi_oleh',
        // Kolom baru algoritma v2
        'id_label_kerusakan',
        'status_keputusan',
        'persen_teknisi_snap',
        'persen_layanan_snap',
        'nominal_kerugian_teknisi',
        'nominal_kerugian_layanan',
        'status_stok',
        'jam_dikeluarkan',
        'id_admin_pengeluar',
        'deskripsi_kronologi',
        'foto_bukti',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'                  => 'integer',
            'harga_beli'              => 'integer',
            'harga_jual'              => 'integer',
            'waktu_dikeluarkan'       => 'datetime',
            'waktu_dikembalikan'      => 'datetime',
            'jam_dikeluarkan'         => 'datetime',
            'persen_teknisi_snap'     => 'integer',
            'persen_layanan_snap'     => 'integer',
            'nominal_kerugian_teknisi'=> 'integer',
            'nominal_kerugian_layanan'=> 'integer',
        ];
    }

    /** Label kerusakan yang ditetapkan owner untuk baris ini */
    public function labelKerusakan(): BelongsTo
    {
        return $this->belongsTo(KategoriKerusakan::class, 'id_label_kerusakan');
    }

    public function kerusakanDiluarDiagnosa(): BelongsTo
    {
        return $this->belongsTo(KerusakanDiluarDiagnosa::class, 'id_kerusakan_diluar_diagnosa');
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class, 'id_sparepart');
    }

    public function konfirmator(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dikonfirmasi_oleh');
    }

    public function adminPengeluar(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin_pengeluar');
    }

    public function pembuatLaporan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'dibuat_oleh');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_penggunaan');
    }

    /** Hitung modal baris ini (harga_beli × jumlah) */
    public function hitungModal(): int
    {
        return (int) $this->harga_beli * (int) $this->jumlah;
    }

    /** Sudah ada label dan siap dihitung? */
    public function sudahDiputuskan(): bool
    {
        return $this->status_keputusan === 'diputuskan' && $this->id_label_kerusakan !== null;
    }
}
