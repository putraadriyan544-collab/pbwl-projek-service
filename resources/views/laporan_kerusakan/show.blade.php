@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('struk.show', $struk) }}" class="hover:underline">Struk {{ $struk->kode_service }}</a>
                <span>/</span>
                <span>Laporan Kerusakan</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <span>Laporan Kerusakan [{{ $laporan->kategoriKerusakan->kode }}]</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold
                    {{ in_array($laporan->kategoriKerusakan->kode, ['CD', 'KK']) ? 'bg-blue-100 text-blue-800' : ($laporan->kategoriKerusakan->kode === 'KU' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                    {{ $laporan->kategoriKerusakan->label }}
                </span>
            </h1>
        </div>
        <a href="{{ route('struk.show', $struk) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <!-- Ringkasan Laporan -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Detail Kejadian Kerusakan</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <dt class="text-gray-500">Golongan Kerusakan</dt>
            <dd class="sm:col-span-2 font-bold text-gray-900">
                [{{ $laporan->kategoriKerusakan->kode }}] {{ $laporan->kategoriKerusakan->label }}
                <span class="text-xs font-normal text-gray-500 ml-1">({{ $laporan->kategoriKerusakan->deskripsi }})</span>
            </dd>

            <dt class="text-gray-500">Pihak Penanggung</dt>
            <dd class="sm:col-span-2 font-semibold text-gray-800">{{ $laporan->kategoriKerusakan->penanggung }}</dd>

            <dt class="text-gray-500">Deskripsi Kejadian</dt>
            <dd class="sm:col-span-2 text-gray-800 bg-gray-50 p-3 rounded-lg">{{ $laporan->deskripsi }}</dd>

            <dt class="text-gray-500">Waktu Lapor</dt>
            <dd class="sm:col-span-2 text-gray-700">{{ $laporan->created_at?->format('d F Y H:i') }} WIB</dd>

            <!-- Data yang DILINDUNGI: Pelanggan TIDAK BISA melihat potongan jatah teknisi (Bagian 2 & Modul 6) -->
            @if(!auth()->user()->isPelanggan())
            <dt class="text-gray-500">Teknisi Pelapor</dt>
            <dd class="sm:col-span-2 text-gray-800">{{ $laporan->teknisi->nama_pengguna }}</dd>

            <dt class="text-gray-500">Teknisi Penanggung</dt>
            <dd class="sm:col-span-2 text-gray-800">{{ $laporan->teknisiPenanggung->nama_pengguna ?? '-' }}</dd>

            <dt class="text-gray-500">Potongan Jatah Teknisi</dt>
            <dd class="sm:col-span-2 font-bold text-red-600">{{ $laporan->persen_potongan }}%</dd>

            <dt class="text-gray-500">Admin Penetap</dt>
            <dd class="sm:col-span-2 text-gray-800">{{ $laporan->adminPenentu->nama_pengguna ?? 'Belum diverifikasi admin' }}</dd>
            @endif
        </dl>
    </div>

    <!-- Sparepart Penanganan Kerusakan -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Sparepart Pengganti untuk Kerusakan Ini</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama Sparepart</th>
                        <th class="px-3 py-2 text-center">Jumlah</th>
                        <th class="px-3 py-2 text-center">Status Stok</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($laporan->penggunaanSparepart as $psd)
                    <tr>
                        <td class="px-3 py-2 font-medium text-gray-900">{{ $psd->sparepart->nama_sparepart }}</td>
                        <td class="px-3 py-2 text-center">{{ $psd->jumlah }}</td>
                        <td class="px-3 py-2 text-center">
                            @if($psd->waktu_dikeluarkan)
                                <span class="px-2 py-0.5 rounded text-emerald-800 bg-emerald-100 font-bold">Dikeluarkan</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-amber-800 bg-amber-100 font-bold">Belum Dikeluarkan</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right space-x-1">
                            @if(!$psd->waktu_dikeluarkan && (auth()->user()->isTeknisi() || auth()->user()->isAdmin()))
                            <form method="POST" action="{{ route('stok.luar_diagnosa.keluarkan', [$struk, $psd]) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold">
                                    Keluarkan Stok
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-3 py-4 text-center text-gray-400">Tidak ada sparepart pengganti untuk laporan ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Panel Verifikasi Admin (Hanya Admin) -->
    @if(auth()->user()->isAdmin())
    <div class="bg-purple-50 border border-purple-200 p-6 rounded-xl space-y-4">
        <h3 class="text-sm font-bold text-purple-900">Verifikasi &amp; Penetapan Kategori Kerusakan oleh Admin</h3>
        <form method="POST" action="{{ route('laporan.update_kategori', [$struk, $laporan]) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Golongan Kategori</label>
                <select name="id_kategori_kerusakan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs">
                    @foreach($kategoris as $k)
                        <option value="{{ $k->id }}" {{ $laporan->id_kategori_kerusakan == $k->id ? 'selected' : '' }}>
                            [{{ $k->kode }}] {{ $k->label }} ({{ $k->penanggung }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Persen Potongan Jatah (%)</label>
                <input type="number" name="persen_potongan" value="{{ $laporan->persen_potongan }}" min="0" max="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-lg shadow-sm">
                    Simpan Verifikasi
                </button>
            </div>
        </form>
    </div>
    @endif
</div>
@endsection
