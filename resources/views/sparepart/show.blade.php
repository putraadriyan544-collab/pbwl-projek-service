@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header Detail -->
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-bold text-gray-900">{{ $sparepart->nama_sparepart }}</h1>
                @if($sparepart->aktif)
                    <span class="text-xs text-green-700 bg-green-50 px-2 py-0.5 rounded font-medium">Aktif</span>
                @else
                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded font-medium">Nonaktif</span>
                @endif
            </div>
            <p class="text-xs text-gray-500 mt-1">Dibuat pada {{ $sparepart->created_at->translatedFormat('d F Y H:i') }} WIB</p>
        </div>
        <div class="flex items-center space-x-2">
            @if(auth()->user()->isAdmin())
            <a href="{{ route('sparepart.edit', $sparepart) }}" class="px-3 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-md text-sm font-medium transition">
                Edit Data
            </a>
            @endif
            <a href="{{ route('sparepart.index') }}" class="px-3 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-md text-sm font-medium transition">
                Kembali ke Daftar
            </a>
        </div>
    </div>

    <!-- Ringkasan Info & Stok -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @if(auth()->user()->isAdmin())
        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Harga Beli (Modal Toko)</div>
            <div class="text-2xl font-extrabold text-gray-700 mt-2 font-mono">
                Rp{{ number_format($sparepart->harga_beli, 0, ',', '.') }}
            </div>
            <div class="text-xs text-gray-400 mt-1">Hanya terlihat oleh Admin</div>
        </div>
        @endif

        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Harga Jual (Ditagihkan)</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-2 font-mono">
                Rp{{ number_format($sparepart->harga_jual, 0, ',', '.') }}
            </div>
            @if(auth()->user()->isAdmin())
            <div class="text-xs text-emerald-700 mt-1">Margin: Rp{{ number_format($sparepart->harga_jual - $sparepart->harga_beli, 0, ',', '.') }}</div>
            @endif
        </div>

        <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-200">
            <div class="text-xs font-semibold uppercase text-gray-500">Stok Saat Ini</div>
            <div class="text-3xl font-extrabold mt-1 {{ $sparepart->stok <= 0 ? 'text-red-600' : ($sparepart->stok <= 2 ? 'text-amber-600' : 'text-gray-900') }}">
                {{ $sparepart->stok }} <span class="text-sm font-normal text-gray-500">unit</span>
            </div>
            <div class="text-xs text-gray-500 mt-1">Tidak boleh bernilai minus</div>
        </div>
    </div>

    <!-- Form Aksi Penyesuaian / Tambah Stok (Admin Only) -->
    @if(auth()->user()->isAdmin())
    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h2 class="text-lg font-bold text-gray-900 mb-2">Penyesuaian & Penambahan Stok</h2>
        <p class="text-xs text-gray-500 mb-4">Setiap perubahan stok akan dicatat dalam tabel mutasi stok resmi.</p>

        <form method="POST" action="{{ route('sparepart.stok', $sparepart) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Jenis Tindakan</label>
                    <select name="jenis_aksi" id="jenis_aksi" onchange="toggleAksi(this.value)" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="tambah">Tambah Stok (Barang Masuk)</option>
                        <option value="sesuaikan">Penyesuaian Manual (Koreksi Opname)</option>
                    </select>
                </div>

                <div id="div-jumlah">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Jumlah Unit Masuk (+)</label>
                    <input type="number" name="jumlah" min="1" value="1"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div id="div-stok-tujuan" class="hidden">
                    <label class="block text-xs font-medium text-gray-700 mb-1">Stok Baru yang Sebenarnya</label>
                    <input type="number" name="stok_tujuan" min="0" value="{{ $sparepart->stok }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Alasan Wajib</label>
                    <input type="text" name="alasan" required placeholder="Contoh: Pembelian supplier / Hasil opname fisik"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>

            <div class="text-right">
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium shadow-sm transition">
                    Eksekusi Mutasi Stok
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- Riwayat Mutasi Stok -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h2 class="text-base font-bold text-gray-900">Riwayat Mutasi Stok</h2>
            <p class="text-xs text-gray-500">Jejak audit seluruh perubahan stok masuk, keluar, dan penyesuaian.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider text-left">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Waktu</th>
                        <th class="px-4 py-3 font-semibold">Jenis Mutasi</th>
                        <th class="px-4 py-3 font-semibold text-center">Perubahan</th>
                        <th class="px-4 py-3 font-semibold">Alasan / Keterangan</th>
                        <th class="px-4 py-3 font-semibold">Oleh Akun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700 text-xs">
                    @forelse($mutasiStok as $m)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-gray-500 whitespace-nowrap">
                            {{ $m->created_at->translatedFormat('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                {{ $m->jenis === 'barang_masuk' ? 'bg-green-100 text-green-800' : ($m->jenis === 'pengembalian' ? 'bg-blue-100 text-blue-800' : ($m->jenis === 'penyesuaian' ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800')) }}">
                                {{ ucfirst(str_replace('_', ' ', $m->jenis)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-bold font-mono">
                            @if($m->jumlah > 0)
                                <span class="text-green-600">+{{ $m->jumlah }}</span>
                            @else
                                <span class="text-red-600">{{ $m->jumlah }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-800">
                            {{ $m->alasan }}
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            {{ $m->akun->nama_pengguna ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                            Belum ada riwayat mutasi stok untuk sparepart ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mutasiStok->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $mutasiStok->links() }}
        </div>
        @endif
    </div>
</div>

<script>
    function toggleAksi(val) {
        const divJml = document.getElementById('div-jumlah');
        const divTujuan = document.getElementById('div-stok-tujuan');
        if (val === 'tambah') {
            divJml.classList.remove('hidden');
            divTujuan.classList.add('hidden');
        } else {
            divJml.classList.add('hidden');
            divTujuan.classList.remove('hidden');
        }
    }
</script>
@endsection
