<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Struk extends Model
{
    use SoftDeletes;

    protected $table = 'struk';

    protected $fillable = [
        'kode_service',
        'id_pelanggan',
        'id_admin',
        'id_teknisi',
        'kategori_barang',
        'merek_tipe',
        'keluhan',
        'kondisi_fisik',
        'jenis_service',
        'id_kerumitan_usulan',
        'id_kerumitan',
        'tarif',
        'persentase_jasa',
        'tahapan',
        'status_pengerjaan',
        'tanggal_masuk',
        'estimasi_tanggal_diagnosa',
        'estimasi_waktu_perbaikan',
        'perkiraan_biaya',
        'wajib_dp',
        'nominal_dp_diminta',
        // Kolom DP baru: salinan dari diagnosa saat pelanggan setuju
        'nominal_dp',
        // Uang yang diserahkan pelanggan saat penyerahan (untuk hitung kembalian)
        'uang_dibayar',
        'persen_biaya_diagnosa',
        'diagnosa_bagian_teknisi',
        'jasa_bagian_teknisi',
        'lama_garansi_hari',
        'keterangan_garansi',
        'ketentuan_pengambilan',
        'tanggal_penyerahan',
        'tanggal_garansi_berakhir',
        'tanggal_selesai',
        'alasan_batal',
        'id_admin_penghapus',
        'alasan_hapus',
        // Snapshot kolom — diisi saat tahapan = 'selesai'
        'snap_nominal_tarif',
        'snap_persentase_jasa',
        'snap_persen_teknisi',
        'snap_persen_layanan',
        'snap_tagihan_sparepart',
        'snap_tagihan_sparepart_ku',
        'snap_nominal_jasa',
        'snap_total_yang_harus_dibayar',
        'snap_kerugian_teknisi',
        'snap_kerugian_layanan',
        'snap_pendapatan_teknisi',
        'snap_pendapatan_layanan',
        'snap_kembalian_pelanggan',
        'dikunci_pada',
    ];

    protected static function booted(): void
    {
        static::creating(function (Struk $struk) {
            if (empty($struk->tanggal_masuk)) {
                $struk->tanggal_masuk = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'tarif'                   => 'integer',
            'persentase_jasa'         => 'integer',
            'perkiraan_biaya'         => 'integer',
            'wajib_dp'                => 'boolean',
            'nominal_dp_diminta'      => 'integer',
            'nominal_dp'              => 'integer',
            'uang_dibayar'            => 'integer',
            'persen_biaya_diagnosa'   => 'integer',
            'diagnosa_bagian_teknisi' => 'integer',
            'jasa_bagian_teknisi'     => 'integer',
            'lama_garansi_hari'       => 'integer',
            'tanggal_masuk'           => 'datetime',
            'estimasi_tanggal_diagnosa' => 'date',
            'tanggal_penyerahan'      => 'datetime',
            'tanggal_garansi_berakhir'=> 'datetime',
            'tanggal_selesai'         => 'datetime',
            'dikunci_pada'            => 'datetime',
            // Snapshot casts
            'snap_nominal_tarif'          => 'integer',
            'snap_persentase_jasa'        => 'integer',
            'snap_persen_teknisi'         => 'integer',
            'snap_persen_layanan'         => 'integer',
            'snap_tagihan_sparepart'      => 'integer',
            'snap_tagihan_sparepart_ku'   => 'integer',
            'snap_nominal_jasa'           => 'integer',
            'snap_total_yang_harus_dibayar' => 'integer',
            'snap_kerugian_teknisi'       => 'integer',
            'snap_kerugian_layanan'       => 'integer',
            'snap_pendapatan_teknisi'     => 'integer',
            'snap_pendapatan_layanan'     => 'integer',
            'snap_kembalian_pelanggan'    => 'integer',
        ];
    }

    /** Apakah struk ini sudah dikunci (selesai)? */
    public function sudahDikunci(): bool
    {
        return $this->dikunci_pada !== null;
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_pelanggan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_teknisi');
    }

    public function adminPenghapus(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_admin_penghapus');
    }

    public function kerumitanUsulan(): BelongsTo
    {
        return $this->belongsTo(TingkatKerumitan::class, 'id_kerumitan_usulan');
    }

    public function kerumitan(): BelongsTo
    {
        return $this->belongsTo(TingkatKerumitan::class, 'id_kerumitan');
    }

    public function diagnosa(): HasOne
    {
        return $this->hasOne(Diagnosa::class, 'id_struk');
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class, 'id_struk');
    }

    public function persetujuanAktif(): HasOne
    {
        return $this->hasOne(Persetujuan::class, 'id_struk')
            ->where('status_pengajuan', 'aktif')
            ->latestOfMany('versi');
    }

    public function diagnosaTambahan(): HasMany
    {
        return $this->hasMany(DiagnosaTambahan::class, 'id_struk');
    }

    public function sparepartDiagnosa(): HasMany
    {
        return $this->hasMany(SparepartDiagnosa::class, 'id_struk');
    }

    public function risikoUnit(): HasMany
    {
        return $this->hasMany(RisikoUnit::class, 'id_struk');
    }

    public function kerusakanDiluarDiagnosa(): HasMany
    {
        return $this->hasMany(KerusakanDiluarDiagnosa::class, 'id_struk');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_struk');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class, 'id_struk');
    }

    public function hasilKeuangan(): HasOne
    {
        return $this->hasOne(HasilKeuangan::class, 'id_struk');
    }

    public function koreksiKeuangan(): HasMany
    {
        return $this->hasMany(KoreksiKeuangan::class, 'id_struk');
    }

    public function penugasanTeknisi(): HasMany
    {
        return $this->hasMany(PenugasanTeknisi::class, 'id_struk');
    }

    public function pembagianTeknisi(): HasMany
    {
        return $this->hasMany(PembagianTeknisi::class, 'id_struk');
    }

    public function komunikasiPelanggan(): HasMany
    {
        return $this->hasMany(KomunikasiPelanggan::class, 'id_struk');
    }

    public function kepastianSparepart(): HasMany
    {
        return $this->hasMany(KepastianSparepart::class, 'id_struk');
    }

    public function penyesuaianTagihan(): HasMany
    {
        return $this->hasMany(PenyesuaianTagihan::class, 'id_struk');
    }

    public function riwayatAktivitas(): HasMany
    {
        return $this->hasMany(RiwayatAktivitas::class, 'id_struk');
    }
}
