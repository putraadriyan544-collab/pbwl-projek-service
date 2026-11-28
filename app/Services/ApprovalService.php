<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Persetujuan;
use App\Models\RiwayatAktivitas;
use App\Models\RiwayatDp;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        protected WorkflowService $workflowService
    ) {}

    /**
     * Pelanggan atau Admin (mewakili) memberikan keputusan persetujuan (Bagian 7).
     */
    public function prosesPersetujuan(
        Struk $struk,
        Akun $user,
        string $keputusan,
        string $cara,
        ?string $catatan = null,
        bool $setujuKu = true,
        ?string $saluranKomunikasi = null
    ): Persetujuan {
        if (! in_array($keputusan, ['setuju', 'tolak'], true)) {
            throw ValidationException::withMessages(['keputusan' => 'Keputusan persetujuan harus setuju atau tolak.']);
        }

        // Hak akses: Pelanggan pemilik ATAU Admin mewakili
        $isOwnerPelanggan = $user->isPelanggan() && (int) $struk->id_pelanggan === (int) $user->id;
        $isAdmin = $user->isAdmin();

        if (! $isOwnerPelanggan && ! $isAdmin) {
            throw ValidationException::withMessages([
                'role' => 'Hanya pelanggan pemilik struk atau admin yang berhak memberikan persetujuan.',
            ]);
        }

        // Tentukan cara
        if ($isOwnerPelanggan) {
            $cara = 'pelanggan';
        } elseif ($isAdmin && $cara !== 'diwakili_admin') {
            $cara = 'diwakili_admin';
        }

        return DB::transaction(function () use ($struk, $user, $keputusan, $cara, $catatan, $setujuKu, $saluranKomunikasi) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            // Cari persetujuan aktif
            $persetujuan = $locked->persetujuan()
                ->where('status_pengajuan', 'aktif')
                ->latest('versi')
                ->firstOrFail();

            $snapshot = $persetujuan->snapshot_estimasi ?? [];
            if ($saluranKomunikasi) {
                $snapshot['saluran_komunikasi'] = $saluranKomunikasi;
            }

            // Jika ada risiko KU, catat apakah disetujui
            if ($persetujuan->risikoUnit()->exists()) {
                $snapshot['disetujui_ku'] = $setujuKu;
            }

            $persetujuan->keputusan      = $keputusan;
            $persetujuan->cara           = $cara;
            $persetujuan->id_akun_pemberi = $user->id;
            $persetujuan->waktu          = now();
            $persetujuan->catatan        = $catatan;
            $persetujuan->snapshot_estimasi = $snapshot;
            $persetujuan->save();

            $this->catatAktivitas($locked, $user, 'keputusan_persetujuan', [
                'versi'              => $persetujuan->versi,
                'keputusan'          => $keputusan,
                'cara'               => $cara,
                'saluran_komunikasi' => $saluranKomunikasi,
                'catatan'            => $catatan,
            ]);

            // Jika disetujui, salin nominal_dp dari diagnosa & buat riwayat_dp (Stage I v2)
            if ($keputusan === 'setuju') {
                $diagnosa = $locked->diagnosa;

                // Salin nominal_dp dari diagnosa → struk (jika diagnosa sudah ada)
                if ($diagnosa && $diagnosa->wajib_dp && $diagnosa->nominal_dp > 0) {
                    // Hanya update jika struk.nominal_dp belum diisi
                    if (empty($locked->nominal_dp)) {
                        $locked->nominal_dp = $diagnosa->nominal_dp;
                        $locked->save();
                    }

                    // Catat ke riwayat_dp (pencatatan ekspektasi DP)
                    RiwayatDp::create([
                        'id_struk'     => $locked->id,
                        'id_pelanggan' => $locked->id_pelanggan,
                        'dp_masuk'     => false,  // belum masuk, baru dicatat ekspektasi
                        'nominal_dp'   => $diagnosa->nominal_dp,
                        'metode'       => 'ekspektasi',
                        'catatan'      => "Ekspektasi DP sesuai diagnosa, dicatat saat persetujuan versi {$persetujuan->versi}.",
                        'dicatat_oleh' => $user->id,
                    ]);
                }

                $canEnterPerbaikan = true;
                if ($locked->wajib_dp) {
                    $totalDp = (int) $locked->pembayaran()->where('jenis', 'dp')->sum('jumlah');
                    if ($totalDp < (int) $locked->nominal_dp_diminta) {
                        $canEnterPerbaikan = false;
                    }
                }

                if ($canEnterPerbaikan && in_array($locked->tahapan, ['menunggu_persetujuan', 'diagnosa', 'penerimaan'], true)) {
                    $this->workflowService->transisiTahapan(
                        $locked,
                        'perbaikan',
                        $user,
                        "Persetujuan versi {$persetujuan->versi} disetujui. Unit masuk tahap perbaikan."
                    );
                }
            } else {
                // Jika tolak (pelanggan membatalkan setelah diagnosa keluar)
                $biayaDiagnosa = (int) round(($locked->perkiraan_biaya * $locked->persen_biaya_diagnosa) / 100);
                $snapshot['biaya_diagnosa_batal'] = $biayaDiagnosa;
                $persetujuan->snapshot_estimasi = $snapshot;
                $persetujuan->save();

                $saluranTeks = $cara === 'diwakili_admin'
                    ? " (diwakili admin via " . ($saluranKomunikasi ?? 'konfirmasi') . ")"
                    : " oleh pelanggan";

                $alasanBatal = "Pembatalan service{$saluranTeks} setelah diagnosa keluar. Biaya diagnosa {$locked->persen_biaya_diagnosa}% (Rp" . number_format($biayaDiagnosa, 0, ',', '.') . "). Catatan: " . ($catatan ?? 'Tidak ada catatan.');

                $this->workflowService->transisiTahapan(
                    $locked,
                    'dibatalkan',
                    $user,
                    $alasanBatal
                );
            }

            return $persetujuan;
        });
    }

    protected function catatAktivitas(Struk $struk, Akun $user, string $aksi, array $data): void
    {
        RiwayatAktivitas::create([
            'id_struk'   => $struk->id,
            'id_akun'    => $user->id,
            'aksi'       => $aksi,
            'nilai_lama' => null,
            'nilai_baru' => $data,
            'alasan'     => "Persetujuan dicatat dengan keputusan {$data['keputusan']} via {$data['cara']}.",
            'waktu'      => now(),
        ]);
    }
}
