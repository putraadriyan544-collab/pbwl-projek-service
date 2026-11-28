@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @include('master._nav')

    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">Pengaturan Toko & Bagi Hasil</h1>
        <p class="text-sm text-gray-500">Konfigurasi persentase pembagian hasil diagnosa, jasa perbaikan, dan ketentuan SOP.</p>
    </div>

    <!-- Modul 3: Blade Form @csrf, @method('PUT'), old() -->
    <form method="POST" action="{{ route('master.pengaturan.update') }}" class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 space-y-6">
        @csrf
        @method('PUT')

        <!-- Biaya Diagnosa (Service Berat Batal) -->
        <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 space-y-4">
            <h2 class="text-base font-bold text-gray-900">1. Ketentuan Biaya Diagnosa (Service Berat Batal)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Persentase dari DP Dibayar (%)</label>
                    <input type="number" name="persen_biaya_diagnosa" value="{{ old('persen_biaya_diagnosa', $pengaturan->persen_biaya_diagnosa) }}" min="0" max="100" required
                        class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    <span class="text-xs text-gray-500">Default: 3%</span>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Bagian Teknisi (%)</label>
                    <input type="number" name="diagnosa_bagian_teknisi" value="{{ old('diagnosa_bagian_teknisi', $pengaturan->diagnosa_bagian_teknisi) }}" min="0" max="100" required
                        class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    <span class="text-xs text-gray-500">Default: 70%</span>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Bagian Toko (%)</label>
                    <input type="number" name="diagnosa_bagian_toko" value="{{ old('diagnosa_bagian_toko', $pengaturan->diagnosa_bagian_toko) }}" min="0" max="100" required
                        class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    <span class="text-xs text-gray-500">Default: 30%</span>
                </div>
            </div>
            <div class="text-xs text-gray-500 italic">Total bagian teknisi + toko wajib 100%.</div>
        </div>

        <!-- Pembagian Jasa Service Normal -->
        <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 space-y-4">
            <h2 class="text-base font-bold text-gray-900">2. Pembagian Pendapatan Jasa Service Normal</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Bagian Teknisi (%)</label>
                    <input type="number" name="jasa_bagian_teknisi" value="{{ old('jasa_bagian_teknisi', $pengaturan->jasa_bagian_teknisi) }}" min="0" max="100" required
                        class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    <span class="text-xs text-gray-500">Default: 70%</span>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Bagian Toko (%)</label>
                    <input type="number" name="jasa_bagian_toko" value="{{ old('jasa_bagian_toko', $pengaturan->jasa_bagian_toko) }}" min="0" max="100" required
                        class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    <span class="text-xs text-gray-500">Default: 30%</span>
                </div>
            </div>
            <div class="text-xs text-gray-500 italic">Total bagian teknisi + toko wajib 100%.</div>
        </div>

        <!-- Ketentuan Pengambilan Unit (Bagian 10C) -->
        <div class="space-y-2">
            <label class="block text-sm font-medium text-gray-700">3. Ketentuan Pengambilan Unit Pelanggan</label>
            <textarea name="ketentuan_pengambilan" rows="3"
                class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500"
                placeholder="Teks ketentuan pengambilan unit disalin ke struk penerimaan...">{{ old('ketentuan_pengambilan', $pengaturan->ketentuan_pengambilan) }}</textarea>
            <span class="text-xs text-gray-500">Teks ini akan disalin ke setiap struk service baru dan ikut dicetak saat penerimaan unit.</span>
        </div>

        <div class="text-right pt-4 border-t border-gray-200">
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                Simpan Semua Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
