<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Persetujuan;
use App\Models\RiwayatAktivitas;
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
        bool $setujuKu = true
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

        return DB::transaction(function () use ($struk, $user, $keputusan, $cara, $catatan, $setujuKu) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            // Cari persetujuan aktif
            $persetujuan = $locked->persetujuan()
                ->where('status_pengajuan', 'aktif')
                ->latest('versi')
                ->firstOrFail();

            $persetujuan->keputusan = $keputusan;
            $persetujuan->cara = $cara;
            $persetujuan->id_akun_pemberi = $user->id;
            $persetujuan->waktu = now();
            $persetujuan->catatan = $catatan;
            $persetujuan->save();

            // Jika ada risiko KU, catat apakah disetujui
            if ($persetujuan->risikoUnit()->exists()) {
                $snapshot = $persetujuan->snapshot_estimasi ?? [];
                $snapshot['disetujui_ku'] = $setujuKu;
                $persetujuan->snapshot_estimasi = $snapshot;
                $persetujuan->save();
            }

            $this->catatAktivitas($locked, $user, 'keputusan_persetujuan', [
                'versi' => $persetujuan->versi,
                'keputusan' => $keputusan,
                'cara' => $cara,
                'catatan' => $catatan,
            ]);

            // Jika disetujui, periksa apakah bisa langsung transisi ke perbaikan
            if ($keputusan === 'setuju') {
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
                // Jika tolak, ubah status pengerjaan menjadi ditunda
                $this->workflowService->ubahStatusPengerjaan(
                    $locked,
                    'ditunda',
                    $user,
                    "Persetujuan versi {$persetujuan->versi} ditolak oleh {$cara}."
                );
            }

            return $persetujuan;
        });
    }

    protected function catatAktivitas(Struk $struk, Akun $user, string $aksi, array $data): void
    {
        RiwayatAktivitas::create([
            'id_struk' => $struk->id,
            'id_akun' => $user->id,
            'aksi' => $aksi,
            'nilai_lama' => null,
            'nilai_baru' => $data,
            'alasan' => "Persetujuan dicatat dengan keputusan {$data['keputusan']} via {$data['cara']}.",
            'waktu' => now(),
        ]);
    }
}
