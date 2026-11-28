<?php

namespace App\Services;

use App\Models\PersentasePembagianJasa;
use App\Models\Struk;

/**
 * ServiceCalculator v2 — Algoritma sesuai Dokumen Bisnis Revisi.
 *
 * Rumus utama:
 *   basis          = tagihan_sparepart_diagnosa + snap_nominal_tarif + total_tagihan_KU
 *   nominal_jasa   = round(basis × persentase_jasa / 100)
 *   total_bayar    = basis + nominal_jasa
 *
 * Pembagian jasa:
 *   bagian_teknisi = floor(nominal_jasa × %teknisi / 100)
 *   bagian_layanan = nominal_jasa − bagian_teknisi
 *
 * Kerugian (dari harga BELI / modal):
 *   KK  → 100% kerugian layanan (teknisi 0%)
 *   KR  → 25% teknisi, 75% layanan
 *   KB  → 50% teknisi, 50% layanan
 *   KU  → harga JUAL ditagihkan ke pelanggan, BUKAN kerugian
 *   CD  → 0% kerugian keduanya (retur luar sistem)
 *
 * Pendapatan teknisi = bagian_teknisi − total_kerugian_teknisi   (min 0)
 * Pendapatan layanan = bagian_layanan + sparepart + tarif + tagihan_KU − kerugian_layanan
 *
 * Snapshot: semua nilai dibekukan ke kolom snap_* di struk saat tahapan = selesai.
 */
class ServiceCalculator
{
    /**
     * Hitung kalkulasi lengkap untuk struk.
     * Jika struk sudah dikunci (snap_* terisi), gunakan nilai snapshot.
     */
    public function calculateCompletion(Struk $struk): array
    {
        // Jika struk sudah selesai dan sudah ada snapshot, baca dari snapshot
        if ($struk->dikunci_pada && $struk->snap_total_yang_harus_dibayar !== null) {
            return $this->fromSnapshot($struk);
        }

        return $this->calculateLive($struk);
    }

