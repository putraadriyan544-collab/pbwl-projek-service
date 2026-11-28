@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Kerusakan di Luar Diagnosa</h1>
            <p class="text-sm text-gray-500">Pencatatan insiden atau temuan kerusakan tak terduga untuk unit {{ $struk->kode_service }}</p>
        </div>
        <a href="{{ route('struk.show', $struk) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <!-- Alert Edukasi 5 Kategori Kerusakan -->
    <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl text-xs space-y-1 text-gray-700">
        <span class="font-bold text-gray-900 block mb-1">Pedoman 5 Golongan Kerusakan (Bagian 8):</span>
        <ul class="list-disc list-inside space-y-0.5 text-gray-600">
            <li><strong>CD (Cacat Sparepart)</strong>: Cacat bawaan dari pabrik/distributor. Ditanggung Toko (0% potongan).</li>
            <li><strong>KK (Kecelakaan Kerja)</strong>: Kecelakaan kerja saat SOP sudah ditaati penuh. Ditanggung Toko (0% potongan).</li>
            <li><strong>KU (Kondisi Unit Berisiko)</strong>: Kondisi unit rapuh yang disetujui pelanggan. Ditanggung Pelanggan.</li>
            <li><strong>KR (Kelalaian Ringan)</strong>: Human error ringan teknisi. Ditanggung Teknisi (pemotongan jatah teknisi).</li>
            <li><strong>KB (Kelalaian Berat)</strong>: Human error fatal akibat pelanggaran SOP. Ditanggung Teknisi penuh (100% pemotongan).</li>
        </ul>
    </div>

    <form method="POST" action="{{ route('laporan.store', $struk) }}" class="space-y-6">
        @csrf

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Kerusakan <span class="text-red-500">*</span></label>
                <textarea name="deskripsi" rows="3" required placeholder="Jelaskan secara rinci kronologi dan komponen yang mengalami kerusakan..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Golongan Kategori Kerusakan <span class="text-red-500">*</span></label>
                <select name="id_kategori_kerusakan" required id="id_kategori_kerusakan" onchange="toggleRisikoKu(this)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Pilih Golongan Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" data-kode="{{ $kat->kode }}" {{ old('id_kategori_kerusakan') == $kat->id ? 'selected' : '' }}>
                            [{{ $kat->kode }}] {{ $kat->label }} (Penanggung: {{ $kat->penanggung }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tautan Risiko Unit jika Kategori KU -->
            <div id="section-risiko-ku" class="hidden p-3 bg-amber-50 border border-amber-200 rounded-lg">
                <label class="block text-xs font-bold text-amber-900 mb-1">Tautan Risiko Unit Awal (KU):</label>
                <select name="id_risiko" class="w-full px-3 py-1.5 border border-gray-300 rounded text-xs">
                    <option value="">-- Pilih Catatan Risiko KU yang Sesuai --</option>
                    @foreach($risikoUnits as $ru)
                        <option value="{{ $ru->id }}">
                            {{ $ru->bagian }} - {{ $ru->keterangan_risiko }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-amber-700 mt-1">Hanya risiko KU yang telah disetujui pelanggan yang dapat ditagihkan.</p>
            </div>

            @if(auth()->user()->isAdmin())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Persentase Potongan Teknisi (%)</label>
                    <input type="number" name="persen_potongan" min="0" max="100" placeholder="Kosongkan untuk default kategori"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Teknisi Penanggung</label>
                    <select name="id_teknisi_penanggung" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="{{ $struk->id_teknisi }}">Teknisi Penugasan ({{ $struk->teknisi->nama_pengguna }})</option>
                    </select>
                </div>
            </div>
            @endif
        </div>

        <!-- Sparepart Penanganan Kerusakan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                <h2 class="text-base font-semibold text-gray-900">
                    Sparepart Pengganti untuk Penanganan Kerusakan Ini
                </h2>
                <button type="button" onclick="tambahBarisSparepart()" class="text-xs font-semibold px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg transition">
                    + Tambah Sparepart
                </button>
            </div>

            <div id="container-spareparts" class="space-y-3">
                <div class="grid grid-cols-12 gap-2 items-center baris-part">
                    <div class="col-span-8">
                        <select name="spareparts[0][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">-- Pilih Sparepart (Opsional) --</option>
                            @foreach($spareparts as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->nama_sparepart }} (Stok: {{ $sp->stok }})</option>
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
            <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Laporan Kerusakan
            </button>
        </div>
    </form>
</div>

<script>
let partCount = 1;

function toggleRisikoKu(select) {
    const opt = select.options[select.selectedIndex];
    const kode = opt ? opt.getAttribute('data-kode') : '';
    const section = document.getElementById('section-risiko-ku');
    if (kode === 'KU') {
        section.classList.remove('hidden');
    } else {
        section.classList.add('hidden');
    }
}

function tambahBarisSparepart() {
    const container = document.getElementById('container-spareparts');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-2 items-center baris-part';
    div.innerHTML = `
        <div class="col-span-8">
            <select name="spareparts[${partCount}][id_sparepart]" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <option value="">-- Pilih Sparepart --</option>
                @foreach($spareparts as $sp)
                    <option value="{{ $sp->id }}">{{ $sp->nama_sparepart }} (Stok: {{ $sp->stok }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-3">
            <input type="number" name="spareparts[${partCount}][jumlah]" value="1" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div class="col-span-1 text-center">
            <button type="button" onclick="hapusBaris(this)" class="text-red-500 hover:text-red-700 p-1">&times;</button>
        </div>
    `;
    container.appendChild(div);
    partCount++;
}

function hapusBaris(btn) {
    const baris = btn.closest('.baris-part');
    if (baris) baris.remove();
}
</script>
@endsection
