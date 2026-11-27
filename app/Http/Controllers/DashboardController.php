<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Sparepart;
use App\Models\Struk;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [];

        if ($user->isAdmin()) {
            $stats = [
                'total_struk' => Struk::count(),
                'struk_aktif' => Struk::whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])->count(),
                'unit_penyerahan' => Struk::where('tahapan', 'penyerahan')->count(),
                'total_pelanggan' => Akun::where('role', 'pelanggan')->count(),
                'total_teknisi' => Akun::where('role', 'teknisi')->count(),
                'sparepart_kritis' => Sparepart::where('stok', '<=', 2)->count(),
            ];
        } elseif ($user->isTeknisi()) {
            $stats = [
                'tugas_aktif' => Struk::where('id_teknisi', $user->id)
                    ->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])
                    ->count(),
                'tugas_diagnosa' => Struk::where('id_teknisi', $user->id)
                    ->where('tahapan', 'diagnosa')
                    ->count(),
                'tugas_perbaikan' => Struk::where('id_teknisi', $user->id)
                    ->where('tahapan', 'perbaikan')
                    ->count(),
                'selesai_pribadi' => Struk::where('id_teknisi', $user->id)
                    ->where('tahapan', 'selesai')
                    ->count(),
            ];
        } else {
            // Pelanggan
            $stats = [
                'service_berjalan' => Struk::where('id_pelanggan', $user->id)
                    ->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])
                    ->count(),
                'menunggu_persetujuan' => Struk::where('id_pelanggan', $user->id)
                    ->where('tahapan', 'menunggu_persetujuan')
                    ->count(),
                'siap_diambil' => Struk::where('id_pelanggan', $user->id)
                    ->where('tahapan', 'penyerahan')
                    ->count(),
                'total_riwayat' => Struk::where('id_pelanggan', $user->id)->count(),
            ];
        }

        return view('dashboard.index', compact('stats', 'user'));
    }
}