    /**
     * Hitung langsung dari transaksi (sebelum struk dikunci).
     */
    public function calculateLive(Struk $struk): array
    {
        // 1. Ambil tarif & persentase jasa
        $tarif         = (int) $struk->tarif;
        $persenJasa    = (int) $struk->persentase_jasa;
        $persenTeknisi = PersentasePembagianJasa::persenTeknisi(); // default 80
        $persenLayanan = PersentasePembagianJasa::persenLayanan(); // default 20

        // 2. Tagihan sparepart diagnosa (harga_jual × jumlah, hanya yang disetujui)
        $persetujuanAktif = $struk->persetujuan()
            ->where('status_pengajuan', 'aktif')
            ->where('keputusan', 'setuju')
            ->latest('versi')
            ->first();
        $persetujuanId = $persetujuanAktif ? $persetujuanAktif->id : null;

        $sparepartItems = $struk->sparepartDiagnosa()
            ->when($persetujuanId, fn($q) => $q->where('id_persetujuan', $persetujuanId))
            ->get();

        $tagihanSparepartDiagnosa = 0;
        $modalSparepartDiagnosa   = 0;
        foreach ($sparepartItems as $item) {
            $tagihanSparepartDiagnosa += (int) $item->harga_jual * (int) $item->jumlah;
            $modalSparepartDiagnosa   += (int) $item->harga_beli * (int) $item->jumlah;
        }

        // 3. Tagihan KU (harga_jual × jumlah dari laporan berlabel KU — ditagihkan ke pelanggan)
        $laporanKU = $struk->kerusakanDiluarDiagnosa()
            ->whereHas('kategoriKerusakan', fn($q) => $q->where('kode', 'KU'))
            ->with(['penggunaanSparepart', 'kategoriKerusakan'])
            ->get();

        $tagihanSparepartKU = 0;
        foreach ($laporanKU as $lap) {
            foreach ($lap->penggunaanSparepart as $item) {
                $tagihanSparepartKU += (int) $item->harga_jual * (int) $item->jumlah;
            }
        }

        // 4. Basis & jasa
        $basis       = $tagihanSparepartDiagnosa + $tarif + $tagihanSparepartKU;
        $nominalJasa = (int) round($basis * $persenJasa / 100);
        $totalBayar  = $basis + $nominalJasa;

        // 5. Pembagian jasa
        $bagianTeknisi = (int) floor($nominalJasa * $persenTeknisi / 100);
        $bagianLayanan = $nominalJasa - $bagianTeknisi;

        // 6. Kerugian dari laporan non-KU (dari harga BELI / modal)
        $laporanNonKU = $struk->kerusakanDiluarDiagnosa()
            ->whereHas('kategoriKerusakan', fn($q) => $q->whereNotIn('kode', ['KU']))
            ->with(['penggunaanSparepart', 'kategoriKerusakan'])
            ->get();

        $kerugianTeknisi = 0;
        $kerugianLayanan = 0;

        foreach ($laporanNonKU as $lap) {
            $kat = $lap->kategoriKerusakan;
            if (!$kat) continue;

            // Ambil persentase dari kolom baru (v2) jika ada, fallback ke persen_potongan lama
            $pTek = isset($kat->persentase_teknisi) ? (int) $kat->persentase_teknisi : 0;
            $pLay = isset($kat->persentase_layanan) ? (int) $kat->persentase_layanan : 0;

            // CD: 0% keduanya
            if ($kat->kode === 'CD') {
                continue;
            }

            foreach ($lap->penggunaanSparepart as $item) {
                $modal = (int) $item->harga_beli * (int) $item->jumlah;
                $kerugianTeknisi += (int) round($modal * $pTek / 100);
                $kerugianLayanan += (int) round($modal * $pLay / 100);
            }
        }

        // 7. Pendapatan bersih
        $pendapatanTeknisi = max(0, $bagianTeknisi - $kerugianTeknisi);
        $pendapatanLayanan = $bagianLayanan + $tagihanSparepartDiagnosa + $tarif + $tagihanSparepartKU - $kerugianLayanan;

        // 8. DP & sisa bayar (via riwayat_dp atau tabel pembayaran lama)
        $dpDibayar       = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');
        $pelunasanDibayar = (int) $struk->pembayaran()->where('jenis', 'pelunasan')->sum('jumlah');
        $pengembalian    = (int) $struk->pembayaran()->where('jenis', 'pengembalian')->sum('jumlah');
        $sisaBayar       = $totalBayar - $dpDibayar - $pelunasanDibayar + $pengembalian;
        $kembalian       = max(0, -$sisaBayar); // jika kelebihan bayar

        // 9. Potongan tagihan aktif (backward compat)
        $potonganTagihan = (int) $struk->penyesuaianTagihan()
            ->whereNull('dibatalkan_pada')
            ->sum('nominal');

        $tagihanAkhir = max(0, $totalBayar - $potonganTagihan);

        return [
            // Tarif & persentase
            'tarif'                     => $tarif,
            'persentase_jasa'           => $persenJasa,
            'persen_teknisi'            => $persenTeknisi,
            'persen_layanan'            => $persenLayanan,
            // Sparepart
            'tagihan_sparepart'         => $tagihanSparepartDiagnosa,
            'tagihan_sparepart_ku'      => $tagihanSparepartKU,
            'total_sparepart'           => $tagihanSparepartDiagnosa + $tagihanSparepartKU,
            'total_modal_ditagihkan'    => $modalSparepartDiagnosa,
            // Jasa
            'nominal_jasa'              => $nominalJasa,
            'basis'                     => $basis,
            // Total
            'total_yang_harus_dibayar'  => $totalBayar,
            'total_tagihan'             => $totalBayar, // alias backward compat
            'potongan_tagihan'          => $potonganTagihan,
            'tagihan_akhir'             => $tagihanAkhir,
            // Bayar
            'dp_dibayar'                => $dpDibayar,
            'pelunasan_dibayar'         => $pelunasanDibayar,
            'pengembalian_dibayar'      => $pengembalian,
            'sisa_bayar'                => $sisaBayar,
            'kembalian'                 => $kembalian,
            // Kerugian
            'kerugian_teknisi'          => $kerugianTeknisi,
            'kerugian_layanan'          => $kerugianLayanan,
            // Pendapatan
            'bagian_teknisi'            => $bagianTeknisi,
            'bagian_layanan'            => $bagianLayanan,
            'pendapatan_teknisi'        => $pendapatanTeknisi,
            'pendapatan_layanan'        => $pendapatanLayanan,
            // Backward compat untuk SettlementService
            'teknisi_awal'              => $bagianTeknisi,
            'toko_jasa'                 => $bagianLayanan,
            'potongan_teknisi'          => max(0, $bagianTeknisi - $pendapatanTeknisi),
            'teknisi_akhir'             => $pendapatanTeknisi,
            'untung_sparepart'          => $tagihanSparepartDiagnosa + $tagihanSparepartKU - $modalSparepartDiagnosa,
            'kerugian'                  => $kerugianTeknisi + $kerugianLayanan,
            'hasil_toko'                => $pendapatanLayanan,
        ];
    }

