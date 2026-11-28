@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header & Filter Form -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan &amp; Analitik Toko</h1>
            <p class="text-sm text-gray-500">Pemantauan performa service, pendapatan, sparepart, dan arus kas keuangan.</p>
        </div>

        <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-center gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-gray-500 uppercase">Dari Tanggal</label>
                <input type="date" name="tanggal_mulai" value="{{ $tanggalMulaiInput }}" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-500 uppercase">Sampai Tanggal</label>
                <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesaiInput }}" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div class="pt-4">
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Peringatan / Penjelasan Pemisahan Keuangan Sesuai Modul 13 -->
    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r shadow-sm">
        <div class="flex items-start">
            <svg class="w-5 h-5 text-blue-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="text-xs text-blue-800 space-y-1">
                <div class="font-bold">Standar Akuntansi &amp; Pemisahan Arus Kas:</div>
                <p>
                    <strong>Uang Masuk (Cash Flow)</strong> mencatat seluruh dana yang diterima riil di kas (termasuk DP struk aktif).
                    Sebaliknya, <strong>Pendapatan Jasa</strong> dan <strong>Hasil Toko</strong> hanya diakui dan dicatat secara definitif setelah struk ditutup secara resmi (selesai/manual). Pembayaran DP pada struk berjalan belum diakui sebagai laba/pendapatan.
                </p>
            </div>
        </div>
    </div>

    <!-- Ringkasan Statistik Finansial (KPI Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- Uang Masuk -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Uang Masuk (Net)</div>
            <div class="text-2xl font-black text-emerald-600 mt-2">Rp{{ number_format($totalUangMasuk, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Total kas masuk periode ini</div>
        </div>

        <!-- Pendapatan Jasa -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Pendapatan Jasa</div>
            <div class="text-2xl font-black text-blue-600 mt-2">Rp{{ number_format($totalPendapatanJasa, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Dari struk yang telah ditutup</div>
        </div>

        <!-- Hasil Toko -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Hasil Bersih Toko</div>
            <div class="text-2xl font-black text-purple-600 mt-2">Rp{{ number_format($totalHasilToko, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Laba bersih operasional toko</div>
        </div>

        <!-- Sparepart Keluar -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Sparepart Keluar</div>
            <div class="text-2xl font-black text-amber-600 mt-2">{{ number_format($totalSparepartKeluar, 0, ',', '.') }} <span class="text-sm font-normal text-gray-500">unit</span></div>
            <div class="text-[11px] text-gray-500 mt-1">Digunakan untuk perbaikan</div>
        </div>

        <!-- Kerugian Kerusakan Toko -->
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-gray-500 tracking-wider">Kerugian Kerusakan</div>
            <div class="text-2xl font-black text-red-600 mt-2">Rp{{ number_format($totalKerugianToko, 0, ',', '.') }}</div>
            <div class="text-[11px] text-gray-500 mt-1">Ditanggung toko (KK, KR, KB)</div>
        </div>
    </div>

    <!-- Grafik Chart.js -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Grafik Volume Service -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-base font-bold text-gray-900">Grafik Volume Service Masuk</h2>
                <span class="text-xs bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full font-medium">Harian</span>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="serviceChart"></canvas>
            </div>
        </div>

        <!-- Grafik Finansial Harian -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-base font-bold text-gray-900">Grafik Arus Kas &amp; Pendapatan</h2>
                <span class="text-xs bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full font-medium">Dalam Rupiah</span>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="financeChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Kerusakan per Golongan -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="border-b border-gray-100 pb-3">
            <h2 class="text-base font-bold text-gray-900">Rincian Insiden &amp; Kerusakan per Golongan</h2>
            <p class="text-xs text-gray-500">Pencatatan insiden di luar diagnosa: CD (Cacat Default), KK (Kecelakaan Kerja), KU (User), KR (Kelalaian Ringan), KB (Kelalaian Berat)</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode &amp; Golongan</th>
                        <th class="px-4 py-3 text-center">Penanggung Biaya</th>
                        <th class="px-4 py-3 text-center">Ketentuan Potongan Teknisi</th>
                        <th class="px-4 py-3 text-center">Total Kejadian</th>
                        <th class="px-4 py-3 text-right">Biaya Pengganti Part</th>
                        <th class="px-4 py-3 text-right">Total Potongan Teknisi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rincianKerusakan as $rk)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-gray-900">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                                {{ in_array($rk['kode'], ['CD', 'KK']) ? 'bg-blue-100 text-blue-800' : ($rk['kode'] === 'KU' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                [{{ $rk['kode'] }}] {{ $rk['label'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-medium text-gray-700">{{ $rk['penanggung'] }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($rk['persen_potongan'] > 0)
                                <span class="font-bold text-red-600">{{ $rk['persen_potongan'] }}% dari jatah</span>
                            @else
                                <span class="text-gray-400">0% (Tidak dipotong)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-gray-800">{{ $rk['total_kejadian'] }} kali</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900">Rp{{ number_format($rk['biaya_pengganti'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold text-red-600">
                            {{ $rk['potongan_teknisi'] > 0 ? 'Rp' . number_format($rk['potongan_teknisi'], 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-3 text-center text-gray-400">Belum ada data kerusakan pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel Pemantauan Unit di Tahap Penyerahan (Modul 13) -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Pemantauan Unit di Tahap Penyerahan</h2>
                <p class="text-xs text-gray-500">Daftar unit yang telah selesai diperbaiki/lolos QC dan sedang menunggu diambil pelanggan</p>
            </div>
            <span class="text-xs bg-emerald-100 text-emerald-800 font-bold px-3 py-1 rounded-full">
                {{ $unitPenyerahan->count() }} Unit Siap Diambil
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Struk &amp; Unit</th>
                        <th class="px-4 py-3 text-left">Pelanggan &amp; Kontak</th>
                        <th class="px-4 py-3 text-center">Lama Menunggu</th>
                        <th class="px-4 py-3 text-right">Tagihan Akhir</th>
                        <th class="px-4 py-3 text-right">DP / Terbayar</th>
                        <th class="px-4 py-3 text-right">Sisa Tagihan</th>
                        <th class="px-4 py-3 text-center">Kontak Terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($unitPenyerahan as $item)
                    @php
                        $st = $item['struk'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('struk.show', $st) }}" class="font-bold text-emerald-600 hover:underline">
                                {{ $st->kode_service }}
                            </a>
                            <div class="text-gray-900 font-medium">{{ $st->merek_tipe }}</div>
                            <div class="text-[11px] text-gray-500">Teknisi: {{ $st->teknisi->nama_pengguna }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">{{ $st->pelanggan->nama_pengguna }}</div>
                            <div class="text-gray-500">{{ $st->pelanggan->nomor_telepon }}</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                                {{ $item['hari_menunggu'] > 7 ? 'bg-red-100 text-red-800' : ($item['hari_menunggu'] > 3 ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-800') }}">
                                {{ $item['hari_menunggu'] }} Hari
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
                        <td class="px-4 py-3 text-center text-gray-500">
                            {{ $item['kontak_terakhir'] ? Carbon\Carbon::parse($item['kontak_terakhir'])->format('d/m/Y') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                            <a href="{{ route('struk.pelunasan', $st) }}" class="inline-block px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold text-[11px] shadow-sm">
                                Pelunasan &rarr;
                            </a>
                            <a href="{{ route('struk.show', $st) }}" class="inline-block px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded font-medium text-[11px]">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-gray-400">
                            Tidak ada unit yang sedang menunggu di tahap penyerahan saat ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chart.js CDN & Script Inisialisasi -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const labels = @json($chartLabels);

        // 1. Chart Volume Service
        const ctxService = document.getElementById('serviceChart').getContext('2d');
        new Chart(ctxService, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Unit Service Masuk',
                    data: @json($chartServiceMasuk),
                    backgroundColor: 'rgba(34, 197, 94, 0.7)',
                    borderColor: 'rgb(34, 197, 94)',
                    borderWidth: 1,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        // 2. Chart Finansial
        const ctxFinance = document.getElementById('financeChart').getContext('2d');
        new Chart(ctxFinance, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Uang Masuk (Cash)',
                        data: @json($chartUangMasuk),
                        borderColor: 'rgb(16, 185, 129)',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Pendapatan Jasa',
                        data: @json($chartPendapatanJasa),
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.3,
                        fill: false
                    },
                    {
                        label: 'Hasil Toko',
                        data: @json($chartHasilToko),
                        borderColor: 'rgb(147, 51, 234)',
                        backgroundColor: 'rgba(147, 51, 234, 0.1)',
                        tension: 0.3,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endsection
