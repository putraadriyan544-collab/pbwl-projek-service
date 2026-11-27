@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Riwayat Struk Terhapus (Audit Log)</h1>
            <p class="text-sm text-gray-500">Daftar struk service salah input yang dihapus oleh admin (Bagian 10)</p>
        </div>
        <a href="{{ route('struk.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali ke Struk Aktif
        </a>
    </div>

    <!-- Alert Edukasi -->
    <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r shadow-sm text-xs text-amber-900">
        <span class="font-bold block mb-1">Ketentuan Penghapusan Struk (Bagian 10):</span>
        Struk hanya boleh dihapus jika terjadi kesalahan input pada tahap penerimaan yang belum memiliki aktivitas lanjutan (tanpa diagnosa, persetujuan non-otomatis, pembayaran/DP, sparepart keluar, atau laporan kerusakan). Struk yang dihapus tidak akan tampil pada pelanggan maupun teknisi dan tercatat permanen dalam audit log ini.
    </div>

    <!-- Tabel Struk Terhapus -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Kode Service</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Unit / Barang</th>
                        <th class="px-4 py-3">Waktu Hapus</th>
                        <th class="px-4 py-3">Admin Penghapus</th>
                        <th class="px-4 py-3">Alasan Penghapusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($struks as $struk)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3 whitespace-nowrap font-mono font-bold text-red-600">
                            {{ $struk->kode_service }}
                            <div class="text-[11px] font-sans text-gray-400 font-normal">Masuk: {{ $struk->tanggal_masuk?->format('d/m/Y') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $struk->pelanggan->nama_pengguna ?? '-' }}</div>
                            <div class="text-xs text-gray-500">{{ $struk->pelanggan->nomor_telepon ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs uppercase font-semibold text-gray-500">{{ $struk->kategori_barang }}</span>
                            <div class="font-medium text-gray-800">{{ $struk->merek_tipe }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-600">
                            {{ $struk->deleted_at?->format('d/m/Y H:i') }} WIB
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">
                            {{ $struk->adminPenghapus->nama_pengguna ?? 'Admin' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700 max-w-xs break-words">
                            {{ $struk->alasan_hapus }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            Belum ada struk yang dihapus.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($struks->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $struks->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
