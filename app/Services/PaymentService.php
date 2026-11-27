<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Pembayaran;
use App\Models\RiwayatAktivitas;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected WorkflowService $workflowService
    ) {}

    /**
     * Catat pembayaran DP oleh Admin (Bagian 8).
     */
    public function catatDp(Struk $struk, Akun $admin, int $jumlah, string $metode, ?string $catatan = null): Pembayaran
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak mencatat pembayaran DP.']);
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Nominal DP harus lebih besar dari 0.']);
        }

        return DB::transaction(function () use ($struk, $admin, $jumlah, $metode, $catatan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            $pembayaran = Pembayaran::create([
                'id_struk' => $locked->id,
                'jenis' => 'dp',
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => $catatan ?? 'Pembayaran Uang Muka (DP)',
                'id_admin' => $admin->id,
            ]);

            // Total DP saat ini
            $totalDp = (int) $locked->pembayaran()->where('jenis', 'dp')->sum('jumlah');

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'pembayaran_dp',
                'nilai_lama' => null,
                'nilai_baru' => [
                    'jumlah' => $jumlah,
                    'total_dp' => $totalDp,
                    'metode' => $metode,
                ],
                'alasan' => "Pencatatan pembayaran DP sebesar Rp".number_format($jumlah, 0, ',', '.')." via {$metode}.",
                'waktu' => now(),
            ]);

            // Jika struk sudah disetujui dan DP kini sudah lunas, periksa apakah bisa langsung transisi ke perbaikan
            $persetujuanAktif = $locked->persetujuan()
                ->where('status_pengajuan', 'aktif')
                ->latest('versi')
                ->first();

            $isApproved = $persetujuanAktif && $persetujuanAktif->keputusan === 'setuju';
            $isDpFulfilled = $totalDp >= (int) $locked->nominal_dp_diminta;

            if ($isApproved && $isDpFulfilled && in_array($locked->tahapan, ['menunggu_persetujuan', 'diagnosa', 'penerimaan'], true)) {
                $this->workflowService->transisiTahapan(
                    $locked,
                    'perbaikan',
                    $admin,
                    "DP sebesar Rp".number_format($totalDp, 0, ',', '.')." lunas dan unit telah disetujui. Unit masuk tahap perbaikan."
                );
            }

            return $pembayaran;
        });
    }
}
