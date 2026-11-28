@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Struk Service</h1>
            <p class="text-sm text-gray-500">Daftar perbaikan HP, laptop, dan printer pelanggan</p>
        </div>
        @if(auth()->user()->isAdmin())
        <div>
            <a href="{{ route('struk.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Penerimaan Unit Baru
            </a>
        </div>
        @endif
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <form method="GET" action="{{ route('struk.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode service, merek, tipe, pelanggan..." 
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <select name="tahapan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Semua Tahapan</option>
                    @foreach(['penerimaan', 'diagnosa', 'menunggu_persetujuan', 'perbaikan', 'quality_control', 'penyerahan', 'selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'] as $t)
                        <option value="{{ $t }}" {{ request('tahapan') === $t ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $t)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Semua Status</option>
                    @foreach(['diproses', 'ditunda', 'menunggu_sparepart', 'selesai'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $s)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="w-full px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">
                    Filter
                </button>
                @if(request()->hasAny(['q', 'tahapan', 'status', 'jenis']))
                <a href="{{ route('struk.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition flex items-center justify-center">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Struk -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Kode Service</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Unit / Barang</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Teknisi</th>
                        <th class="px-4 py-3">Tahapan & Status</th>
                        <th class="px-4 py-3 text-right">Perkiraan Biaya</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($struks as $struk)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a href="{{ route('struk.show', $struk) }}" class="font-bold text-emerald-600 hover:text-emerald-800">
                                {{ $struk->kode_service }}
                            </a>
                            <div class="text-xs text-gray-400">{{ $struk->tanggal_masuk?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $struk->pelanggan->nama_pengguna }}</div>
                            <div class="text-xs text-gray-500">{{ $struk->pelanggan->nomor_telepon }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium 
                                {{ $struk->kategori_barang === 'hp' ? 'bg-indigo-50 text-indigo-700' : ($struk->kategori_barang === 'laptop' ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ strtoupper($struk->kategori_barang) }}
                            </span>
                            <div class="font-medium text-gray-800 mt-0.5">{{ $struk->merek_tipe }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold
                                {{ $struk->jenis_service === 'ringan' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }}">
                                {{ ucfirst($struk->jenis_service) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="text-sm text-gray-800">{{ $struk->teknisi->nama_pengguna }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                    @if(in_array($struk->tahapan, ['selesai'])) bg-emerald-100 text-emerald-800
                                    @elseif(in_array($struk->tahapan, ['dibatalkan', 'tidak_dapat_diperbaiki'])) bg-red-100 text-red-800
                                    @elseif($struk->tahapan === 'menunggu_persetujuan') bg-amber-100 text-amber-800
                                    @else bg-blue-100 text-blue-800 @endif">
                                    {{ ucfirst(str_replace('_', ' ', $struk->tahapan)) }}
                                </span>
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                Status: <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $struk->status_pengerjaan)) }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right font-medium text-gray-900">
                            Rp{{ number_format($struk->perkiraan_biaya, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center space-x-1">
                            <a href="{{ route('struk.show', $struk) }}" class="inline-block p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded" title="Lihat Detail">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </a>
                            <a href="{{ route('struk.cetak', $struk) }}" target="_blank" class="inline-block p-1.5 text-emerald-600 hover:text-emerald-800 hover:bg-emerald-50 rounded" title="Cetak Struk">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                            </a>

                            @if(auth()->user()->isAdmin() && $struk->tahapan === 'penerimaan')
                            <a href="{{ route('struk.show', $struk) }}" class="inline-block p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded" title="Hapus Struk (Tahap Penerimaan)">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                            Belum ada struk service yang sesuai dengan filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($struks->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $struks->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
