@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header Dashboard -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard {{ ucfirst($user->role) }}</h1>
            <p class="text-sm text-gray-500">Selamat datang di sistem manajemen service elektronik.</p>
        </div>
        <div class="flex items-center space-x-2">
            <span class="text-xs bg-gray-100 text-gray-700 px-3 py-1.5 rounded-full font-medium">
                Jabatan: {{ $user->jabatan->nama_jabatan ?? '-' }}
            </span>
            <span class="text-xs bg-emerald-100 text-emerald-800 px-3 py-1.5 rounded-full font-medium">
                {{ now()->translatedFormat('l, d F Y') }}
            </span>
        </div>
    </div>

    <!-- Ringkasan Statistik Berdasarkan Role -->
    @if($user->isAdmin())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Struk Sedang Berjalan</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['struk_aktif'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Total riwayat struk: {{ $stats['total_struk'] ?? 0 }}</div>
        </div>

        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Unit Menunggu Diambil</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['unit_penyerahan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Tahap penyerahan & garansi</div>
        </div>

        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Total Pengguna Terdaftar</div>
            <div class="text-3xl font-extrabold text-purple-600 mt-2">{{ ($stats['total_pelanggan'] ?? 0) + ($stats['total_teknisi'] ?? 0) }}</div>
            <div class="text-xs text-gray-500 mt-1">{{ $stats['total_teknisi'] ?? 0 }} Teknisi &bull; {{ $stats['total_pelanggan'] ?? 0 }} Pelanggan</div>
        </div>
    </div>

    <!-- Menu Cepat Admin -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Navigasi Cepat Pengelolaan</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <a href="{{ route('akun.index') }}" class="p-4 border border-gray-200 rounded-lg hover:border-emerald-500 hover:shadow-sm transition flex items-center space-x-3 bg-gray-50 hover:bg-white">
                <div class="p-2 bg-purple-100 text-purple-600 rounded">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                </div>
                <div>
                    <div class="font-semibold text-sm text-gray-900">Kelola Akun</div>
                    <div class="text-xs text-gray-500">Admin, Teknisi, Pelanggan</div>
                </div>
            </a>
        </div>
    </div>
    @elseif($user->isTeknisi())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tugas Pengerjaan Aktif</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['tugas_aktif'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Ditugaskan pada Anda</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tahap Diagnosa</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['tugas_diagnosa'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Perlu pemeriksaan unit</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Tahap Perbaikan / QC</div>
            <div class="text-3xl font-extrabold text-indigo-600 mt-2">{{ $stats['tugas_perbaikan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Siap dikerjakan</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Selesai</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['selesai_pribadi'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Unit berhasil diservice</div>
        </div>
    </div>
    @else
    <!-- Pelanggan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Service Sedang Berjalan</div>
            <div class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['service_berjalan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Unit dalam proses perbaikan</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Menunggu Persetujuan Anda</div>
            <div class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['menunggu_persetujuan'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Estimasi biaya butuh konfirmasi</div>
        </div>
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Siap Diambil</div>
            <div class="text-3xl font-extrabold text-blue-600 mt-2">{{ $stats['siap_diambil'] ?? 0 }}</div>
            <div class="text-xs text-gray-500 mt-1">Unit selesai diperbaiki</div>
        </div>
    </div>
    @endif
</div>
@endsection
