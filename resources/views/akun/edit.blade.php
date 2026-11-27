@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <div class="mb-6 pb-4 border-b border-gray-200">
        <h1 class="text-xl font-bold text-gray-900">Edit Akun Pengguna</h1>
        <p class="text-sm text-gray-500">Perbarui informasi akun {{ $akun->nama_pengguna }}.</p>
    </div>

    <!-- Modul 3: Blade Form dengan @csrf, @method('PUT'), old() -->
    <form method="POST" action="{{ route('akun.update', $akun) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="nama_pengguna" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" id="nama_pengguna" name="nama_pengguna" value="{{ old('nama_pengguna', $akun->nama_pengguna) }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                @error('nama_pengguna')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nomor_telepon" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                <input type="text" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon', $akun->nomor_telepon) }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                @error('nomor_telepon')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username / Email</label>
                <input type="text" id="username" name="username" value="{{ old('username', $akun->username) }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                @error('username')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Reset Password (Kosongkan bila tidak diubah)</label>
                <input type="password" id="password" name="password"
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="Minimal 6 karakter">
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        @if($akun->role === 'teknisi')
        <div class="pt-2">
            <label for="id_jabatan" class="block text-sm font-medium text-gray-700 mb-1">Tingkat Jabatan Teknisi</label>
            <select id="id_jabatan" name="id_jabatan"
                class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                @foreach($jabatans->whereIn('id', [1, 2, 3]) as $jab)
                <option value="{{ $jab->id }}" {{ old('id_jabatan', $akun->id_jabatan) == $jab->id ? 'selected' : '' }}>
                    {{ $jab->nama_jabatan }} - {{ $jab->deskripsi }}
                </option>
                @endforeach
            </select>
        </div>
        @else
        <div class="text-xs text-gray-500 pt-2">
            Peran: <span class="font-semibold text-gray-700">{{ ucfirst($akun->role) }}</span> (Jabatan: {{ $akun->jabatan->nama_jabatan ?? '-' }})
        </div>
        @endif

        <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
            <a href="{{ route('akun.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                Perbarui Akun
            </button>
        </div>
    </form>
</div>
@endsection
