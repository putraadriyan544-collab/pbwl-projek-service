@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <div class="mb-6 pb-4 border-b border-gray-200">
        <h1 class="text-xl font-bold text-gray-900">Edit Sparepart</h1>
        <p class="text-sm text-gray-500">Ubah informasi sparepart {{ $sparepart->nama_sparepart }}.</p>
    </div>

    <!-- Modul 3: Blade Form @csrf, @method('PUT'), old() -->
    <!-- Form edit tidak bisa mengubah stok langsung (Bagian 13B) -->
    <form method="POST" action="{{ route('sparepart.update', $sparepart) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="nama_sparepart" class="block text-sm font-medium text-gray-700 mb-1">Nama Sparepart</label>
            <input type="text" id="nama_sparepart" name="nama_sparepart" value="{{ old('nama_sparepart', $sparepart->nama_sparepart) }}" required
                class="w-full px-3 py-2 border rounded-md shadow-sm text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
            @error('nama_sparepart')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="harga_beli" class="block text-sm font-medium text-gray-700 mb-1">Harga Beli (Modal Toko)</label>
                <div class="relative rounded-md shadow-sm">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-sm">Rp</span>
                    <input type="number" id="harga_beli" name="harga_beli" value="{{ old('harga_beli', $sparepart->harga_beli) }}" min="0" required
                        class="w-full pl-10 pr-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                @error('harga_beli')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="harga_jual" class="block text-sm font-medium text-gray-700 mb-1">Harga Jual (Ditagihkan)</label>
                <div class="relative rounded-md shadow-sm">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-sm">Rp</span>
                    <input type="number" id="harga_jual" name="harga_jual" value="{{ old('harga_jual', $sparepart->harga_jual) }}" min="0" required
                        class="w-full pl-10 pr-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                @error('harga_jual')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="p-3 bg-amber-50 rounded border border-amber-200 text-xs text-amber-800">
            <strong>Catatan:</strong> Stok saat ini adalah <strong>{{ $sparepart->stok }} unit</strong>. Sesuai aturan sistem, perubahan stok tidak dapat dilakukan dari form edit ini, melainkan harus melalui menu <a href="{{ route('sparepart.show', $sparepart) }}" class="underline font-bold">Penyesuaian Stok</a> dengan pencatatan mutasi resmi.
        </div>

        <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-200">
            <a href="{{ route('sparepart.show', $sparepart) }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm text-gray-700 hover:bg-gray-50">Batal</a>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                Perbarui Sparepart
            </button>
        </div>
    </form>
</div>
@endsection
