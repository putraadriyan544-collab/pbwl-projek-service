<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\HasilKeuangan;
use App\Models\KoreksiKeuangan;
use App\Models\PembagianTeknisi;
use App\Models\Pembayaran;
use App\Models\Sparepart;
use App\Models\Struk;
use App\Services\ServiceCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    protected ServiceCalculator $calculator;

    public function __construct(ServiceCalculator $calculator)
    {
        $this->calculator = $calculator;
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [];
        $data = [];

        if ($user->isAdmin()) {
            $awalBulan = Carbon::now()->startOfMonth();
            $akhirBulan = Carbon::now()->endOfMonth();

            // Finansial bulan berjalan
            $uangMasuk = (int) Pembayaran::whereBetween('created_at', [$awalBulan, $akhirBulan])
                ->whereIn('jenis', ['dp', 'pelunasan'])
                ->sum('jumlah') - (int) Pembayaran::whereBetween('created_at', [$awalBulan, $akhirBulan])
                ->where('jenis', 'pengembalian')
                ->sum('jumlah');

            $pendapatanJasa = (int) HasilKeuangan::whereBetween('tanggal_tutup', [$awalBulan, $akhirBulan])
                ->sum('pendapatan_jasa');

            $hasilToko = (int) HasilKeuangan::whereBetween('tanggal_tutup', [$awalBulan, $akhirBulan])
                ->sum('hasil_toko');

            // Fallback / Agregat dari struk snapshot (algoritma v2)
            $snapJasa = (int) Struk::where('tahapan', 'selesai')
                ->whereBetween('dikunci_pada', [$awalBulan, $akhirBulan])
                ->sum('snap_nominal_jasa');

            $snapLayanan = (int) Struk::where('tahapan', 'selesai')
                ->whereBetween('dikunci_pada', [$awalBulan, $akhirBulan])
                ->sum('snap_pendapatan_layanan');

            if ($pendapatanJasa === 0 && $snapJasa > 0) {
                $pendapatanJasa = $snapJasa;
            }
            if ($hasilToko === 0 && $snapLayanan > 0) {
                $hasilToko = $snapLayanan;
            }

            $stats = [
                'total_struk' => Struk::count(),
                'struk_aktif' => Struk::whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])->count(),
                'unit_penyerahan' => Struk::where('tahapan', 'penyerahan')->count(),
                'total_pelanggan' => Akun::where('role', 'pelanggan')->count(),
                'total_teknisi' => Akun::where('role', 'teknisi')->count(),
                'sparepart_kritis' => Sparepart::where('stok', '<=', 2)->count(),
                'uang_masuk_bulan_ini' => max(0, $uangMasuk),
                'pendapatan_jasa_bulan_ini' => $pendapatanJasa,
                'hasil_toko_bulan_ini' => $hasilToko,
            ];

            // Unit aktif terbaru
            $data['struk_terbaru'] = Struk::with(['pelanggan', 'teknisi'])
                ->latest('id')
                ->take(8)
                ->get();

        } elseif ($user->isTeknisi()) {
            // Pekerjaan teknisi login
            $tugasAktif = Struk::where('id_teknisi', $user->id)
                ->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])
                ->with(['pelanggan'])
                ->latest('id')
                ->get();

            // Finansial pribadi teknisi (dari tabel pembagian_teknisi & koreksi_keuangan)
            $totalJatahAwal = (int) PembagianTeknisi::where('id_teknisi', $user->id)->sum('jatah_awal');
            $totalPotonganKrKb = (int) PembagianTeknisi::where('id_teknisi', $user->id)->sum('potongan');
            $totalJatahAkhir = (int) PembagianTeknisi::where('id_teknisi', $user->id)->sum('jatah_akhir');
            $koreksiPribadi = (int) KoreksiKeuangan::where('id_teknisi', $user->id)->sum('selisih_teknisi');

            $pendapatanBersihTeknisi = $totalJatahAkhir + $koreksiPribadi;

            $stats = [
                'tugas_aktif' => $tugasAktif->count(),
                'tugas_diagnosa' => Struk::where('id_teknisi', $user->id)->where('tahapan', 'diagnosa')->count(),
                'tugas_perbaikan' => Struk::where('id_teknisi', $user->id)->where('tahapan', 'perbaikan')->count(),
                'selesai_pribadi' => Struk::where('id_teknisi', $user->id)->where('tahapan', 'selesai')->count(),
                'total_jatah_awal' => $totalJatahAwal,
                'total_potongan_kr_kb' => $totalPotonganKrKb,
                'pendapatan_bersih_teknisi' => $pendapatanBersihTeknisi,
            ];

            // Riwayat pembagian jasa teknisi (Strict Shielding: hanya jatah dan potongan pribadi)
            $data['riwayat_pendapatan'] = PembagianTeknisi::where('id_teknisi', $user->id)
                ->with(['struk.pelanggan'])
                ->latest('id')
                ->take(10)
                ->get();

            $data['tugas_aktif_list'] = $tugasAktif;

        } else {
            // Pelanggan: Daftar service pribadi dengan rincian biaya yang aman
            $strukPelanggan = Struk::where('id_pelanggan', $user->id)
                ->with(['teknisi', 'persetujuanAktif', 'pembayaran'])
                ->latest('id')
                ->get();

            $stats = [
                'service_berjalan' => $strukPelanggan->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])->count(),
                'menunggu_persetujuan' => $strukPelanggan->where('tahapan', 'menunggu_persetujuan')->count(),
                'siap_diambil' => $strukPelanggan->where('tahapan', 'penyerahan')->count(),
                'total_riwayat' => $strukPelanggan->count(),
            ];

            // Hitung tagihan dan sisa bayar untuk setiap struk (Shielding aman)
            $data['daftar_service'] = $strukPelanggan->map(function ($st) {
                $calc = $this->calculator->calculateCompletion($st);
                return [
                    'struk' => $st,
                    'tagihan_akhir' => $calc['tagihan_akhir'],
                    'dp_dibayar' => $calc['dp_dibayar'],
                    'sisa_bayar' => $calc['sisa_bayar'],
                ];
            });
        }

        return view('dashboard.index', compact('stats', 'user', 'data'));
    }
}
