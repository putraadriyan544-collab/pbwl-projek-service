<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\RiwayatAktivitas;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkflowService
{
    /**
     * Daftar tahapan yang valid.
     */
    public const TAHAPAN = [
        'penerimaan',
        'diagnosa',
        'menunggu_persetujuan',
        'perbaikan',
        'quality_control',
        'penyerahan',
        'selesai',
        'dibatalkan',
        'tidak_dapat_diperbaiki',
    ];

    /**
     * Daftar status pengerjaan yang valid.
     */
    public const STATUS_PENGERJAAN = [
        'diproses',
        'ditunda',
        'menunggu_sparepart',
        'selesai',
    ];

    /**
     * Validasi dan jalankan transisi tahapan.
     */
    public function transisiTahapan(Struk $struk, string $targetTahapan, Akun $user, ?string $alasan = null): Struk
    {
        if (! in_array($targetTahapan, self::TAHAPAN, true)) {
            throw ValidationException::withMessages(['tahapan' => "Tahapan target {$targetTahapan} tidak valid."]);
        }

        return DB::transaction(function () use ($struk, $targetTahapan, $user, $alasan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();
            $tahapAwal = $locked->tahapan;

            // Jika sama persis
            if ($tahapAwal === $targetTahapan) {
                return $locked;
            }

            // Struk yang sudah ditutup tidak boleh berpindah tahapan lagi
            if (in_array($tahapAwal, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages([
                    'tahapan' => "Struk sudah berada pada tahapan final ({$tahapAwal}) dan tidak dapat diubah lagi.",
                ]);
            }

            // 1. Penutupan struk (selesai, dibatalkan, tidak_dapat_diperbaiki)
            if (in_array($targetTahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                $isOwnerPelangganBatal = $targetTahapan === 'dibatalkan'
                    && $user->isPelanggan()
                    && (int) $locked->id_pelanggan === (int) $user->id
                    && in_array($tahapAwal, ['diagnosa', 'menunggu_persetujuan'], true);

                if (! $user->isAdmin() && ! $isOwnerPelangganBatal) {
                    throw ValidationException::withMessages(['role' => 'Hanya admin atau pelanggan pemilik struk (saat diagnosa selesai) yang berhak membatalkan struk.']);
                }

                if ($targetTahapan === 'selesai') {
                    if ($tahapAwal !== 'penyerahan') {
                        throw ValidationException::withMessages([
                            'tahapan' => 'Struk hanya dapat diselesaikan jika sudah melalui tahap penyerahan.',
                        ]);
                    }
                    // Validasi pelunasan (akan disempurnakan di modul keuangan/tahap pelunasan)
                }

                $locked->tahapan = $targetTahapan;
                $locked->status_pengerjaan = 'selesai';
                if ($targetTahapan === 'selesai') {
                    $locked->tanggal_selesai = now();
                } else {
                    $locked->alasan_batal = $alasan ?? 'Dibatalkan oleh ' . ($user->isPelanggan() ? 'pelanggan.' : 'admin.');
                }
                $locked->save();

                $this->catatAktivitas($locked, $user, 'penutupan_struk', $tahapAwal, $targetTahapan, $alasan);

                return $locked;
            }

            // 2. Transisi teknisi / alur pengerjaan reguler
            $isAssignedTeknisi = $user->isTeknisi() && (int) $locked->id_teknisi === (int) $user->id;
            $isAdmin = $user->isAdmin();
            $isOwnerPelanggan = $user->isPelanggan() && (int) $locked->id_pelanggan === (int) $user->id;

            // Pelanggan pemilik struk hanya boleh memicu transisi ke perbaikan saat memberikan persetujuan
            $allowedForPelanggan = $isOwnerPelanggan && $targetTahapan === 'perbaikan';

            if (! $isAssignedTeknisi && ! $isAdmin && ! $allowedForPelanggan) {
                throw ValidationException::withMessages([
                    'role' => 'Hanya teknisi yang ditugaskan atau admin yang dapat mengubah tahapan pengerjaan.',
                ]);
            }

            // Validasi aturan spesifik tiap transisi
            switch ($targetTahapan) {
                case 'diagnosa':
                    if ($tahapAwal !== 'penerimaan') {
                        throw ValidationException::withMessages([
                            'tahapan' => "Tidak dapat pindah ke diagnosa dari tahapan {$tahapAwal}.",
                        ]);
                    }
                    break;

                case 'menunggu_persetujuan':
                    // Boleh dari diagnosa (service berat) ATAU mundur dari perbaikan/QC (diagnosa tambahan)
                    if (! in_array($tahapAwal, ['diagnosa', 'perbaikan', 'quality_control'], true)) {
                        throw ValidationException::withMessages([
                            'tahapan' => "Tahapan menunggu_persetujuan hanya dapat diakses dari diagnosa, perbaikan, atau quality_control.",
                        ]);
                    }
                    break;

                case 'perbaikan':
                    // Masuk perbaikan hanya jika persetujuan sudah disetujui, dan DP lunas bila wajib
                    $persetujuanAktif = $locked->persetujuan()
                        ->where('status_pengajuan', 'aktif')
                        ->latest('versi')
                        ->first();

                    if (! $persetujuanAktif || $persetujuanAktif->keputusan !== 'setuju') {
                        throw ValidationException::withMessages([
                            'persetujuan' => 'Unit belum dapat masuk ke tahap perbaikan karena belum mendapatkan persetujuan.',
                        ]);
                    }

                    if ($locked->wajib_dp) {
                        $totalDp = (int) $locked->pembayaran()->where('jenis', 'dp')->sum('jumlah');
                        if ($totalDp < (int) $locked->nominal_dp_diminta) {
                            $sisa = (int) $locked->nominal_dp_diminta - $totalDp;
                            throw ValidationException::withMessages([
                                'dp' => "Unit tidak boleh masuk tahap perbaikan sebelum DP dibayar penuh. Kekurangan DP: Rp".number_format($sisa, 0, ',', '.'),
                            ]);
                        }
                    }

                    // Boleh masuk dari penerimaan (service ringan), diagnosa (ringan), menunggu_persetujuan, atau quality_control (gagal QC)
                    if (! in_array($tahapAwal, ['penerimaan', 'diagnosa', 'menunggu_persetujuan', 'quality_control'], true)) {
                        throw ValidationException::withMessages([
                            'tahapan' => "Tidak dapat masuk tahap perbaikan dari tahapan {$tahapAwal}.",
                        ]);
                    }
                    break;

                case 'quality_control':
                    if ($tahapAwal !== 'perbaikan') {
                        throw ValidationException::withMessages([
                            'tahapan' => 'Tahap Quality Control hanya dapat diakses setelah tahap perbaikan.',
                        ]);
                    }
                    break;

                case 'penyerahan':
                    if ($tahapAwal !== 'quality_control') {
                        throw ValidationException::withMessages([
                            'tahapan' => 'Unit hanya dapat diserahkan setelah lolos dari tahap Quality Control.',
                        ]);
                    }
                    $locked->tanggal_penyerahan = now();
                    if ($locked->lama_garansi_hari > 0) {
                        $locked->tanggal_garansi_berakhir = now()->addDays($locked->lama_garansi_hari);
                    }
                    break;

                default:
                    throw ValidationException::withMessages([
                        'tahapan' => "Transisi dari {$tahapAwal} ke {$targetTahapan} tidak diizinkan.",
                    ]);
            }

            $locked->tahapan = $targetTahapan;
            $locked->status_pengerjaan = 'diproses';
            $locked->save();

            $this->catatAktivitas($locked, $user, 'ubah_tahapan', $tahapAwal, $targetTahapan, $alasan);

            return $locked;
        });
    }

    /**
     * Ubah status pengerjaan (diproses, ditunda, menunggu_sparepart, selesai).
     */
    public function ubahStatusPengerjaan(Struk $struk, string $status, Akun $user, ?string $alasan = null): Struk
    {
        if (! in_array($status, self::STATUS_PENGERJAAN, true)) {
            throw ValidationException::withMessages(['status' => "Status pengerjaan {$status} tidak valid."]);
        }

        $isAssignedTeknisi = $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;
        $isAdmin = $user->isAdmin();

        if (! $isAssignedTeknisi && ! $isAdmin) {
            throw ValidationException::withMessages([
                'role' => 'Hanya teknisi yang ditugaskan atau admin yang dapat mengubah status pengerjaan.',
            ]);
        }

        $oldStatus = $struk->status_pengerjaan;
        $struk->status_pengerjaan = $status;
        $struk->save();

        $this->catatAktivitas($struk, $user, 'ubah_status_pengerjaan', $oldStatus, $status, $alasan);

        return $struk;
    }

    protected function catatAktivitas(Struk $struk, Akun $user, string $aksi, $old, $new, ?string $alasan = null): void
    {
        RiwayatAktivitas::create([
            'id_struk' => $struk->id,
            'id_akun' => $user->id,
            'aksi' => $aksi,
            'nilai_lama' => ['value' => $old],
            'nilai_baru' => ['value' => $new],
            'alasan' => $alasan ?? "Perubahan {$aksi} dari {$old} ke {$new}.",
            'waktu' => now(),
        ]);
    }
}
