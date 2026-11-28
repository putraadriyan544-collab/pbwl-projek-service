<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\HasilKeuangan;
use App\Models\KoreksiKeuangan;
use App\Models\MutasiStok;
use App\Models\Pembayaran;
use App\Models\PembagianTeknisi;
use App\Models\PenyesuaianTagihan;
use App\Models\RiwayatAktivitas;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(
        protected ServiceCalculator $calculator,
        protected WorkflowService $workflowService,
        protected StockService $stockService
    ) {}

    /**
     * Catat pembayaran pelunasan oleh Admin.
     */
    public function bayarPelunasan(Struk $struk, Akun $admin, int $jumlah, string $metode, ?string $catatan = null): Pembayaran
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak mencatat pelunasan.']);
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Nominal pelunasan harus lebih besar dari 0.']);
        }

        return DB::transaction(function () use ($struk, $admin, $jumlah, $metode, $catatan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages(['tahapan' => 'Struk yang sudah ditutup tidak dapat menerima pelunasan.']);
            }

            $pembayaran = Pembayaran::create([
                'id_struk' => $locked->id,
                'jenis' => 'pelunasan',
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => $catatan ?? 'Pembayaran Pelunasan Tagihan',
                'id_admin' => $admin->id,
            ]);

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'pembayaran_pelunasan',
                'nilai_lama' => null,
                'nilai_baru' => ['jumlah' => $jumlah, 'metode' => $metode],
                'alasan' => "Pencatatan pembayaran pelunasan sebesar Rp".number_format($jumlah, 0, ',', '.')." via {$metode}.",
                'waktu' => now(),
            ]);

            return $pembayaran;
        });
    }

    /**
     * Catat pengembalian kelebihan bayar oleh Admin.
     */
    public function kembalikanKelebihan(Struk $struk, Akun $admin, int $jumlah, string $metode, ?string $catatan = null): Pembayaran
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak mencatat pengembalian dana.']);
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Nominal pengembalian harus lebih besar dari 0.']);
        }

        return DB::transaction(function () use ($struk, $admin, $jumlah, $metode, $catatan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            $pembayaran = Pembayaran::create([
                'id_struk' => $locked->id,
                'jenis' => 'pengembalian',
                'jumlah' => $jumlah,
                'metode' => $metode,
                'catatan' => $catatan ?? 'Pengembalian Kelebihan Pembayaran',
                'id_admin' => $admin->id,
            ]);

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'pengembalian_kelebihan',
                'nilai_lama' => null,
                'nilai_baru' => ['jumlah' => $jumlah, 'metode' => $metode],
                'alasan' => "Pengembalian kelebihan bayar sebesar Rp".number_format($jumlah, 0, ',', '.')." via {$metode}.",
                'waktu' => now(),
            ]);

            return $pembayaran;
        });
    }

    /**
     * Berikan penyesuaian tagihan (potongan/diskon toko) - Bagian 10C.
     */
    public function tambahPenyesuaianTagihan(Struk $struk, Akun $admin, int $nominal, string $alasan, ?string $buktiPersetujuan = null): PenyesuaianTagihan
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak memberikan potongan tagihan.']);
        }

        if (empty($alasan)) {
            throw ValidationException::withMessages(['alasan' => 'Alasan potongan wajib diisi.']);
        }

        return DB::transaction(function () use ($struk, $admin, $nominal, $alasan, $buktiPersetujuan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages(['tahapan' => 'Potongan tagihan tidak dapat ditambahkan pada struk yang sudah ditutup.']);
            }

            $calc = $this->calculator->calculateCompletion($locked);
            $totalTagihan = $calc['total_tagihan'];
            $existingPotongan = (int) $locked->penyesuaianTagihan()->whereNull('dibatalkan_pada')->sum('nominal');

            if (($existingPotongan + $nominal) > $totalTagihan) {
                throw ValidationException::withMessages([
                    'nominal' => 'Total potongan aktif tidak boleh melebihi total tagihan (Rp'.number_format($totalTagihan, 0, ',', '.').').',
                ]);
            }

            $penyesuaian = PenyesuaianTagihan::create([
                'id_struk' => $locked->id,
                'nominal' => $nominal,
                'alasan' => $alasan,
                'bukti_persetujuan' => $buktiPersetujuan ?? 'Disepakati dengan pelanggan',
                'id_admin' => $admin->id,
                'waktu' => now(),
            ]);

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'tambah_penyesuaian_tagihan',
                'nilai_lama' => null,
                'nilai_baru' => ['nominal' => $nominal, 'alasan' => $alasan],
                'alasan' => "Pemberian potongan tagihan sebesar Rp".number_format($nominal, 0, ',', '.').": {$alasan}",
                'waktu' => now(),
            ]);

            return $penyesuaian;
        });
    }

    /**
     * Batalkan penyesuaian tagihan (Bagian 10C).
     */
    public function batalkanPenyesuaianTagihan(PenyesuaianTagihan $penyesuaian, Akun $admin, string $alasanPembatalan): PenyesuaianTagihan
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak membatalkan potongan tagihan.']);
        }

        if (empty($alasanPembatalan)) {
            throw ValidationException::withMessages(['alasan' => 'Alasan pembatalan potongan wajib diisi.']);
        }

        return DB::transaction(function () use ($penyesuaian, $admin, $alasanPembatalan) {
            $struk = Struk::where('id', $penyesuaian->id_struk)->lockForUpdate()->firstOrFail();

            if (in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages(['tahapan' => 'Potongan tagihan tidak dapat dibatalkan pada struk yang sudah ditutup.']);
            }

            $penyesuaian->update([
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => $admin->id,
                'alasan_pembatalan' => $alasanPembatalan,
            ]);

            RiwayatAktivitas::create([
                'id_struk' => $struk->id,
                'id_akun' => $admin->id,
                'aksi' => 'batalkan_penyesuaian_tagihan',
                'nilai_lama' => ['nominal' => $penyesuaian->nominal],
                'nilai_baru' => null,
                'alasan' => "Pembatalan potongan tagihan Rp".number_format($penyesuaian->nominal, 0, ',', '.').": {$alasanPembatalan}",
                'waktu' => now(),
            ]);

            return $penyesuaian;
        });
    }

    /**
     * Tutup Struk SELESAI (Bagian 5, 9, 10, 10B, 10C).
     * 
     * Syarat:
     * - Hanya Admin
     * - Berada di tahapan 'penyerahan'
     * - Semua item sparepart diagnosa yang disetujui & KU sudah ditandai dikeluarkan
     * - Semua laporan kerusakan sudah bergolongan
     * - Tagihan lunas (sisa_bayar == 0) dan kelebihan bayar sudah dikembalikan
     * - Jika ada multiple teknisi, admin membagi teknisi_awal secara manual; jika 1 teknisi, otomatis 100%
     */
    public function tutupSelesai(Struk $struk, Akun $admin, array $pembagianTeknisiManual = []): HasilKeuangan
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak menutup struk selesai.']);
        }

        return DB::transaction(function () use ($struk, $admin, $pembagianTeknisiManual) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if ($locked->tahapan !== 'penyerahan') {
                throw ValidationException::withMessages(['tahapan' => 'Struk hanya dapat ditutup selesai dari tahap penyerahan.']);
            }

            // 1. Validasi semua item diagnosa yang disetujui sudah dikeluarkan
            $persetujuanAktif = $locked->persetujuan()
                ->where('status_pengajuan', 'aktif')
                ->where('keputusan', 'setuju')
                ->latest('versi')
                ->first();

            $persetujuanId = $persetujuanAktif ? $persetujuanAktif->id : null;

            $unissuedDiagnosa = $locked->sparepartDiagnosa()
                ->when($persetujuanId, function ($q) use ($persetujuanId) {
                    $q->where('id_persetujuan', $persetujuanId);
                })
                ->whereNull('waktu_dikeluarkan')
                ->count();

            if ($unissuedDiagnosa > 0) {
                throw ValidationException::withMessages([
                    'sparepart' => 'Struk tidak dapat ditutup selesai karena masih ada sparepart diagnosa yang ditagihkan namun belum dikeluarkan dari stok.',
                ]);
            }

            // 2. Validasi semua laporan kerusakan sudah bergolongan dan sparepartnya sudah dikeluarkan bila ada
            $unclassifiedReports = $locked->kerusakanDiluarDiagnosa()
                ->whereNull('id_kategori_kerusakan')
                ->count();

            if ($unclassifiedReports > 0) {
                throw ValidationException::withMessages([
                    'kerusakan' => 'Struk tidak dapat ditutup selesai karena masih ada laporan kerusakan yang belum ditentukan golongannya.',
                ]);
            }

            // 3. Kalkulasi keuangan
            $calc = $this->calculator->calculateCompletion($locked);

            if ($calc['sisa_bayar'] > 0) {
                throw ValidationException::withMessages([
                    'pembayaran' => "Struk tidak dapat ditutup selesai karena masih ada sisa tagihan sebesar Rp".number_format($calc['sisa_bayar'], 0, ',', '.')." yang belum dibayar.",
                ]);
            }

            if ($calc['sisa_bayar'] < 0) {
                $kelebihan = abs($calc['sisa_bayar']);
                throw ValidationException::withMessages([
                    'pembayaran' => "Struk tidak dapat ditutup selesai karena terdapat kelebihan bayar sebesar Rp".number_format($kelebihan, 0, ',', '.')." yang belum dikembalikan ke pelanggan.",
                ]);
            }

            // 4. Pembagian Jatah Teknisi (Bagian 10B & Test O)
            // Cek daftar penugasan teknisi yang pernah bertugas di struk ini
            $riwayatTeknisiIds = $locked->penugasanTeknisi()->pluck('id_teknisi')->unique()->toArray();
            if (empty($riwayatTeknisiIds) && $locked->id_teknisi) {
                $riwayatTeknisiIds = [$locked->id_teknisi];
            }

            $teknisiAwal = $calc['teknisi_awal'];

            if (count($riwayatTeknisiIds) > 1) {
                // Multi teknisi: admin wajib membagi teknisi_awal secara manual
                if (empty($pembagianTeknisiManual)) {
                    throw ValidationException::withMessages([
                        'pembagian_teknisi' => 'Struk pernah dikerjakan oleh beberapa teknisi. Admin wajib menentukan pembagian jatah awal masing-masing teknisi.',
                    ]);
                }

                $totalDibagi = 0;
                foreach ($riwayatTeknisiIds as $tekId) {
                    $totalDibagi += (int) ($pembagianTeknisiManual[$tekId] ?? 0);
                }

                if ($totalDibagi !== $teknisiAwal) {
                    throw ValidationException::withMessages([
                        'pembagian_teknisi' => "Jumlah pembagian teknisi (Rp".number_format($totalDibagi, 0, ',', '.').") harus sama dengan teknisi awal (Rp".number_format($teknisiAwal, 0, ',', '.').").",
                    ]);
                }

                // Terapkan potongan v2: gunakan nominal_kerugian_teknisi per baris sparepart
                // yang menjadi tanggungan teknisi ini (dari tabel penggunaan_sparepart_diluar_diagnosa)
                $totalTeknisiAkhirStruk = 0;
                $totalPotonganTeknisiStruk = 0;

                foreach ($riwayatTeknisiIds as $tekId) {
                    $jatahAwal = (int) ($pembagianTeknisiManual[$tekId] ?? 0);

                    // Hitung total kerugian teknisi untuk teknisi ini berdasarkan laporan yang dia tanggung
                    $kerugianTeknisiIni = 0;
                    $laporanPenanggung = $locked->kerusakanDiluarDiagnosa()
                        ->where('id_teknisi_penanggung', $tekId)
                        ->whereHas('kategoriKerusakan', function ($q) {
                            $q->whereNotIn('kode', ['KU', 'CD']);
                        })
                        ->with(['penggunaanSparepart', 'kategoriKerusakan'])
                        ->get();

                    foreach ($laporanPenanggung as $lap) {
                        $kat = $lap->kategoriKerusakan;
                        if (!$kat) continue;
                        $pTek = (int) ($kat->persentase_teknisi ?? 0);
                        foreach ($lap->penggunaanSparepart as $item) {
                            $modal = (int) $item->harga_beli * (int) $item->jumlah;
                            $kerugianTeknisiIni += (int) round($modal * $pTek / 100);
                        }
                    }

                    $jatahAkhir = max(0, $jatahAwal - $kerugianTeknisiIni);
                    $potongan   = $jatahAwal - $jatahAkhir;

                    $totalTeknisiAkhirStruk += $jatahAkhir;
                    $totalPotonganTeknisiStruk += $potongan;

                    PembagianTeknisi::create([
                        'id_struk' => $locked->id,
                        'id_teknisi' => $tekId,
                        'jatah_awal' => $jatahAwal,
                        'potongan' => $potongan,
                        'jatah_akhir' => $jatahAkhir,
                        'alasan' => 'Pembagian teknisi penutupan selesai',
                        'id_admin' => $admin->id,
                    ]);
                }

                // Update perhitungan teknisi akhir & hasil toko struk berdasarkan pembagian aktual
                $calc['teknisi_akhir'] = $totalTeknisiAkhirStruk;
                $calc['potongan_teknisi'] = $totalPotonganTeknisiStruk;
                $calc['hasil_toko'] = ($calc['toko_jasa'] + $totalPotonganTeknisiStruk + $calc['untung_sparepart']) - $calc['kerugian'] - $calc['potongan_tagihan'];
            } else {
                // 1 Teknisi: simpan ke pembagian_teknisi
                $teknisiId = $locked->id_teknisi ?? $riwayatTeknisiIds[0] ?? null;
                if ($teknisiId) {
                    PembagianTeknisi::create([
                        'id_struk' => $locked->id,
                        'id_teknisi' => $teknisiId,
                        'jatah_awal' => $calc['teknisi_awal'],
                        'potongan' => $calc['potongan_teknisi'],
                        'jatah_akhir' => $calc['teknisi_akhir'],
                        'alasan' => 'Penutupan selesai (teknisi tunggal)',
                        'id_admin' => $admin->id,
                    ]);
                }
            }

            // 5. Simpan Hasil Keuangan
            $hasil = HasilKeuangan::updateOrCreate(
                ['id_struk' => $locked->id],
                [
                    'jenis_penutupan' => 'selesai',
                    'tanggal_tutup' => now(),
                    'nominal_manual' => 0,
                    'total_sparepart_jual' => $calc['total_sparepart'],
                    'total_modal_ditagihkan' => $calc['total_modal_ditagihkan'],
                    'pendapatan_jasa' => $calc['nominal_jasa'],
                    'total_tagihan' => $calc['total_yang_harus_dibayar'],
                    'potongan_tagihan' => $calc['potongan_tagihan'],
                    'biaya_diagnosa' => 0,
                    'teknisi_awal' => $calc['teknisi_awal'],
                    'potongan_teknisi' => $calc['potongan_teknisi'],
                    'teknisi_akhir' => $calc['teknisi_akhir'],
                    'toko_dari_jasa_atau_diagnosa' => $calc['toko_jasa'],
                    'untung_sparepart' => $calc['untung_sparepart'],
                    'kerugian_sparepart' => $calc['kerugian'],
                    'hasil_toko' => $calc['hasil_toko'],
                ]
            );

            // 6. Bekukan snapshot kalkulasi ke kolom struk (Stage J — algoritma v2)
            $snapshot = $this->calculator->buildSnapshot($locked);
            $locked->fill($snapshot);

            // Update Struk: status, tahapan, tanggal_selesai, tanggal_penyerahan, garansi
            $locked->tahapan = 'selesai';
            $locked->status_pengerjaan = 'selesai';
            $locked->tanggal_selesai = now();
            $locked->tanggal_penyerahan = now();
            if ($locked->lama_garansi_hari > 0) {
                $locked->tanggal_garansi_berakhir = now()->addDays($locked->lama_garansi_hari);
            }
            $locked->save();

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'penutupan_struk_selesai',
                'nilai_lama' => 'penyerahan',
                'nilai_baru' => 'selesai',
                'alasan' => 'Penutupan struk selesai dan serah terima unit kepada pelanggan.',
                'waktu' => now(),
            ]);

            return $hasil;
        });
    }

    /**
     * Tutup Pembatalan Biasa (Sebelum Perbaikan Dimulai) - Bagian 10.
     * Service berat: biaya diagnosa 3% dari DP, pengembalian sisanya.
     * Service ringan: DP dikembalikan penuh / tanpa biaya diagnosa otomatis.
     */
    public function tutupBatalBiasa(Struk $struk, Akun $user, ?string $alasan = null): HasilKeuangan
    {
        return DB::transaction(function () use ($struk, $user, $alasan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            // Hanya boleh jika belum perbaikan dan belum ada sparepart dikeluarkan
            if (in_array($locked->tahapan, ['perbaikan', 'quality_control', 'penyerahan', 'selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages([
                    'tahapan' => 'Pembatalan biasa hanya dapat dilakukan sebelum tahap perbaikan dimulai. Gunakan Penutupan Manual.',
                ]);
            }

            $hasIssuedParts = $locked->mutasiStok()->whereIn('jenis', ['pakai_diagnosa', 'pakai_luar_diagnosa'])->exists();
            if ($hasIssuedParts) {
                throw ValidationException::withMessages([
                    'sparepart' => 'Sudah ada sparepart yang dikeluarkan dari stok. Pembatalan harus diproses lewat Penutupan Manual.',
                ]);
            }

            $calc = $this->calculator->calculateCancellation($locked);

            // Jika ada pengembalian DP yang harus dicatat
            if ($calc['pengembalian'] > 0) {
                $alreadyRefunded = (int) $locked->pembayaran()->where('jenis', 'pengembalian')->sum('jumlah');
                $refundNeeded = $calc['pengembalian'] - $alreadyRefunded;
                if ($refundNeeded > 0) {
                    Pembayaran::create([
                        'id_struk' => $locked->id,
                        'jenis' => 'pengembalian',
                        'jumlah' => $refundNeeded,
                        'metode' => 'transfer',
                        'catatan' => 'Pengembalian dana pembatalan service',
                        'id_admin' => $user->isAdmin() ? $user->id : ($locked->id_admin ?? 1),
                    ]);
                }
            }

            // Simpan pembagian teknisi jika ada bagian teknisi dari biaya diagnosa
            if ($locked->id_teknisi && $calc['bagian_teknisi'] > 0) {
                PembagianTeknisi::create([
                    'id_struk' => $locked->id,
                    'id_teknisi' => $locked->id_teknisi,
                    'jatah_awal' => $calc['bagian_teknisi'],
                    'potongan' => 0,
                    'jatah_akhir' => $calc['bagian_teknisi'],
                    'alasan' => 'Biaya diagnosa pembatalan service',
                    'id_admin' => $user->isAdmin() ? $user->id : ($locked->id_admin ?? 1),
                ]);
            }

            // Simpan Hasil Keuangan
            $hasil = HasilKeuangan::updateOrCreate(
                ['id_struk' => $locked->id],
                [
                    'jenis_penutupan' => 'batal',
                    'tanggal_tutup' => now(),
                    'nominal_manual' => 0,
                    'total_sparepart_jual' => 0,
                    'total_modal_ditagihkan' => 0,
                    'pendapatan_jasa' => 0,
                    'total_tagihan' => $calc['biaya_diagnosa'],
                    'potongan_tagihan' => 0,
                    'biaya_diagnosa' => $calc['biaya_diagnosa'],
                    'teknisi_awal' => $calc['bagian_teknisi'],
                    'potongan_teknisi' => 0,
                    'teknisi_akhir' => $calc['bagian_teknisi'],
                    'toko_dari_jasa_atau_diagnosa' => $calc['bagian_toko'],
                    'untung_sparepart' => 0,
                    'kerugian_sparepart' => 0,
                    'hasil_toko' => $calc['bagian_toko'],
                ]
            );

            $locked->tahapan = 'dibatalkan';
            $locked->status_pengerjaan = 'selesai';
            $locked->alasan_batal = $alasan ?? 'Dibatalkan sebelum perbaikan.';
            $locked->save();

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $user->id,
                'aksi' => 'pembatalan_biasa',
                'nilai_lama' => null,
                'nilai_baru' => 'dibatalkan',
                'alasan' => $locked->alasan_batal,
                'waktu' => now(),
            ]);

            return $hasil;
        });
    }

    /**
     * Tutup Penutupan Manual (Bagian 10 & Test I).
     * Kasus:
     * - Batal setelah perbaikan dimulai / setelah sparepart keluar
     * - Service ringan batal sebelum perbaikan yang tidak memenuhi syarat hapus
     * - Unit tidak dapat diperbaiki ('tidak_dapat_diperbaiki')
     * 
     * Params:
     * - $targetTahapan: 'dibatalkan' atau 'tidak_dapat_diperbaiki'
     * - $nominalDitagihkan: int >= 0
     * - $alasan: string wajib
     * - $bagianTeknisiManual: int (atau array jika multi teknisi)
     * - $bagianToko: int (jumlah teknisi + toko wajib == nominalDitagihkan)
     * - $sparepartActions: array [
     *      'diagnosa' => [ id_item => 'kembali' | 'tidak_kembali' ],
     *      'luar_diagnosa' => [ id_item => 'kembali' | 'tidak_kembali' ]
     *   ]
     */
    public function tutupManual(
        Struk $struk,
        Akun $admin,
        string $targetTahapan,
        int $nominalDitagihkan,
        string $alasan,
        int|array $bagianTeknisiManual,
        int $bagianToko,
        array $sparepartActions = []
    ): HasilKeuangan {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak melakukan penutupan manual.']);
        }

        if (empty($alasan)) {
            throw ValidationException::withMessages(['alasan' => 'Alasan penutupan manual wajib diisi.']);
        }

        if (! in_array($targetTahapan, ['dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
            throw ValidationException::withMessages(['targetTahapan' => 'Tahapan penutupan manual harus dibatalkan atau tidak_dapat_diperbaiki.']);
        }

        return DB::transaction(function () use (
            $struk,
            $admin,
            $targetTahapan,
            $nominalDitagihkan,
            $alasan,
            $bagianTeknisiManual,
            $bagianToko,
            $sparepartActions
        ) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages(['tahapan' => 'Struk sudah ditutup sebelumnya.']);
            }

            // Validasi pembagian teknisi + toko == nominal
            $totalBagianTeknisi = is_array($bagianTeknisiManual) ? array_sum($bagianTeknisiManual) : $bagianTeknisiManual;
            if (($totalBagianTeknisi + $bagianToko) !== $nominalDitagihkan) {
                throw ValidationException::withMessages([
                    'pembagian' => "Total bagian teknisi (Rp".number_format($totalBagianTeknisi, 0, ',', '.').") dan bagian toko (Rp".number_format($bagianToko, 0, ',', '.').") harus sama dengan nominal yang ditagihkan (Rp".number_format($nominalDitagihkan, 0, ',', '.').").",
                ]);
            }

            // 1. Proses pengembalian sparepart yang sudah dikeluarkan
            // Sparepart diagnosa yang sudah dikeluarkan
            $modalHilang = 0;
            $sparepartDiagnosaKeluar = $locked->sparepartDiagnosa()->whereNotNull('waktu_dikeluarkan')->get();
            foreach ($sparepartDiagnosaKeluar as $item) {
                $aksi = $sparepartActions['diagnosa'][$item->id] ?? 'kembali';
                if ($aksi === 'kembali' && empty($item->waktu_dikembalikan)) {
                    // Kembalikan ke stok
                    $this->stockService->tambahMutasi(
                        $item->id_sparepart,
                        $item->jumlah,
                        'pengembalian',
                        "Pengembalian stok sparepart diagnosa karena penutupan manual {$locked->kode_service}",
                        $admin,
                        $locked->id,
                        $item->id
                    );
                    $item->update([
                        'waktu_dikembalikan' => now(),
                        'dikonfirmasi_oleh' => $admin->id,
                    ]);
                } elseif ($aksi === 'tidak_kembali') {
                    $modalHilang += ((int) $item->harga_beli * (int) $item->jumlah);
                }
            }

            // Sparepart laporan kerusakan yang sudah dikeluarkan
            $laporanKerusakan = $locked->kerusakanDiluarDiagnosa()->with(['penggunaanSparepart', 'kategoriKerusakan'])->get();
            foreach ($laporanKerusakan as $lap) {
                $isCD = $lap->kategoriKerusakan && $lap->kategoriKerusakan->kode === 'CD';
                foreach ($lap->penggunaanSparepart as $item) {
                    if ($item->waktu_dikeluarkan) {
                        $aksi = $sparepartActions['luar_diagnosa'][$item->id] ?? 'kembali';
                        if ($aksi === 'kembali' && empty($item->waktu_dikembalikan)) {
                            $this->stockService->tambahMutasi(
                                $item->id_sparepart,
                                $item->jumlah,
                                'pengembalian',
                                "Pengembalian stok laporan kerusakan karena penutupan manual {$locked->kode_service}",
                                $admin,
                                $locked->id,
                                null,
                                $item->id
                            );
                            $item->update([
                                'waktu_dikembalikan' => now(),
                                'dikonfirmasi_oleh' => $admin->id,
                            ]);
                        } elseif ($aksi === 'tidak_kembali') {
                            // CD dihitung modal hilang 0 (spesifikasi Bagian 10)
                            if (! $isCD) {
                                $modalHilang += ((int) $item->harga_beli * (int) $item->jumlah);
                            }
                        }
                    }
                }
            }

            // 2. Hitung selisih & hasil toko
            // selisih = nominal - DP dibayar
            $dpDibayar = (int) $locked->pembayaran()->where('jenis', 'dp')->sum('jumlah');
            $selisih = $nominalDitagihkan - $dpDibayar;
            $hasilToko = $bagianToko - $modalHilang;

            // Catat pembayaran pelunasan jika selisih positif (pelanggan membayar kekurangan)
            // Atau pengembalian jika selisih negatif (kembalikan kelebihan DP)
            if ($selisih > 0) {
                Pembayaran::create([
                    'id_struk' => $locked->id,
                    'jenis' => 'pelunasan',
                    'jumlah' => $selisih,
                    'metode' => 'tunai',
                    'catatan' => 'Pelunasan tagihan penutupan manual',
                    'id_admin' => $admin->id,
                ]);
            } elseif ($selisih < 0) {
                Pembayaran::create([
                    'id_struk' => $locked->id,
                    'jenis' => 'pengembalian',
                    'jumlah' => abs($selisih),
                    'metode' => 'transfer',
                    'catatan' => 'Pengembalian kelebihan DP penutupan manual',
                    'id_admin' => $admin->id,
                ]);
            }

            // 3. Simpan pembagian teknisi
            if (is_array($bagianTeknisiManual)) {
                foreach ($bagianTeknisiManual as $tekId => $nominalTek) {
                    PembagianTeknisi::create([
                        'id_struk' => $locked->id,
                        'id_teknisi' => $tekId,
                        'jatah_awal' => $nominalTek,
                        'potongan' => 0,
                        'jatah_akhir' => $nominalTek,
                        'alasan' => "Penutupan manual ({$targetTahapan}): {$alasan}",
                        'id_admin' => $admin->id,
                    ]);
                }
            } elseif ($locked->id_teknisi) {
                PembagianTeknisi::create([
                    'id_struk' => $locked->id,
                    'id_teknisi' => $locked->id_teknisi,
                    'jatah_awal' => $bagianTeknisiManual,
                    'potongan' => 0,
                    'jatah_akhir' => $bagianTeknisiManual,
                    'alasan' => "Penutupan manual ({$targetTahapan}): {$alasan}",
                    'id_admin' => $admin->id,
                ]);
            }

            $jenisPenutupanDb = match ($targetTahapan) {
                'dibatalkan' => 'batal',
                'tidak_dapat_diperbaiki' => 'tidak_dapat_diperbaiki',
                default => 'selesai',
            };

            // 4. Simpan Hasil Keuangan
            $hasil = HasilKeuangan::updateOrCreate(
                ['id_struk' => $locked->id],
                [
                    'jenis_penutupan' => $jenisPenutupanDb,
                    'tanggal_tutup' => now(),
                    'nominal_manual' => $nominalDitagihkan,
                    'total_sparepart_jual' => 0,
                    'total_modal_ditagihkan' => 0,
                    'pendapatan_jasa' => 0,
                    'total_tagihan' => $nominalDitagihkan,
                    'potongan_tagihan' => 0,
                    'biaya_diagnosa' => 0,
                    'teknisi_awal' => $totalBagianTeknisi,
                    'potongan_teknisi' => 0,
                    'teknisi_akhir' => $totalBagianTeknisi,
                    'toko_dari_jasa_atau_diagnosa' => $bagianToko,
                    'untung_sparepart' => 0,
                    'kerugian_sparepart' => $modalHilang,
                    'hasil_toko' => $hasilToko,
                ]
            );

            // 5. Update status struk
            $locked->tahapan = $targetTahapan;
            $locked->status_pengerjaan = 'selesai';
            $locked->alasan_batal = $alasan;
            $locked->save();

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'penutupan_manual',
                'nilai_lama' => null,
                'nilai_baru' => $targetTahapan,
                'alasan' => $alasan,
                'waktu' => now(),
            ]);

            return $hasil;
        });
    }

    /**
     * Koreksi Keuangan pada struk yang sudah ditutup (Bagian 10 & Test J).
     * Data asli tidak diubah / dihapus; buat catatan di tabel koreksi_keuangan.
     */
    public function tambahKoreksiKeuangan(
        Struk $struk,
        Akun $admin,
        int $selisihTotalTagihan,
        int $selisihTeknisi,
        int $selisihToko,
        string $alasan,
        ?int $idTeknisi = null,
        ?int $idPembayaran = null,
        ?int $idMutasi = null
    ): KoreksiKeuangan {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak membuat koreksi keuangan.']);
        }

        if (empty($alasan)) {
            throw ValidationException::withMessages(['alasan' => 'Alasan koreksi keuangan wajib diisi.']);
        }

        return DB::transaction(function () use (
            $struk,
            $admin,
            $selisihTotalTagihan,
            $selisihTeknisi,
            $selisihToko,
            $alasan,
            $idTeknisi,
            $idPembayaran,
            $idMutasi
        ) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'], true)) {
                throw ValidationException::withMessages(['tahapan' => 'Koreksi keuangan hanya untuk struk yang sudah ditutup.']);
            }

            $koreksi = KoreksiKeuangan::create([
                'id_struk' => $locked->id,
                'id_teknisi' => $idTeknisi ?? $locked->id_teknisi,
                'selisih_total_tagihan' => $selisihTotalTagihan,
                'selisih_teknisi' => $selisihTeknisi,
                'selisih_toko' => $selisihToko,
                'id_pembayaran' => $idPembayaran,
                'id_mutasi' => $idMutasi,
                'alasan' => $alasan,
                'id_admin' => $admin->id,
                'waktu' => now(),
            ]);

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'koreksi_keuangan',
                'nilai_lama' => null,
                'nilai_baru' => [
                    'selisih_total_tagihan' => $selisihTotalTagihan,
                    'selisih_teknisi' => $selisihTeknisi,
                    'selisih_toko' => $selisihToko,
                ],
                'alasan' => $alasan,
                'waktu' => now(),
            ]);

            return $koreksi;
        });
    }
}
