@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Form Diagnosa Primer</h1>
            <p class="text-sm text-gray-500">Pemeriksaan dan estimasi teknisi untuk unit {{ $struk->kode_service }}</p>
        </div>
        <a href="{{ route('struk.show', $struk) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <!-- Ringkasan Unit -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
        <div>
            <span class="text-gray-400 block uppercase">Barang / Tipe:</span>
            <span class="font-bold text-gray-900 text-sm">{{ strtoupper($struk->kategori_barang) }} - {{ $struk->merek_tipe }}</span>
        </div>
        <div>
            <span class="text-gray-400 block uppercase">Pelanggan:</span>
            <span class="font-medium text-gray-800 text-sm">{{ $struk->pelanggan->nama_pengguna }}</span>
        </div>
        <div>
            <span class="text-gray-400 block uppercase">Jenis Service:</span>
            <span class="font-bold text-sm uppercase {{ $struk->jenis_service === 'ringan' ? 'text-emerald-700' : 'text-purple-700' }}">
                {{ $struk->jenis_service }}
            </span>
        </div>
        <div>
            <span class="text-gray-400 block uppercase">Keluhan Awal:</span>
            <span class="text-gray-700">{{ $struk->keluhan }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('diagnosa.store', $struk) }}" class="space-y-6">
        @csrf

        <!-- 1. Temuan Diagnosa Primer -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 border-b border-gray-100 pb-2">
                1. Hasil Pemeriksaan &amp; Diagnosa
            </h2>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Hasil Diagnosa Kerusakan <span class="text-red-500">*</span></label>
                <textarea name="hasil_diagnosa" rows="3" required placeholder="Jelaskan komponen atau jalur yang rusak setelah unit dibongkar dan diuji..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">{{ old('hasil_diagnosa', $struk->diagnosa->hasil_diagnosa ?? '') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan Kondisi Khusus Unit</label>
                <textarea name="catatan_kondisi" rows="2" placeholder="Catatan fisik internal (misal: korosi bekas air, jalur terangkat, dsb.)..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan_kondisi', $struk->diagnosa->catatan_kondisi ?? '') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Usulan Tingkat Kerumitan</label>
                <select name="id_kerumitan_usulan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Pilih Usulan Kerumitan --</option>
                    @foreach($kerumitans as $k)
                        <option value="{{ $k->id }}" {{ old('id_kerumitan_usulan', $struk->id_kerumitan_usulan ?? ($struk->jenis_service === 'ringan' ? 1 : 2)) == $k->id ? 'selected' : '' }}>
                            {{ $k->nama }} - Tarif Jasa Rp{{ number_format($k->tarif, 0, ',', '.') }} (Bagi hasil jasa teknisi {{ $k->persentase_jasa }}%)
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-400 mt-1">Teknisi mengusulkan kerumitan; admin menetapkan kerumitan definitif.</p>
            </div>
        </div>

        <!-- 2. Kebutuhan Sparepart Reguler -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <h2 class="text-lg font-semibold text-gray-900">
                    2. Estimasi Penggantian Sparepart
                </h2>
                <button type="button" onclick="tambahBarisSparepart()" class="text-xs font-semibold px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg transition">
                    + Tambah Sparepart
                </button>
            </div>

            <div id="container-spareparts" class="space-y-3">
                <div class="grid grid-cols-12 gap-2 text-xs font-semibold text-gray-500 px-1">
                    <div class="col-span-8">Nama Sparepart</div>
                    <div class="col-span-3">Jumlah</div>
                    <div class="col-span-1 text-center">Aksi</div>
                </div>
                <!-- Baris Template Awal -->
                <div class="grid grid-cols-12 gap-2 items-center baris-sparepart">
                    <div class="col-span-8">
                        <select name="spareparts[0][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">-- Pilih Sparepart (Opsional) --</option>
                            @foreach($spareparts as $sp)
                                <option value="{{ $sp->id }}">
                                    {{ $sp->nama_sparepart }} (Stok: {{ $sp->stok }}) - Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-3">
                        <input type="number" name="spareparts[0][jumlah]" value="1" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                    <div class="col-span-1 text-center">
                        <button type="button" onclick="hapusBaris(this)" class="text-red-500 hover:text-red-700 p-1">
                            &times;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Risiko Kondisi Unit (KU) -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">
                        3. Risiko Kondisi Unit (KU)
                    </h2>
                    <p class="text-xs text-gray-500">Bagian rentan/rapuh sejak awal yang berisiko rusak saat dibongkar/diperbaiki</p>
                </div>
                <button type="button" onclick="tambahBarisKu()" class="text-xs font-semibold px-3 py-1.5 bg-amber-50 text-amber-700 hover:bg-amber-100 rounded-lg transition">
                    + Tambah Risiko KU
                </button>
            </div>

            <div id="container-ku" class="space-y-3">
                <p id="ku-empty-notice" class="text-xs text-gray-400 italic">Tidak ada risiko kondisi unit yang dilaporkan.</p>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('struk.show', $struk) }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan &amp; Ajukan Persetujuan
            </button>
        </div>
    </form>
</div>

<script>
let sparepartCount = 1;
let kuCount = 0;

function tambahBarisSparepart() {
    const container = document.getElementById('container-spareparts');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center baris-sparepart';
    div.innerHTML = `
        <div class="col-span-8">
            <select name="spareparts[${sparepartCount}][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <option value="">-- Pilih Sparepart --</option>
                @foreach($spareparts as $sp)
                    <option value="{{ $sp->id }}">
                        {{ $sp->nama_sparepart }} (Stok: {{ $sp->stok }}) - Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-span-3">
            <input type="number" name="spareparts[${sparepartCount}][jumlah]" value="1" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="col-span-1 text-center">
            <button type="button" onclick="hapusBaris(this)" class="text-red-500 hover:text-red-700 p-1">&times;</button>
        </div>
    `;
    container.appendChild(div);
    sparepartCount++;
}

function tambahBarisKu() {
    const notice = document.getElementById('ku-empty-notice');
    if (notice) notice.classList.add('hidden');

    const container = document.getElementById('container-ku');
    const div = document.createElement('div');
    div.className = 'p-3 bg-amber-50 border border-amber-200 rounded-lg space-y-2 baris-ku';
    div.innerHTML = `
        <div class="flex justify-between items-center">
            <span class="text-xs font-bold text-amber-800">Risiko KU #${kuCount + 1}</span>
            <button type="button" onclick="hapusBarisKu(this)" class="text-red-500 hover:text-red-700 text-xs font-bold">&times; Hapus</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div>
                <input type="text" name="risiko_unit[${kuCount}][bagian]" required placeholder="Bagian yang berisiko (misal: Fleksibel LCD rapuh)" class="w-full px-3 py-1.5 border border-gray-300 rounded text-xs">
            </div>
            <div>
                <select name="risiko_unit[${kuCount}][id_sparepart]" required class="w-full px-3 py-1.5 border border-gray-300 rounded text-xs">
                    <option value="">-- Sparepart Pengganti Bila Rusak --</option>
                    @foreach($spareparts as $sp)
                        <option value="{{ $sp->id }}">{{ $sp->nama_sparepart }} - Rp{{ number_format($sp->harga_jual, 0, ',', '.') }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <textarea name="risiko_unit[${kuCount}][keterangan_risiko]" rows="1" placeholder="Keterangan risiko KU untuk pelanggan..." class="w-full px-3 py-1.5 border border-gray-300 rounded text-xs"></textarea>
    `;
    container.appendChild(div);
    kuCount++;
}

function hapusBaris(btn) {
    const baris = btn.closest('.baris-sparepart');
    if (baris) baris.remove();
}

function hapusBarisKu(btn) {
    const baris = btn.closest('.baris-ku');
    if (baris) baris.remove();
}
</script>
@endsection
