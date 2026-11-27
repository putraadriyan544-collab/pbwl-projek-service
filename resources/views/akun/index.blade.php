@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola Akun Pengguna</h1>
            <p class="text-sm text-gray-500">Manajemen akun Admin, Teknisi, dan Pelanggan.</p>
        </div>
        <a href="{{ route('akun.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
            Tambah Akun Baru
        </a>
    </div>

    <!-- Filter & Pencarian (Modul 3) -->
    <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200">
        <form method="GET" action="{{ route('akun.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, atau no HP..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 text-sm">
            </div>
            <div>
                <select name="role" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 text-sm">
                    <option value="">Semua Peran (Role)</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin (Owner)</option>
                    <option value="teknisi" {{ request('role') === 'teknisi' ? 'selected' : '' }}>Teknisi</option>
                    <option value="pelanggan" {{ request('role') === 'pelanggan' ? 'selected' : '' }}>Pelanggan</option>
                </select>
            </div>
            <div class="flex space-x-2">
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 text-sm">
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

    <!-- Tabel Daftar Akun -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Nama Pengguna</th>
                        <th class="px-4 py-3 font-semibold">Username / Kontak</th>
                        <th class="px-4 py-3 font-semibold">Role & Jabatan</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($akuns as $akun)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            {{ $akun->nama_pengguna }}
                            @if($akun->id === auth()->id())
                                <span class="ml-1 text-xs text-emerald-600 font-semibold">(Anda)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-medium text-gray-800">{{ $akun->username }}</div>
                            <div class="text-gray-500">{{ $akun->nomor_telepon }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium 
                                {{ $akun->role === 'admin' ? 'bg-purple-100 text-purple-800' : ($akun->role === 'teknisi' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ ucfirst($akun->role) }}
                            </span>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $akun->jabatan->nama_jabatan ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            @if($akun->aktif)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Aktif</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('akun.edit', $akun) }}" class="text-indigo-600 hover:text-indigo-900 font-medium text-xs">Edit</a>

                            @if(auth()->id() !== $akun->id)
                            <form method="POST" action="{{ route('akun.destroy', $akun) }}" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan/menghapus akun ini? Akun dengan riwayat akan dinonaktifkan.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-900 font-medium text-xs">
                                    {{ $akun->aktif ? 'Hapus/Nonaktifkan' : 'Hapus' }}
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            Tidak ada data akun yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($akuns->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $akuns->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
