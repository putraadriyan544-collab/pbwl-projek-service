<?php

namespace App\Http\Controllers;

use App\Models\HasilKeuangan;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\KoreksiKeuangan;
use App\Models\MutasiStok;
use App\Models\Pembayaran;
use App\Models\Struk;
use App\Services\ServiceCalculator;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    protected ServiceCalculator $calculator;

    public function __construct(ServiceCalculator $calculator)
    {
        $this->calculator = $calculator;
    }

    /**
     * Tampilkan halaman laporan analitik dan grafik performa toko.
     * Hanya dapat diakses oleh Admin.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (!$user->isAdmin()) {
            abort(403, 'Hanya admin yang memiliki wewenang mengakses laporan keuangan & analitik.');
        }

        // 1. Rentang Tanggal Filter (Default: awal bulan ini s.d. hari ini)
        $tanggalMulaiInput = $request->input('tanggal_mulai', Carbon::now()->startOfMonth()->toDateString());
        $tanggalSelesaiInput = $request->input('tanggal_selesai', Carbon::now()->toDateString());

        $tanggalMulai = Carbon::parse($tanggalMulaiInput)->startOfDay();
        $tanggalSelesai = Carbon::parse($tanggalSelesaiInput)->endOfDay();

        // 2. Indikator Kunci Finansial (KPI):
        // a. Uang Masuk (Cash Flow): semua pembayaran net (pembayaran jenis dp & pelunasan dikurangi pengembalian)
        $pembayaranMasuk = (int) Pembayaran::whereBetween('created_at', [$tanggalMulai, $tanggalSelesai])
            ->whereIn('jenis', ['dp', 'pelunasan'])
            ->sum('jumlah');

        $pengembalianKas = (int) Pembayaran::whereBetween('created_at', [$tanggalMulai, $tanggalSelesai])
            ->where('jenis', 'pengembalian')
            ->sum('jumlah');

        $totalUangMasuk = max(0, $pembayaranMasuk - $pengembalianKas);

        // b. Pendapatan Jasa: sum hasil_keuangan.pendapatan_jasa pada rentang tanggal_tutup atau snap_nominal_jasa
        $pendapatanJasaStruk = (int) HasilKeuangan::whereBetween('tanggal_tutup', [$tanggalMulai, $tanggalSelesai])
            ->sum('pendapatan_jasa');

        $snapJasaStruk = (int) Struk::where('tahapan', 'selesai')
            ->whereBetween('dikunci_pada', [$tanggalMulai, $tanggalSelesai])
            ->sum('snap_nominal_jasa');

        // Koreksi keuangan: selisih toko (koreksi positif/negatif atas hasil toko)
        $koreksiToko = (int) KoreksiKeuangan::whereBetween('created_at', [$tanggalMulai, $tanggalSelesai])
            ->sum('selisih_toko');

        $totalPendapatanJasa = $pendapatanJasaStruk > 0 ? $pendapatanJasaStruk : $snapJasaStruk;

        // c. Hasil Bersih Toko: sum hasil_keuangan.hasil_toko pada rentang tanggal_tutup + koreksi toko atau snap_pendapatan_layanan
        $hasilTokoStruk = (int) HasilKeuangan::whereBetween('tanggal_tutup', [$tanggalMulai, $tanggalSelesai])
            ->sum('hasil_toko');

        $snapLayananStruk = (int) Struk::where('tahapan', 'selesai')
            ->whereBetween('dikunci_pada', [$tanggalMulai, $tanggalSelesai])
            ->sum('snap_pendapatan_layanan');

        $totalHasilToko = ($hasilTokoStruk > 0 ? $hasilTokoStruk : $snapLayananStruk) + $koreksiToko;

        // d. Total Sparepart Keluar (unit/item) — kolom: jenis (bukan jenis_mutasi), waktu = created_at
        $totalSparepartKeluar = (int) MutasiStok::whereBetween('created_at', [$tanggalMulai, $tanggalSelesai])
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        // e. Total Kerugian Kerusakan Toko (kerugian_sparepart / snap_kerugian_layanan)
        $totalKerugianToko = (int) HasilKeuangan::whereBetween('tanggal_tutup', [$tanggalMulai, $tanggalSelesai])
            ->sum('kerugian_sparepart');

        if ($totalKerugianToko === 0) {
            $totalKerugianToko = (int) Struk::where('tahapan', 'selesai')
                ->whereBetween('dikunci_pada', [$tanggalMulai, $tanggalSelesai])
                ->sum('snap_kerugian_layanan');
        }

        // 3. Data Grafik Harian Chart.js
        $period = CarbonPeriod::create($tanggalMulai->copy()->startOfDay(), $tanggalSelesai->copy()->startOfDay());
        
        $chartLabels = [];
        $chartServiceMasuk = [];
        $chartUangMasuk = [];
        $chartPendapatanJasa = [];
        $chartHasilToko = [];

        foreach ($period as $date) {
            $formattedDate = $date->format('Y-m-d');
            $chartLabels[] = $date->format('d/m');

            // Volume service masuk harian
            $chartServiceMasuk[] = Struk::whereDate('tanggal_masuk', $formattedDate)->count();

            // Uang Masuk harian (Net)
            $masukHari = (int) Pembayaran::whereDate('created_at', $formattedDate)
                ->whereIn('jenis', ['dp', 'pelunasan'])
                ->sum('jumlah');
            $keluarHari = (int) Pembayaran::whereDate('created_at', $formattedDate)
                ->where('jenis', 'pengembalian')
                ->sum('jumlah');
            $chartUangMasuk[] = max(0, $masukHari - $keluarHari);

            // Pendapatan Jasa harian (dari struk yang ditutup hari tersebut)
            $jasaHari = (int) HasilKeuangan::whereDate('tanggal_tutup', $formattedDate)->sum('pendapatan_jasa');
            if ($jasaHari === 0) {
                $jasaHari = (int) Struk::where('tahapan', 'selesai')->whereDate('dikunci_pada', $formattedDate)->sum('snap_nominal_jasa');
            }
            $chartPendapatanJasa[] = $jasaHari;

            // Hasil Bersih Toko harian
            $tokoHari = (int) HasilKeuangan::whereDate('tanggal_tutup', $formattedDate)->sum('hasil_toko');
            if ($tokoHari === 0) {
                $tokoHari = (int) Struk::where('tahapan', 'selesai')->whereDate('dikunci_pada', $formattedDate)->sum('snap_pendapatan_layanan');
            }
            $chartHasilToko[] = $tokoHari;
        }

        // 4. Rincian Laporan Kerusakan per Golongan (CD, KK, KU, KR, KB)
        $kategoriKerusakanList = KategoriKerusakan::orderBy('id')->get();
        $rincianKerusakan = [];

        foreach ($kategoriKerusakanList as $kat) {
            $laporanQuery = KerusakanDiluarDiagnosa::where('id_kategori_kerusakan', $kat->id)
                ->whereBetween('created_at', [$tanggalMulai, $tanggalSelesai]);

            $totalKejadian = (clone $laporanQuery)->count();
            
            // Hitung total pengganti sparepart
            $laporans = (clone $laporanQuery)->with('penggunaanSparepart')->get();
            $biayaPengganti = 0;
            foreach ($laporans as $lap) {
                foreach ($lap->penggunaanSparepart as $sp) {
                    $biayaPengganti += (int) $sp->harga_beli * (int) $sp->jumlah;
                }
            }

            // Hitung potongan teknisi untuk KR & KB
            $potonganTeknisi = 0;
            if (in_array($kat->kode, ['KR', 'KB'])) {
                // Diambil dari pembagian_teknisi untuk struk terkait
                $strukIds = $laporans->pluck('id_struk')->unique();
                $potonganTeknisi = (int) DB::table('pembagian_teknisi')
                    ->whereIn('id_struk', $strukIds)
                    ->sum('potongan');
            }

            $kerugianTeknisiBaru = (int) (clone $laporanQuery)->sum('kerugian_teknisi');
            $kerugianLayananBaru = (int) (clone $laporanQuery)->sum('kerugian_layanan');
            if ($potonganTeknisi === 0 && $kerugianTeknisiBaru > 0) {
                $potonganTeknisi = $kerugianTeknisiBaru;
            }

            $rincianKerusakan[] = [
                'kode' => $kat->kode,
                'label' => $kat->label,
                'penanggung' => $kat->penanggung,
                'persen_potongan' => $kat->persen_potongan,
                'total_kejadian' => $totalKejadian,
                'biaya_pengganti' => $biayaPengganti,
                'potongan_teknisi' => $potonganTeknisi,
                'kerugian_layanan' => $kerugianLayananBaru,
            ];
        }

        // 5. Tabel Pemantauan Unit di Tahap Penyerahan (Modul 13)
        // Menampilkan unit yang siap diserahkan/diambil, lama menunggu, dan status pelunasannya
        $unitPenyerahan = Struk::where('tahapan', 'penyerahan')
            ->with(['pelanggan', 'teknisi', 'pembayaran', 'persetujuanAktif', 'penyesuaianTagihan'])
            ->orderBy('updated_at', 'asc')
            ->get()
            ->map(function ($struk) {
                $calc = $this->calculator->calculateCompletion($struk);
                
                // Lama menunggu dalam hari sejak update ke penyerahan
                $hariMenunggu = (int) Carbon::parse($struk->updated_at)->diffInDays(Carbon::now());

                // Kontak terakhir
                $kontakTerakhir = $struk->riwayatAktivitas()
                    ->where('aksi', 'like', '%kontak%')
                    ->orWhere('aksi', 'like', '%hubungi%')
                    ->orWhere('aksi', 'like', '%persetujuan%')
                    ->latest('waktu')
                    ->first();

                return [
                    'struk' => $struk,
                    'hari_menunggu' => $hariMenunggu,
                    'tagihan_akhir' => $calc['tagihan_akhir'],
                    'dp_dibayar' => $calc['dp_dibayar'],
                    'sisa_bayar' => $calc['sisa_bayar'],
                    'kontak_terakhir' => $kontakTerakhir ? $kontakTerakhir->waktu : $struk->updated_at,
                ];
            });

        return view('laporan.index', compact(
            'tanggalMulaiInput',
            'tanggalSelesaiInput',
            'totalUangMasuk',
            'totalPendapatanJasa',
            'totalHasilToko',
            'totalSparepartKeluar',
            'totalKerugianToko',
            'chartLabels',
            'chartServiceMasuk',
            'chartUangMasuk',
            'chartPendapatanJasa',
            'chartHasilToko',
            'rincianKerusakan',
            'unitPenyerahan'
        ));
    }
}
