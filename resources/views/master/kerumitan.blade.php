@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @include('master._nav')

    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">Master Tingkat Kerumitan</h1>
        <p class="text-sm text-gray-500">Atur tarif dasar (minimum charge) dan persentase jasa perbaikan untuk tiap tingkat kerumitan.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($kerumitans as $k)
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-lg font-bold text-gray-900">{{ $k->nama }}</span>
                    <span class="text-xs bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-semibold">Tingkat {{ $k->id }}</span>
                </div>

                <form method="POST" action="{{ route('master.kerumitan.update', $k) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Tarif Minimum Charge (Rp)</label>
                        <input type="number" name="tarif" value="{{ old('tarif', $k->tarif) }}" min="0" required
                            class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Persentase Jasa (%)</label>
                        <input type="number" name="persentase_jasa" value="{{ old('persentase_jasa', $k->persentase_jasa) }}" min="0" max="100" required
                            class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono">
                    </div>

                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-sm font-medium transition shadow-sm">
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-400">
                Rumus jasa: ((total_sparepart + tarif) x persentase) + tarif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
