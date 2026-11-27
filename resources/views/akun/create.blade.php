@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <div class="mb-6 pb-4 border-b border-gray-200">
        <h1 class="text-xl font-bold text-gray-900">Tambah Akun Pengguna Baru</h1>
        <p class="text-sm text-gray-500">Tambahkan akun untuk Admin, Teknisi, atau Pelanggan.</p>
    </div>

    <!-- Modul 3: Blade Form FormRequest, old(), error directives -->
    <form method="POST" action="{{ route('akun.store') }}" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="nama_pengguna" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" id="nama_pengguna" name="nama_pengguna" value="{{ old('nama_pengguna') }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="Contoh: Budi Santoso">
                @error('nama_pengguna')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nomor_telepon" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon (WhatsApp)</label>
                <input type="text" id="nomor_telepon" name="nomor_telepon" value="{{ old('nomor_telepon') }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="Contoh: 081234567890">
                @error('nomor_telepon')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username / Email (Login)</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="budi@service.test atau 081234567890">
                @error('username')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password Sementara</label>
                <input type="password" id="password" name="password" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="Min. 6 karakter">
                <span class="text-xs text-gray-500">Akun baru otomatis wajib mengganti password saat login pertama.</span>
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div>
                <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Peran (Role)</label>
                <select id="role" name="role" required onchange="handleRoleChange(this.value)"
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Pilih Peran</option>
                    <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Owner)</option>
                    <option value="teknisi" {{ old('role') === 'teknisi' ? 'selected' : '' }}>Teknisi</option>
                    <option value="pelanggan" {{ old('role') === 'pelanggan' ? 'selected' : '' }}>Pelanggan Biasa</option>
                </select>
                @error('role')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div id="div-jabatan" class="{{ old('role') === 'teknisi' ? '' : 'hidden' }}">
                <label for="id_jabatan" class="block text-sm font-medium text-gray-700 mb-1">Tingkat Jabatan Teknisi</label>
                <select id="id_jabatan" name="id_jabatan"
                    class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                    @foreach($jabatans->whereIn('id', [1, 2, 3]) as $jab)
                    <option value="{{ $jab->id }}" {{ old('id_jabatan') == $jab->id ? 'selected' : '' }}>
                        {{ $jab->nama_jabatan }} - {{ Str::limit($jab->deskripsi, 45) }}
                    </option>
                    @endforeach
                </select>
                <span class="text-xs text-gray-500">Junior (ringan/software), Senior (hardware), Master (mesin/board).</span>
                @error('id_jabatan')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
            <a href="{{ route('akun.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                Simpan Akun
            </button>
        </div>
    </form>
</div>

<script>
    function handleRoleChange(role) {
        const divJab = document.getElementById('div-jabatan');
        if (role === 'teknisi') {
            divJab.classList.remove('hidden');
        } else {
            divJab.classList.add('hidden');
        }
    }
</script>
@endsection
