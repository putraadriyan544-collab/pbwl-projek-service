<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Pengaturan;
use App\Models\PenugasanTeknisi;
use App\Models\Persetujuan;
use App\Models\RiwayatAktivitas;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceiptService
{
    public function __construct(
        protected AkunService $akunService
    ) {}

    /**
     * Generate kode service unik non-prediktif (Bagian 3).
     */
    public function generateUniqueCode(): string
    {
        do {
            $code = 'SRV-'.date('Ym').'-'.strtoupper(Str::random(5));
        } while (Struk::withTrashed()->where('kode_service', $code)->exists());

        return $code;
    }

    /**
     * Buat struk penerimaan unit baru (Bagian 3 & Bagian 4).
     */
    public function createReceipt(array $data, int $adminId): array
    {
        return DB::transaction(function () use ($data, $adminId) {
            $tempPassword = null;
            $isNewCustomer = false;

            // 1. Pelanggan: pilih yang sudah ada atau buat baru on-the-fly (Bagian 3)
            if (($data['tipe_pelanggan'] ?? 'lama') === 'baru') {
                $tempPassword = $data['pelanggan_password'] ?? Str::random(8);
                $pelanggan = $this->akunService->createAkun([
                    'nama_pengguna' => $data['pelanggan_nama'],
                    'username' => $data['pelanggan_username'],
                    'nomor_telepon' => $data['pelanggan_telepon'],
                    'role' => 'pelanggan',
                    'id_jabatan' => 4,
                    'password' => $tempPassword,
                    'wajib_ganti_password' => true,
                    'aktif' => true,
                ]);
                $pelangganId = $pelanggan->id;
                $isNewCustomer = true;
            } else {
                $pelangganId = (int) $data['id_pelanggan'];
                $pelanggan = Akun::findOrFail($pelangganId);
                if (! $pelanggan->isPelanggan()) {
                    throw ValidationException::withMessages(['id_pelanggan' => 'Akun yang dipilih bukan akun pelanggan.']);
                }
            }

            // 2. Validasi Teknisi
            $teknisi = Akun::findOrFail((int) $data['id_teknisi']);
            if (! $teknisi->isTeknisi() || ! $teknisi->aktif) {
                throw ValidationException::withMessages(['id_teknisi' => 'Teknisi yang dipilih tidak valid atau tidak aktif.']);
            }

            // 3. Pengaturan default
            $pengaturan = Pengaturan::firstOrCreate(['id' => 1], [
                'persen_biaya_diagnosa' => 3,
                'diagnosa_bagian_teknisi' => 70,
                'diagnosa_bagian_toko' => 30,
                'jasa_bagian_teknisi' => 70,
                'jasa_bagian_toko' => 30,
                'ketentuan_pengambilan' => 'Unit yang telah selesai diservice wajib diambil oleh pelanggan sesuai kesepakatan.',
            ]);

            // 4. Salin tarif dan persentase dasar (Bagian 9)
            $tarif = 0;
            $persentaseJasa = 0;
            $idKerumitan = null;

            if ($data['jenis_service'] === 'ringan') {
                $kerumitanRingan = TingkatKerumitan::find(1);
                if ($kerumitanRingan) {
                    $idKerumitan = 1;
                    $tarif = $kerumitanRingan->tarif;
                    $persentaseJasa = $kerumitanRingan->persentase_jasa;
                }
            }

            // 5. Buat Struk
            $struk = Struk::create([
                'kode_service' => $this->generateUniqueCode(),
                'id_pelanggan' => $pelangganId,
                'id_admin' => $adminId,
                'id_teknisi' => $teknisi->id,
                'kategori_barang' => $data['kategori_barang'],
                'merek_tipe' => $data['merek_tipe'],
                'keluhan' => $data['keluhan'],
                'kondisi_fisik' => $data['kondisi_fisik'],
                'jenis_service' => $data['jenis_service'],
                'id_kerumitan_usulan' => $idKerumitan,
                'id_kerumitan' => $idKerumitan,
                'tarif' => $tarif,
                'persentase_jasa' => $persentaseJasa,
                'tahapan' => 'penerimaan',
                'status_pengerjaan' => 'diproses',
                'tanggal_masuk' => now(),
                'estimasi_tanggal_diagnosa' => $data['estimasi_tanggal_diagnosa'] ?? null,
                'estimasi_waktu_perbaikan' => $data['estimasi_waktu_perbaikan'] ?? null,
                'perkiraan_biaya' => (int) ($data['perkiraan_biaya'] ?? 0),
                'wajib_dp' => (bool) ($data['wajib_dp'] ?? false),
                'nominal_dp_diminta' => (bool) ($data['wajib_dp'] ?? false) ? (int) ($data['nominal_dp_diminta'] ?? 0) : 0,
                'persen_biaya_diagnosa' => (int) ($data['persen_biaya_diagnosa'] ?? $pengaturan->persen_biaya_diagnosa),
                'diagnosa_bagian_teknisi' => $pengaturan->diagnosa_bagian_teknisi,
                'jasa_bagian_teknisi' => $pengaturan->jasa_bagian_teknisi,
                'lama_garansi_hari' => (int) ($data['lama_garansi_hari'] ?? 0),
                'keterangan_garansi' => $data['keterangan_garansi'] ?? null,
                'ketentuan_pengambilan' => $pengaturan->ketentuan_pengambilan,
            ]);

            // 6. Jika service ringan, catat persetujuan otomatis (Bagian 4)
            if ($struk->jenis_service === 'ringan') {
                Persetujuan::create([
                    'id_struk' => $struk->id,
                    'versi' => 1,
                    'status_pengajuan' => 'aktif',
                    'keputusan' => 'setuju',
                    'cara' => 'otomatis',
                    'id_akun_pemberi' => null,
                    'estimasi_tanpa_ku' => $struk->perkiraan_biaya,
                    'estimasi_dengan_ku' => $struk->perkiraan_biaya,
                    'catatan' => 'Persetujuan otomatis service ringan pada penerimaan unit.',
                    'waktu' => now(),
                    'snapshot_estimasi' => [
                        'jenis_service' => 'ringan',
                        'perkiraan_biaya' => $struk->perkiraan_biaya,
                    ],
                ]);
            }

            // 7. Catat riwayat penugasan awal teknisi (Bagian 10B)
            PenugasanTeknisi::create([
                'id_struk' => $struk->id,
                'id_teknisi' => $teknisi->id,
                'mulai' => now(),
                'id_admin' => $adminId,
                'alasan' => 'Penugasan awal pada tahap penerimaan unit.',
            ]);

            // 8. Catat riwayat aktivitas (Bagian 11)
            RiwayatAktivitas::create([
                'id_struk' => $struk->id,
                'id_akun' => $adminId,
                'aksi' => 'penerimaan_unit',
                'nilai_lama' => null,
                'nilai_baru' => [
                    'kode_service' => $struk->kode_service,
                    'pelanggan' => $pelanggan->nama_pengguna,
                    'teknisi' => $teknisi->nama_pengguna,
                    'jenis_service' => $struk->jenis_service,
                ],
                'alasan' => 'Penerimaan unit service baru.',
                'waktu' => now(),
            ]);

            return [
                'struk' => $struk,
                'temp_password' => $tempPassword,
                'is_new_customer' => $isNewCustomer,
            ];
        });
    }

    /**
     * Hapus struk salah input dengan syarat ketat (Bagian 10 & Test K).
     * Semua pengecekan dan penghapusan berada dalam satu transaksi dengan row lock.
     */
    public function deleteReceipt(Akun $admin, Struk $struk, string $alasan): void
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang dapat menghapus struk service.']);
        }

        if (empty(trim($alasan))) {
            throw ValidationException::withMessages(['alasan' => 'Alasan penghapusan struk wajib diisi.']);
        }

        DB::transaction(function () use ($admin, $struk, $alasan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            // Struk yang sudah ditutup tidak boleh dihapus (Bagian 10)
            if (in_array($locked->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages([
                    'tahapan' => "Struk dengan tahapan {$locked->tahapan} tidak boleh dihapus.",
                ]);
            }

            // Syarat 1: Tahapan masih penerimaan
            if ($locked->tahapan !== 'penerimaan') {
                throw ValidationException::withMessages([
                    'tahapan' => 'Struk hanya boleh dihapus jika masih berada pada tahapan penerimaan.',
                ]);
            }

            // Syarat 2: Belum ada diagnosa
            if ($locked->diagnosa()->exists()) {
                throw ValidationException::withMessages([
                    'diagnosa' => 'Struk tidak dapat dihapus karena sudah memiliki data diagnosa.',
                ]);
            }

            // Syarat 3: Belum ada keputusan persetujuan non-otomatis
            $hasManualApproval = $locked->persetujuan()
                ->where('cara', '!=', 'otomatis')
                ->where('keputusan', '!=', 'menunggu')
                ->exists();
            if ($hasManualApproval) {
                throw ValidationException::withMessages([
                    'persetujuan' => 'Struk tidak dapat dihapus karena sudah memiliki keputusan persetujuan.',
                ]);
            }

            // Syarat 4: Belum ada pembayaran, termasuk DP
            if ($locked->pembayaran()->exists()) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Struk tidak dapat dihapus karena sudah memiliki catatan pembayaran atau DP. Gunakan penutupan manual untuk pembatalan.',
                ]);
            }

            // Syarat 5: Belum ada sparepart dikeluarkan atau mutasi stok
            $hasSparepartKeluar = $locked->sparepartDiagnosa()->whereNotNull('waktu_dikeluarkan')->exists();
            $hasMutasiStok = $locked->mutasiStok()->exists();
            if ($hasSparepartKeluar || $hasMutasiStok) {
                throw ValidationException::withMessages([
                    'stok' => 'Struk tidak dapat dihapus karena sparepart telah dikeluarkan atau memiliki mutasi stok.',
                ]);
            }

            // Syarat 6: Belum ada laporan kerusakan
            if ($locked->kerusakanDiluarDiagnosa()->exists()) {
                throw ValidationException::withMessages([
                    'kerusakan' => 'Struk tidak dapat dihapus karena memiliki laporan kerusakan.',
                ]);
            }

            // Syarat 7: Belum ada komunikasi pelanggan, kepastian sparepart, atau penyesuaian tagihan (Bagian 10C)
            if ($locked->komunikasiPelanggan()->exists() || $locked->kepastianSparepart()->exists() || $locked->penyesuaianTagihan()->exists()) {
                throw ValidationException::withMessages([
                    'relasi' => 'Struk tidak dapat dihapus karena sudah memiliki catatan komunikasi, kepastian sparepart, atau penyesuaian tagihan.',
                ]);
            }

            // Lakukan Soft Delete
            $locked->id_admin_penghapus = $admin->id;
            $locked->alasan_hapus = $alasan;
            $locked->save();
            $locked->delete();

            // Catat di riwayat aktivitas
            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'hapus_struk_salah_input',
                'nilai_lama' => ['kode_service' => $locked->kode_service],
                'nilai_baru' => null,
                'alasan' => $alasan,
                'waktu' => now(),
            ]);
        });
    }
}
