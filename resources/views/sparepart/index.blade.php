@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Katalog Sparepart & Stok</h1>
            <p class="text-sm text-gray-500">Daftar komponen perbaikan HP, Laptop, dan Printer.</p>
        </div>
        @if(auth()->user()->isAdmin())
        <a href="{{ route('sparepart.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Tambah Sparepart Baru
        </a>
        @endif
    </div>

    <!-- Filter & Pencarian (Modul 3) -->
    <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200">
        <form method="GET" action="{{ route('sparepart.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama komponen sparepart..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <select name="stok_filter" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Semua Kondisi Stok</option>
                    <option value="tersedia" {{ request('stok_filter') === 'tersedia' ? 'selected' : '' }}>Stok Tersedia (> 2)</option>
                    <option value="kritis" {{ request('stok_filter') === 'kritis' ? 'selected' : '' }}>Stok Kritis (1 - 2)</option>
                    <option value="habis" {{ request('stok_filter') === 'habis' ? 'selected' : '' }}>Stok Habis (0)</option>
                </select>
            </div>
            <div class="flex space-x-2">
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md text-sm font-medium transition">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Sparepart (Modul 3) -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Nama Sparepart</th>
                        @if(auth()->user()->isAdmin())
                        <th class="px-4 py-3 font-semibold">Harga Beli (Modal)</th>
                        @endif
                        <th class="px-4 py-3 font-semibold">Harga Jual (Ditagihkan)</th>
                        <th class="px-4 py-3 font-semibold">Stok Saat Ini</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($spareparts as $sp)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            <a href="{{ route('sparepart.show', $sp) }}" class="text-emerald-700 hover:underline">
                                {{ $sp->nama_sparepart }}
                            </a>
                        </td>
                        @if(auth()->user()->isAdmin())
                        <!-- Teknisi TIDAK melihat harga beli (Bagian 2 & 13C) -->
                        <td class="px-4 py-3 text-gray-500 font-mono text-xs">
                            Rp{{ number_format($sp->harga_beli, 0, ',', '.') }}
                        </td>
                        @endif
                        <td class="px-4 py-3 font-semibold font-mono text-gray-900">
                            Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            @if($sp->stok <= 0)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800">Habis (0)</span>
                            @elseif($sp->stok <= 2)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Kritis ({{ $sp->stok }})</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">{{ $sp->stok }} unit</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($sp->aktif)
                                <span class="text-xs text-green-700 bg-green-50 px-2 py-0.5 rounded font-medium">Aktif</span>
                            @else
                                <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded font-medium">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('sparepart.show', $sp) }}" class="text-gray-600 hover:text-gray-900 text-xs font-medium">Detail</a>
                            @if(auth()->user()->isAdmin())
                            <a href="{{ route('sparepart.edit', $sp) }}" class="text-indigo-600 hover:text-indigo-900 text-xs font-medium">Edit</a>
                            <form method="POST" action="{{ route('sparepart.destroy', $sp) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan sparepart ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900 text-xs font-medium">
                                    {{ $sp->aktif ? 'Hapus/Nonaktifkan' : 'Hapus' }}
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isAdmin() ? 6 : 5 }}" class="px-4 py-8 text-center text-gray-500">
                            Tidak ada data sparepart yang sesuai.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($spareparts->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $spareparts->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
