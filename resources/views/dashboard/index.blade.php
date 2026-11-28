@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header Dashboard -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard {{ ucfirst($user->role) }}</h1>
            <p class="text-sm text-gray-500">Selamat datang kembali, <strong>{{ $user->nama_pengguna }}</strong>.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="text-xs bg-gray-100 text-gray-700 px-3 py-1.5 rounded-full font-medium">
                Role: {{ ucfirst($user->role) }} {{ $user->jabatan ? '('.$user->jabatan->nama_jabatan.')' : '' }}
            </span>
            <span class="text-xs bg-emerald-100 text-emerald-800 px-3 py-1.5 rounded-full font-medium">
                {{ now()->translatedFormat('l, d F Y') }}
            </span>
        </div>
    </div>

    <!-- 1. TAMPILAN ADMIN -->
    @if($user->isAdmin())
    <!-- KPI Finansial Bulan Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-emerald-100">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Uang Masuk Bulan Ini</div>
            <div class="text-2xl font-black text-emerald-600 mt-2">Rp{{ number_format($stats['uang_masuk_bulan_ini'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Total arus kas netto</div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-blue-100">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Pendapatan Jasa Bulan Ini</div>
            <div class="text-2xl font-black text-blue-600 mt-2">Rp{{ number_format($stats['pendapatan_jasa_bulan_ini'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Struk selesai ditutup</div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-purple-100">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Hasil Bersih Toko Bulan Ini</div>
            <div class="text-2xl font-black text-purple-600 mt-2">Rp{{ number_format($stats['hasil_toko_bulan_ini'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Laba operasional toko</div>
        </div>
    </div>

    <!-- Ringkasan Operasional -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Struk Aktif Berjalan</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['struk_aktif'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Dari {{ $stats['total_struk'] ?? 0 }} total struk</div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Unit Siap Diambil</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['unit_penyerahan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Tahap penyerahan unit</div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Total Pengguna Terdaftar</div>
            <div class="text-3xl font-extrabold text-purple-600 mt-2">{{ ($stats['total_pelanggan'] ?? 0) + ($stats['total_teknisi'] ?? 0) }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $stats['total_teknisi'] ?? 0 }} Teknisi &bull; {{ $stats['total_pelanggan'] ?? 0 }} Pelanggan</div>
        </div>

        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Sparepart Stok Kritis</div>
            <div class="text-3xl font-extrabold {{ ($stats['sparepart_kritis'] ?? 0) > 0 ? 'text-red-600' : 'text-gray-700' }} mt-2">{{ $stats['sparepart_kritis'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Stok &le; 2 unit</div>
        </div>
    </div>

    <!-- Banner Pintas Laporan & Analitik Toko -->
    <div class="bg-gradient-to-r from-emerald-600 to-teal-700 rounded-xl p-6 text-white shadow-md flex flex-col md:flex-row items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-bold">Laporan &amp; Analitik Keuangan Toko Lengkap</h3>
            <p class="text-xs text-emerald-100 mt-1">
                Akses grafik Chart.js harian, pemisahan arus kas vs pendapatan, rekapitulasi kerusakan per golongan (CD, KK, KU, KR, KB), dan pemantauan unit penyerahan.
            </p>
        </div>
        <a href="{{ route('laporan.index') }}" class="px-5 py-2.5 bg-white text-emerald-800 font-bold text-xs rounded-lg hover:bg-emerald-50 transition shadow whitespace-nowrap">
            Buka Laporan &amp; Grafik &rarr;
        </a>
    </div>

    <!-- Tabel Struk Terbaru -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Struk Service Terbaru</h2>
            <a href="{{ route('struk.index') }}" class="text-xs text-emerald-600 hover:underline font-semibold">Lihat Semua Struk &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode &amp; Tanggal</th>
                        <th class="px-4 py-3 text-left">Pelanggan</th>
                        <th class="px-4 py-3 text-left">Unit / Merek</th>
                        <th class="px-4 py-3 text-left">Teknisi</th>
                        <th class="px-4 py-3 text-center">Tahapan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($data['struk_terbaru'] ?? [] as $st)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-bold text-emerald-600">{{ $st->kode_service }}</span>
                            <div class="text-[11px] text-gray-400">{{ $st->tanggal_masuk->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $st->pelanggan->nama_pengguna }}</td>
                        <td class="px-4 py-3 text-gray-800">{{ $st->merek_tipe }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $st->teknisi->nama_pengguna }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ ucfirst(str_replace('_', ' ', $st->tahapan)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('struk.show', $st) }}" class="text-blue-600 hover:underline font-bold">Detail &rarr;</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-4 text-center text-gray-400">Belum ada struk tercatat.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. TAMPILAN TEKNISI -->
    @elseif($user->isTeknisi())
    <!-- Kartu Statistik Tugas -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tugas Pengerjaan Aktif</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['tugas_aktif'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Ditugaskan pada Anda</div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tahap Diagnosa</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['tugas_diagnosa'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Perlu pemeriksaan awal</div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tahap Perbaikan</div>
            <div class="text-3xl font-extrabold text-indigo-600 mt-2">{{ $stats['tugas_perbaikan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Sedang dikerjakan</div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Unit Selesai</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['selesai_pribadi'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Selesai diperbaiki</div>
        </div>
    </div>

    <!-- Ringkasan Pendapatan Pribadi Teknisi (Strict Data Shielding) -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Ringkasan Pendapatan Jasa Teknisi</h2>
            <p class="text-xs text-gray-500">Rekapitulasi hak pendapatan pribadi dari unit service yang selesai Anda kerjakan</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                <div class="text-xs text-gray-500 font-semibold uppercase">Total Jatah Awal</div>
                <div class="text-xl font-bold text-gray-900 mt-1">Rp{{ number_format($stats['total_jatah_awal'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-[11px] text-gray-400 mt-0.5">Sesuai persentase kerumitan</div>
            </div>

            <div class="p-4 bg-red-50 rounded-lg border border-red-200">
                <div class="text-xs text-red-600 font-semibold uppercase">Total Potongan KR / KB</div>
                <div class="text-xl font-bold text-red-700 mt-1">Rp{{ number_format($stats['total_potongan_kr_kb'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-[11px] text-red-500 mt-0.5">Kelalaian ringan &amp; berat</div>
            </div>

            <div class="p-4 bg-emerald-50 rounded-lg border border-emerald-200">
                <div class="text-xs text-emerald-700 font-semibold uppercase">Pendapatan Bersih Diterima</div>
                <div class="text-2xl font-black text-emerald-700 mt-1">Rp{{ number_format($stats['pendapatan_bersih_teknisi'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-[11px] text-emerald-600 mt-0.5">Jatah akhir setelah penyesuaian</div>
            </div>
        </div>
    </div>

    <!-- Daftar Tugas Aktif Teknisi -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Daftar Tugas Service Aktif</h2>
            <span class="text-xs font-bold text-blue-600">{{ count($data['tugas_aktif_list'] ?? []) }} Unit Berjalan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Struk</th>
                        <th class="px-4 py-3 text-left">Merek / Tipe</th>
                        <th class="px-4 py-3 text-left">Keluhan</th>
                        <th class="px-4 py-3 text-center">Tahapan</th>
                        <th class="px-4 py-3 text-center">Status Pengerjaan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($data['tugas_aktif_list'] ?? [] as $st)
                    <tr>
                        <td class="px-4 py-3 font-bold text-emerald-600">{{ $st->kode_service }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $st->merek_tipe }}</td>
                        <td class="px-4 py-3 text-gray-600 max-w-xs truncate">{{ $st->keluhan }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-blue-800 border border-blue-200">
                                {{ ucfirst(str_replace('_', ' ', $st->tahapan)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-700">
                                {{ ucfirst($st->status_pengerjaan) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('struk.show', $st) }}" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded shadow-sm text-[11px]">
                                Kerjakan &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Tidak ada tugas aktif yang sedang ditugaskan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Jatah Teknisi -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Riwayat Jatah Service yang Selesai</h2>
            <p class="text-xs text-gray-500">Transparansi jatah pendapatan Anda per struk pengerjaan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Struk</th>
                        <th class="px-4 py-3 text-left">Unit</th>
                        <th class="px-4 py-3 text-right">Jatah Awal</th>
                        <th class="px-4 py-3 text-right">Potongan KR/KB</th>
                        <th class="px-4 py-3 text-right">Jatah Akhir Diterima</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($data['riwayat_pendapatan'] ?? [] as $rp)
                    <tr>
                        <td class="px-4 py-3 font-bold text-emerald-600">{{ $rp->struk->kode_service }}</td>
                        <td class="px-4 py-3 text-gray-800">{{ $rp->struk->merek_tipe }}</td>
                        <td class="px-4 py-3 text-right text-gray-700">Rp{{ number_format($rp->jatah_awal, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-red-600">
                            {{ $rp->potongan > 0 ? '-Rp' . number_format($rp->potongan, 0, ',', '.') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-black text-emerald-700">
                            Rp{{ number_format($rp->jatah_akhir, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('struk.show', $rp->struk) }}" class="text-blue-600 hover:underline font-semibold">Lihat &rarr;</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-4 text-center text-gray-400">Belum ada riwayat pembagian jasa selesai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. TAMPILAN PELANGGAN -->
    @else
    <!-- Ringkasan Service Pelanggan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Service Sedang Berjalan</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['service_berjalan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Dalam proses perbaikan</div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Menunggu Persetujuan Anda</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['menunggu_persetujuan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Butuh konfirmasi biaya</div>
        </div>
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Siap Diambil</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['siap_diambil'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Selesai diperbaiki</div>
        </div>
    </div>

    <!-- Daftar Service Pelanggan (Data Shielding Strictly Applied) -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Daftar Service Barang Anda</h2>
            <p class="text-xs text-gray-500">Pantau perkembangan status pengerjaan, persetujuan biaya, dan pengambilan unit</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Service</th>
                        <th class="px-4 py-3 text-left">Barang / Tipe</th>
                        <th class="px-4 py-3 text-center">Tahapan Pengerjaan</th>
                        <th class="px-4 py-3 text-right">Tagihan Akhir</th>
                        <th class="px-4 py-3 text-right">DP / Terbayar</th>
                        <th class="px-4 py-3 text-right">Sisa Bayar</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($data['daftar_service'] ?? [] as $item)
                    @php
                        $st = $item['struk'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-bold text-emerald-600">
                            {{ $st->kode_service }}
                            <div class="text-[11px] text-gray-400 font-normal">{{ $st->tanggal_masuk->format('d/m/Y') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">{{ $st->merek_tipe }}</div>
                            <div class="text-gray-500 text-[11px]">{{ $st->kategori_barang }}</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                                {{ $st->tahapan === 'penyerahan' ? 'bg-blue-100 text-blue-800' : ($st->tahapan === 'menunggu_persetujuan' ? 'bg-amber-100 text-amber-800 animate-pulse' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ ucfirst(str_replace('_', ' ', $st->tahapan)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900">
                            Rp{{ number_format($item['tagihan_akhir'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-emerald-600">
                            Rp{{ number_format($item['dp_dibayar'], 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right font-bold {{ $item['sisa_bayar'] > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                            {{ $item['sisa_bayar'] > 0 ? 'Rp' . number_format($item['sisa_bayar'], 0, ',', '.') : 'LUNAS' }}
                        </td>
                        <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                            @if($st->tahapan === 'menunggu_persetujuan')
                            <a href="{{ route('persetujuan.show', $st) }}" class="inline-block px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded font-bold text-[11px] shadow-sm animate-pulse">
                                Setujui Biaya &rarr;
                            </a>
                            @endif
                            <a href="{{ route('struk.show', $st) }}" class="inline-block px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded font-semibold text-[11px]">
                                Tracking &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">
                            Anda belum memiliki riwayat service unit di toko kami.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
