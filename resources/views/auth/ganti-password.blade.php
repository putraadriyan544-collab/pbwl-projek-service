@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <div class="mb-4">
        <h2 class="text-xl font-bold text-gray-900">Ganti Password</h2>
        <p class="text-sm text-gray-500">Perbarui kata sandi Anda untuk mengamankan akun.</p>
    </div>

    <form method="POST" action="{{ route('password.ganti.update') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password_lama" class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini</label>
            <input type="password" id="password_lama" name="password_lama" required
                class="w-full px-3 py-2 border rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm border-gray-300">
            @error('password_lama')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_baru" class="block text-sm font-medium text-gray-700 mb-1">Password Baru (Min. 6 Karakter)</label>
            <input type="password" id="password_baru" name="password_baru" required
                class="w-full px-3 py-2 border rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm border-gray-300">
            @error('password_baru')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_baru_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Ulangi Password Baru</label>
            <input type="password" id="password_baru_confirmation" name="password_baru_confirmation" required
                class="w-full px-3 py-2 border rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm border-gray-300">
        </div>

        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('dashboard') }}" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</a>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                Simpan Password Baru
            </button>
        </div>
    </form>
</div>
@endsection
