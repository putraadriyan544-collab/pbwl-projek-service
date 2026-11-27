<?php

namespace App\Services;

use App\Models\MutasiStok;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Tambah stok barang masuk (Admin).
     * Setiap perubahan stok wajib lewat mutasi_stok, dalam database transaction dengan row lock (Bagian 8).
     */
    public function tambahStok(
        int $sparepartId,
        int $jumlah,
        string $alasan,
        int $akunId,
        ?int $strukId = null
    ): MutasiStok {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah barang masuk harus lebih dari 0.']);
        }

        return DB::transaction(function () use ($sparepartId, $jumlah, $alasan, $akunId, $strukId) {
            $sparepart = Sparepart::where('id', $sparepartId)->lockForUpdate()->firstOrFail();

            $sparepart->stok += $jumlah;
            $sparepart->save();

            return MutasiStok::create([
                'id_sparepart' => $sparepart->id,
                'jumlah' => $jumlah,
                'jenis' => 'barang_masuk',
                'id_struk' => $strukId,
                'id_sparepart_diagnosa' => null,
                'id_penggunaan' => null,
                'alasan' => $alasan,
                'id_akun' => $akunId,
            ]);
        });
    }

    /**
     * Penyesuaian stok oleh Admin (Bagian 8).
     * Alasan penyesuaian wajib diisi. Stok tidak boleh minus.
     */
    public function penyesuaianStok(
        int $sparepartId,
        int $stokTujuan,
        string $alasan,
        int $akunId
    ): MutasiStok {
        if ($stokTujuan < 0) {
            throw ValidationException::withMessages(['stok_tujuan' => 'Stok tidak boleh bernilai minus.']);
        }

        return DB::transaction(function () use ($sparepartId, $stokTujuan, $alasan, $akunId) {
            $sparepart = Sparepart::where('id', $sparepartId)->lockForUpdate()->firstOrFail();

            $diff = $stokTujuan - $sparepart->stok;

            if ($diff === 0) {
                throw ValidationException::withMessages(['stok_tujuan' => 'Stok baru sama dengan stok saat ini.']);
            }

            $sparepart->stok = $stokTujuan;
            $sparepart->save();

            return MutasiStok::create([
                'id_sparepart' => $sparepart->id,
                'jumlah' => $diff,
                'jenis' => 'penyesuaian',
                'id_struk' => null,
                'id_sparepart_diagnosa' => null,
                'id_penggunaan' => null,
                'alasan' => $alasan,
                'id_akun' => $akunId,
            ]);
        });
    }

    /**
     * Keluarkan sparepart dari diagnosa oleh teknisi (Bagian 8).
     * Row lock pada sparepart & item diagnosa.
     * Larangan stok minus dan larangan satu item dikeluarkan dua kali.
     */
    public function keluarkanStokDiagnosa(int $sparepartDiagnosaId, int $akunId): MutasiStok
    {
        return DB::transaction(function () use ($sparepartDiagnosaId, $akunId) {
            $spd = SparepartDiagnosa::where('id', $sparepartDiagnosaId)->lockForUpdate()->firstOrFail();

            if ($spd->waktu_dikeluarkan !== null) {
                throw ValidationException::withMessages([
                    'sparepart' => 'Item sparepart ini sudah pernah ditandai dikeluarkan dan tidak boleh dikeluarkan dua kali.',
                ]);
            }

            $sparepart = Sparepart::where('id', $spd->id_sparepart)->lockForUpdate()->firstOrFail();

            if ($sparepart->stok < $spd->jumlah) {
                throw ValidationException::withMessages([
                    'stok' => "Stok {$sparepart->nama_sparepart} tidak mencukupi (Tersedia: {$sparepart->stok}, Dibutuhkan: {$spd->jumlah}). Ubah status ke menunggu_sparepart.",
                ]);
            }

            // Kurangi stok
            $sparepart->stok -= $spd->jumlah;
            $sparepart->save();

            // Tandai waktu dikeluarkan
            $spd->waktu_dikeluarkan = now();
            $spd->save();

            return MutasiStok::create([
                'id_sparepart' => $sparepart->id,
                'jumlah' => -$spd->jumlah,
                'jenis' => 'pakai_diagnosa',
                'id_struk' => $spd->id_struk,
                'id_sparepart_diagnosa' => $spd->id,
                'id_penggunaan' => null,
                'alasan' => 'Dikeluarkan untuk perbaikan struk #'.$spd->struk?->kode_service,
                'id_akun' => $akunId,
            ]);
        });
    }

    /**
     * Keluarkan sparepart dari laporan kerusakan luar diagnosa (Bagian 8).
     */
    public function keluarkanStokLuarDiagnosa(int $penggunaanId, int $akunId): MutasiStok
    {
        return DB::transaction(function () use ($penggunaanId, $akunId) {
            $psd = PenggunaanSparepartDiluarDiagnosa::where('id', $penggunaanId)->lockForUpdate()->firstOrFail();

            if ($psd->waktu_dikeluarkan !== null) {
                throw ValidationException::withMessages([
                    'sparepart' => 'Item sparepart laporan ini sudah pernah dikeluarkan.',
                ]);
            }

            $sparepart = Sparepart::where('id', $psd->id_sparepart)->lockForUpdate()->firstOrFail();

            if ($sparepart->stok < $psd->jumlah) {
                throw ValidationException::withMessages([
                    'stok' => "Stok {$sparepart->nama_sparepart} tidak mencukupi. Ubah status ke menunggu_sparepart.",
                ]);
            }

            $sparepart->stok -= $psd->jumlah;
            $sparepart->save();

            $psd->waktu_dikeluarkan = now();
            $psd->save();

            $kdd = $psd->kerusakanDiluarDiagnosa;

            return MutasiStok::create([
                'id_sparepart' => $sparepart->id,
                'jumlah' => -$psd->jumlah,
                'jenis' => 'pakai_luar_diagnosa',
                'id_struk' => $kdd?->id_struk,
                'id_sparepart_diagnosa' => null,
                'id_penggunaan' => $psd->id,
                'alasan' => 'Dikeluarkan untuk laporan kerusakan luar diagnosa ('.$kdd?->kategoriKerusakan?->kode.')',
                'id_akun' => $akunId,
            ]);
        });
    }

    /**
     * Kembalikan sparepart yang belum dipakai ke stok (Bagian 10B & 10).
     */
    public function kembalikanKeStok(
        int $sparepartId,
        int $jumlah,
        string $alasan,
        int $adminId,
        ?int $strukId = null,
        ?int $spdId = null,
        ?int $penggunaanId = null
    ): MutasiStok {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah yang dikembalikan harus lebih dari 0.']);
        }

        return DB::transaction(function () use ($sparepartId, $jumlah, $alasan, $adminId, $strukId, $spdId, $penggunaanId) {
            $sparepart = Sparepart::where('id', $sparepartId)->lockForUpdate()->firstOrFail();

            $sparepart->stok += $jumlah;
            $sparepart->save();

            if ($spdId) {
                $spd = SparepartDiagnosa::find($spdId);
                if ($spd) {
                    $spd->waktu_dikembalikan = now();
                    $spd->dikonfirmasi_oleh = $adminId;
                    $spd->save();
                }
            }

            if ($penggunaanId) {
                $psd = PenggunaanSparepartDiluarDiagnosa::find($penggunaanId);
                if ($psd) {
                    $psd->waktu_dikembalikan = now();
                    $psd->dikonfirmasi_oleh = $adminId;
                    $psd->save();
                }
            }

            return MutasiStok::create([
                'id_sparepart' => $sparepart->id,
                'jumlah' => $jumlah,
                'jenis' => 'pengembalian',
                'id_struk' => $strukId,
                'id_sparepart_diagnosa' => $spdId,
                'id_penggunaan' => $penggunaanId,
                'alasan' => $alasan,
                'id_akun' => $adminId,
            ]);
        });
    }
}