    /**
     * Baca dari kolom snapshot (struk sudah dikunci).
     */
    public function fromSnapshot(Struk $struk): array
    {
        $tarif    = (int) $struk->snap_nominal_tarif;
        $pJasa    = (int) $struk->snap_persentase_jasa;
        $pTek     = (int) $struk->snap_persen_teknisi;
        $pLay     = (int) $struk->snap_persen_layanan;
        $spDiag   = (int) $struk->snap_tagihan_sparepart;
        $spKU     = (int) $struk->snap_tagihan_sparepart_ku;
        $jasa     = (int) $struk->snap_nominal_jasa;
        $totalByr = (int) $struk->snap_total_yang_harus_dibayar;
        $kgTek    = (int) $struk->snap_kerugian_teknisi;
        $kgLay    = (int) $struk->snap_kerugian_layanan;
        $pdTek    = (int) $struk->snap_pendapatan_teknisi;
        $pdLay    = (int) $struk->snap_pendapatan_layanan;
        $kembalian = (int) $struk->snap_kembalian_pelanggan;

        $basis       = $spDiag + $tarif + $spKU;
        $bagianTek   = (int) floor($jasa * $pTek / 100);
        $bagianLay   = $jasa - $bagianTek;

        $dpDibayar       = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');
        $pelunasanDibayar = (int) $struk->pembayaran()->where('jenis', 'pelunasan')->sum('jumlah');
        $pengembalian    = (int) $struk->pembayaran()->where('jenis', 'pengembalian')->sum('jumlah');
        $sisaBayar       = $totalByr - $dpDibayar - $pelunasanDibayar + $pengembalian;

        $potonganTagihan = (int) $struk->penyesuaianTagihan()->whereNull('dibatalkan_pada')->sum('nominal');

        return [
            'tarif'                     => $tarif,
            'persentase_jasa'           => $pJasa,
            'persen_teknisi'            => $pTek,
            'persen_layanan'            => $pLay,
            'tagihan_sparepart'         => $spDiag,
            'tagihan_sparepart_ku'      => $spKU,
            'total_sparepart'           => $spDiag + $spKU,
            'total_modal_ditagihkan'    => 0,
            'nominal_jasa'              => $jasa,
            'basis'                     => $basis,
            'total_yang_harus_dibayar'  => $totalByr,
            'total_tagihan'             => $totalByr,
            'potongan_tagihan'          => $potonganTagihan,
            'tagihan_akhir'             => max(0, $totalByr - $potonganTagihan),
            'dp_dibayar'                => $dpDibayar,
            'pelunasan_dibayar'         => $pelunasanDibayar,
            'pengembalian_dibayar'      => $pengembalian,
            'sisa_bayar'                => $sisaBayar,
            'kembalian'                 => $kembalian,
            'kerugian_teknisi'          => $kgTek,
            'kerugian_layanan'          => $kgLay,
            'bagian_teknisi'            => $bagianTek,
            'bagian_layanan'            => $bagianLay,
            'pendapatan_teknisi'        => $pdTek,
            'pendapatan_layanan'        => $pdLay,
            'teknisi_awal'              => $bagianTek,
            'toko_jasa'                 => $bagianLay,
            'potongan_teknisi'          => max(0, $bagianTek - $pdTek),
            'teknisi_akhir'             => $pdTek,
            'untung_sparepart'          => 0,
            'kerugian'                  => $kgTek + $kgLay,
            'hasil_toko'                => $pdLay,
        ];
    }

