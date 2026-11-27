@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">Master Kategori Kerusakan (Luar Diagnosa)</h1>
        <p class="text-sm text-gray-500">
            Sesuai aturan Bagian 10B, kode golongan dan aturan potongan dikunci oleh sistem, hanya label dan deskripsi yang dapat disesuaikan.
        </p>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kode</th>
                    <th class="px-4 py-3 font-semibold">Label & Deskripsi</th>
                    <th class="px-4 py-3 font-semibold">Dilihat Pelanggan</th>
                    <th class="px-4 py-3 font-semibold">Ditagihkan</th>
                    <th class="px-4 py-3 font-semibold">Potongan Teknisi</th>
                    <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-700 text-xs">
                @foreach($kategoris as $kat)
                <tr>
                    <td class="px-4 py-3 font-bold font-mono text-emerald-700">
                        {{ $kat->kode }}
                    </td>
                    <td class="px-4 py-3">
                        <form id="form-kat-{{ $kat->id }}" method="POST" action="{{ route('master.kategori.update', $kat) }}" class="space-y-1">
                            @csrf
                            @method('PUT')
                            <input type="text" name="label" value="{{ $kat->label }}" required
                                class="w-full px-2 py-1 border border-gray-300 rounded text-xs focus:ring-emerald-500 focus:border-emerald-500 font-semibold text-gray-900">
                            <input type="text" name="deskripsi" value="{{ $kat->deskripsi }}" required
                                class="w-full px-2 py-1 border border-gray-300 rounded text-xs focus:ring-emerald-500 focus:border-emerald-500 text-gray-600">
                        </form>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($kat->tampil_pelanggan)
                            <span class="text-green-700 bg-green-50 px-2 py-0.5 rounded font-semibold">Ya (KU)</span>
                        @else
                            <span class="text-gray-500 bg-gray-100 px-2 py-0.5 rounded">Tidak</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($kat->ditagihkan)
                            <span class="text-green-700 bg-green-50 px-2 py-0.5 rounded font-semibold">Ya</span>
                        @else
                            <span class="text-gray-500 bg-gray-100 px-2 py-0.5 rounded">Tidak</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-mono font-bold whitespace-nowrap">
                        {{ $kat->persen_potongan }}%
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <button type="submit" form="form-kat-{{ $kat->id }}" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-medium transition shadow-sm">
                            Simpan
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
