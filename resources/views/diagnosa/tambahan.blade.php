@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Input Diagnosa Tambahan</h1>
            <p class="text-sm text-gray-500">Temuan kerusakan baru saat tahap {{ ucfirst(str_replace('_', ' ', $struk->tahapan)) }} untuk {{ $struk->kode_service }}</p>
        </div>
        <a href="{{ route('struk.show', $struk) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <!-- Alert Edukasi -->
    <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r shadow-sm text-xs text-amber-900">
        <span class="font-bold block mb-1">Perhatian Alur Diagnosa Tambahan (Bagian 6 &amp; Test C):</span>
        Pengajuan diagnosa tambahan akan memundurkan tahapan pengerjaan kembali ke <strong>Menunggu Persetujuan</strong> dengan versi persetujuan baru. Perbaikan tidak boleh dilanjutkan sebelum pelanggan atau admin memberikan persetujuan revisi.
    </div>

    <form method="POST" action="{{ route('diagnosa.tambahan.store', $struk) }}" class="space-y-6">
        @csrf

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Temuan Kerusakan Tambahan <span class="text-red-500">*</span></label>
                <textarea name="temuan" rows="3" required placeholder="Jelaskan temuan kerusakan baru yang didapati saat proses perbaikan/QC..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Usulan Revisi Tingkat Kerumitan</label>
                <select name="id_kerumitan_usulan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Tetap Gunakan Kerumitan Saat Ini --</option>
                    @foreach($kerumitans as $k)
                        <option value="{{ $k->id }}">
                            {{ $k->nama }} - Rp{{ number_format($k->tarif, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Sparepart Tambahan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <h2 class="text-base font-semibold text-gray-900">
                    Kebutuhan Sparepart Tambahan
                </h2>
                <button type="button" onclick="tambahBaris()" class="text-xs font-semibold px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg transition">
                    + Tambah Sparepart
                </button>
            </div>

            <div id="container-sparepart-tambahan" class="space-y-3">
                <div class="grid grid-cols-12 gap-2 items-center baris-part">
                    <div class="col-span-8">
                        <select name="spareparts[0][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">-- Pilih Sparepart (Opsional) --</option>
                            @foreach($spareparts as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->nama_sparepart }} - Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-3">
                        <input type="number" name="spareparts[0][jumlah]" value="1" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div class="col-span-1 text-center">
                        <button type="button" onclick="hapusBaris(this)" class="text-red-500 hover:text-red-700 p-1">&times;</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('struk.show', $struk) }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Kirim Diagnosa Tambahan &amp; Minta Persetujuan
            </button>
        </div>
    </form>
</div>

<script>
let count = 1;
function tambahBaris() {
    const container = document.getElementById('container-sparepart-tambahan');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center baris-part';
    div.innerHTML = `
        <div class="col-span-8">
            <select name="spareparts[${count}][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <option value="">-- Pilih Sparepart --</option>
                @foreach($spareparts as $sp)
                    <option value="{{ $sp->id }}">{{ $sp->nama_sparepart }} - Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-3">
            <input type="number" name="spareparts[${count}][jumlah]" value="1" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="col-span-1 text-center">
            <button type="button" onclick="hapusBaris(this)" class="text-red-500 hover:text-red-700 p-1">&times;</button>
        </div>
    `;
    container.appendChild(div);
    count++;
}
function hapusBaris(btn) {
    const baris = btn.closest('.baris-part');
    if (baris) baris.remove();
}
</script>
@endsection