    /**
     * Hitung kalkulasi pembatalan biasa sebelum perbaikan dimulai.
     * Service berat: biaya diagnosa 3% dari DP, pengembalian sisanya.
     * Service ringan: tanpa biaya diagnosa.
     */
    public function calculateCancellation(Struk $struk): array
    {
        $dpDibayar = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');

        if ($dpDibayar <= 0 || $struk->jenis_service === 'ringan') {
            return [
                'dp_dibayar'      => $dpDibayar,
                'biaya_diagnosa'  => 0,
                'pengembalian'    => $dpDibayar,
                'bagian_teknisi'  => 0,
                'bagian_toko'     => 0,
            ];
        }

        $persenBiayaDiagnosa   = (int) ($struk->persen_biaya_diagnosa ?: 3);
        $diagnosaBagianTeknisi = (int) ($struk->diagnosa_bagian_teknisi ?: 70);

        $biayaDiagnosa  = (int) floor(($dpDibayar * $persenBiayaDiagnosa) / 100);
        $pengembalian   = $dpDibayar - $biayaDiagnosa;
        $bagianTeknisi  = (int) floor(($biayaDiagnosa * $diagnosaBagianTeknisi) / 100);
        $bagianToko     = $biayaDiagnosa - $bagianTeknisi;

        return [
            'dp_dibayar'     => $dpDibayar,
            'biaya_diagnosa' => $biayaDiagnosa,
            'pengembalian'   => $pengembalian,
            'bagian_teknisi' => $bagianTeknisi,
            'bagian_toko'    => $bagianToko,
        ];
    }

    /**
     * Hitung kalkulasi penutupan manual.
     */
    public function calculateManualClosure(
        Struk $struk,
        int $nominal,
        int $bagianTeknisi,
        int $bagianToko,
        int $modalHilang
    ): array {
        $dpDibayar = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');
        $selisih   = $nominal - $dpDibayar;
        $hasilToko = $bagianToko - $modalHilang;

        return [
            'dp_dibayar'     => $dpDibayar,
            'nominal'        => $nominal,
            'bagian_teknisi' => $bagianTeknisi,
            'bagian_toko'    => $bagianToko,
            'selisih'        => $selisih,
            'modal_hilang'   => $modalHilang,
            'hasil_toko'     => $hasilToko,
        ];
    }

    /**
     * Siapkan array snapshot untuk disimpan ke kolom struk saat tahapan = selesai.
     */
    public function buildSnapshot(Struk $struk): array
    {
        $calc = $this->calculateLive($struk);

        $dpDibayar       = $calc['dp_dibayar'];
        $pelunasan       = $calc['pelunasan_dibayar'];
        $pengembalian    = $calc['pengembalian_dibayar'];
        $totalBayar      = $calc['total_yang_harus_dibayar'];
        $kembalian       = max(0, ($dpDibayar + $pelunasan - $pengembalian) - $totalBayar);

        return [
            'snap_nominal_tarif'          => $calc['tarif'],
            'snap_persentase_jasa'        => $calc['persentase_jasa'],
            'snap_persen_teknisi'         => $calc['persen_teknisi'],
            'snap_persen_layanan'         => $calc['persen_layanan'],
            'snap_tagihan_sparepart'      => $calc['tagihan_sparepart'],
            'snap_tagihan_sparepart_ku'   => $calc['tagihan_sparepart_ku'],
            'snap_nominal_jasa'           => $calc['nominal_jasa'],
            'snap_total_yang_harus_dibayar' => $calc['total_yang_harus_dibayar'],
            'snap_kerugian_teknisi'       => $calc['kerugian_teknisi'],
            'snap_kerugian_layanan'       => $calc['kerugian_layanan'],
            'snap_pendapatan_teknisi'     => $calc['pendapatan_teknisi'],
            'snap_pendapatan_layanan'     => $calc['pendapatan_layanan'],
            'snap_kembalian_pelanggan'    => $kembalian,
            'dikunci_pada'               => now(),
        ];
    }
}
