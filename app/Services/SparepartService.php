<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Sparepart;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SparepartService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Buat sparepart baru (Modul 3 & Bagian 13B):
     * Sparepart baru dibuat dengan stok 0; stok awal dicatat sebagai mutasi barang_masuk.
     */
    public function createSparepart(array $data, int $adminId): Sparepart
    {
        return DB::transaction(function () use ($data, $adminId) {
            $sparepart = Sparepart::create([
                'nama_sparepart' => $data['nama_sparepart'],
                'harga_beli' => $data['harga_beli'],
                'harga_jual' => $data['harga_jual'],
                'stok' => 0,
                'aktif' => true,
            ]);

            $stokAwal = (int) ($data['stok_awal'] ?? 0);
            if ($stokAwal > 0) {
                $alasan = $data['alasan_stok_awal'] ?? 'Stok awal sparepart baru';
                $this->stockService->tambahStok($sparepart->id, $stokAwal, $alasan, $adminId);
            }

            return $sparepart->fresh();
        });
    }

    /**
     * Update sparepart (Modul 3 & Bagian 13B):
     * Form edit tidak bisa mengubah stok!
     */
    public function updateSparepart(Sparepart $sparepart, array $data): Sparepart
    {
        return DB::transaction(function () use ($sparepart, $data) {
            $locked = Sparepart::where('id', $sparepart->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'nama_sparepart' => $data['nama_sparepart'] ?? $locked->nama_sparepart,
                'harga_beli' => $data['harga_beli'] ?? $locked->harga_beli,
                'harga_jual' => $data['harga_jual'] ?? $locked->harga_jual,
                'aktif' => $data['aktif'] ?? $locked->aktif,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Hapus atau nonaktifkan sparepart (Bagian 10B):
     * Hard delete hanya jika stok 0 dan tidak pernah dipakai atau punya mutasi; selain itu dinonaktifkan.
     */
    public function deleteOrDeactivate(Akun $actor, Sparepart $sparepart, ?string $alasan = null): array
    {
        if (! $actor->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang memiliki wewenang mengelola sparepart.']);
        }

        return DB::transaction(function () use ($sparepart) {
            $locked = Sparepart::where('id', $sparepart->id)->lockForUpdate()->firstOrFail();

            $hasMutasi = $locked->mutasiStok()->exists();
            $hasDiagnosa = $locked->sparepartDiagnosa()->exists();
            $hasLuarDiagnosa = $locked->penggunaanDiluarDiagnosa()->exists();
            $hasRisiko = $locked->risikoUnit()->exists();

            $hasAnyRelation = $hasMutasi || $hasDiagnosa || $hasLuarDiagnosa || $hasRisiko;

            // Syarat hard delete: stok 0 dan tidak pernah terhubung ke mutasi / penggunaan
            if ($locked->stok === 0 && ! $hasAnyRelation) {
                $nama = $locked->nama_sparepart;
                $locked->delete();

                return [
                    'action' => 'deleted',
                    'message' => "Sparepart {$nama} belum pernah digunakan dan berhasil dihapus secara permanen.",
                ];
            }

            // Jika stok > 0 atau pernah memiliki riwayat mutasi/penggunaan -> dinonaktifkan
            $locked->update(['aktif' => false]);

            return [
                'action' => 'deactivated',
                'message' => "Sparepart {$locked->nama_sparepart} telah memiliki riwayat atau stok tersisa ({$locked->stok}), sehingga dinonaktifkan (tidak dapat dipilih untuk pekerjaan baru).",
            ];
        });
    }
}
