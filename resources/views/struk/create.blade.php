@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Penerimaan Unit Baru</h1>
            <p class="text-sm text-gray-500">Penerimaan barang service HP, laptop, dan printer (Tahap Penerimaan)</p>
        </div>
        <a href="{{ route('struk.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <form method="POST" action="{{ route('struk.store') }}" class="space-y-6">
        @csrf

        <!-- 1. Data Pelanggan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 border-b border-gray-100 pb-2 flex items-center">
                <span class="w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center text-xs font-bold mr-2">1</span>
                Data Pelanggan
            </h2>

            <!-- Toggle Pelanggan Lama / Baru -->
            <div class="flex gap-4">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="radio" name="tipe_pelanggan" value="lama" {{ old('tipe_pelanggan', 'lama') === 'lama' ? 'checked' : '' }}
                        onchange="togglePelanggan(this.value)" class="text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-gray-700">Pelanggan Terdaftar</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="radio" name="tipe_pelanggan" value="baru" {{ old('tipe_pelanggan') === 'baru' ? 'checked' : '' }}
                        onchange="togglePelanggan(this.value)" class="text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-medium text-gray-700">Pelanggan Baru (Buat Akun On-The-Fly)</span>
                </label>
            </div>

            <!-- Bagian Pelanggan Terdaftar -->
            <div id="section-pelanggan-lama" class="{{ old('tipe_pelanggan', 'lama') === 'lama' ? '' : 'hidden' }}">
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Pelanggan <span class="text-red-500">*</span></label>
                <select name="id_pelanggan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Pilih Akun Pelanggan --</option>
                    @foreach($pelanggans as $p)
                        <option value="{{ $p->id }}" {{ old('id_pelanggan') == $p->id ? 'selected' : '' }}>
                            {{ $p->nama_pengguna }} ({{ $p->username }}) - {{ $p->nomor_telepon }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Bagian Pelanggan Baru -->
            <div id="section-pelanggan-baru" class="{{ old('tipe_pelanggan') === 'baru' ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="pelanggan_nama" value="{{ old('pelanggan_nama') }}" placeholder="Contoh: Budi Santoso"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                    <input type="text" name="pelanggan_username" value="{{ old('pelanggan_username') }}" placeholder="Contoh: budi_s"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor WhatsApp / Telepon <span class="text-red-500">*</span></label>
                    <input type="text" name="pelanggan_telepon" value="{{ old('pelanggan_telepon') }}" placeholder="Contoh: 081234567890"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password Sementara (Opsional)</label>
                    <input type="text" name="pelanggan_password" value="{{ old('pelanggan_password') }}" placeholder="Kosongkan untuk otomatis"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-xs text-gray-400 mt-1">Dicetak di struk &amp; wajib ganti password pada login pertama.</p>
                </div>
            </div>
        </div>

        <!-- 2. Data Unit & Kerusakan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 border-b border-gray-100 pb-2 flex items-center">
                <span class="w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center text-xs font-bold mr-2">2</span>
                Informasi Unit &amp; Keluhan
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori Barang <span class="text-red-500">*</span></label>
                    <select name="kategori_barang" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="hp" {{ old('kategori_barang') === 'hp' ? 'selected' : '' }}>HP / Smartphone</option>
                        <option value="laptop" {{ old('kategori_barang') === 'laptop' ? 'selected' : '' }}>Laptop / Notebook</option>
                        <option value="printer" {{ old('kategori_barang') === 'printer' ? 'selected' : '' }}>Printer</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Merek &amp; Tipe Unit <span class="text-red-500">*</span></label>
                    <input type="text" name="merek_tipe" value="{{ old('merek_tipe') }}" required placeholder="Contoh: Asus Vivobook 14 / Epson L3210"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Keluhan Pelanggan <span class="text-red-500">*</span></label>
                <textarea name="keluhan" rows="2" required placeholder="Keluhan kerusakan utama yang disampaikan pelanggan..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">{{ old('keluhan') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Kondisi Fisik &amp; Kelengkapan Unit <span class="text-red-500">*</span></label>
                <textarea name="kondisi_fisik" rows="2" required placeholder="Contoh: Lecet pemakaian pada casing belakang, unit batangan tanpa charger, baut utuh..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">{{ old('kondisi_fisik') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Service <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="border rounded-lg p-3 cursor-pointer hover:border-emerald-500 transition flex items-start space-x-3">
                        <input type="radio" name="jenis_service" value="ringan" {{ old('jenis_service', 'ringan') === 'ringan' ? 'checked' : '' }}
                            class="text-emerald-600 focus:ring-emerald-500 mt-1">
                        <div>
                            <span class="block text-sm font-bold text-gray-900">Service Ringan</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Masalah terlihat jelas sejak awal. Boleh ganti sparepart sederhana. Disetujui otomatis tanpa menunggu persetujuan lanjutan.</span>
                        </div>
                    </label>

                    <label class="border rounded-lg p-3 cursor-pointer hover:border-emerald-500 transition flex items-start space-x-3">
                        <input type="radio" name="jenis_service" value="berat" {{ old('jenis_service') === 'berat' ? 'checked' : '' }}
                            class="text-emerald-600 focus:ring-emerald-500 mt-1">
                        <div>
                            <span class="block text-sm font-bold text-gray-900">Service Berat</span>
                            <span class="block text-xs text-gray-500 mt-0.5">Banyak hal belum pasti (misal: mati total). Wajib diagnosa mendalam dan persetujuan pelanggan sebelum dikerjakan.</span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- 3. Penugasan Teknisi -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 border-b border-gray-100 pb-2 flex items-center">
                <span class="w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center text-xs font-bold mr-2">3</span>
                Penugasan Teknisi
            </h2>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Teknisi <span class="text-red-500">*</span></label>
                <select name="id_teknisi" required id="id_teknisi" onchange="updateInfoTeknisi()"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">-- Pilih Teknisi yang Bertugas --</option>
                    @foreach($teknisis as $tek)
                        @php
                            $kemampuan = match((int) $tek->id_jabatan) {
                                1 => 'Junior: Software & perawatan ringan (OS, flashing, reset, bersihkan debu). Belum boleh membongkar berisiko.',
                                2 => 'Senior: Tugas Junior + penggantian hardware (LCD HP, keyboard/baterai, mekanik printer).',
                                3 => 'Master: Semua tugas perbaikan termasuk tingkat board/mesin rumit.',
                                default => 'Teknisi'
                            };
                        @endphp
                        <option value="{{ $tek->id }}" data-jabatan="{{ $tek->jabatan->nama_jabatan ?? '' }}" data-kemampuan="{{ $kemampuan }}" {{ old('id_teknisi') == $tek->id ? 'selected' : '' }}>
                            {{ $tek->nama_pengguna }} ({{ $tek->jabatan->nama_jabatan ?? 'Teknisi' }})
                        </option>
                    @endforeach
                </select>
                <div id="info-kemampuan-teknisi" class="mt-2 p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-800 hidden">
                    <span class="font-bold block mb-0.5" id="label-jabatan-teknisi">Kemampuan Teknisi:</span>
                    <span id="text-kemampuan-teknisi"></span>
                </div>
            </div>
        </div>

        <!-- 4. Estimasi Biaya, DP, & Garansi -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-lg font-semibold text-gray-900 border-b border-gray-100 pb-2 flex items-center">
                <span class="w-6 h-6 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center text-xs font-bold mr-2">4</span>
                Estimasi, Kesepakatan DP &amp; Garansi
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estimasi Tanggal Diagnosa Selesai</label>
                    <input type="date" name="estimasi_tanggal_diagnosa" value="{{ old('estimasi_tanggal_diagnosa', date('Y-m-d', strtotime('+1 day'))) }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estimasi Waktu Perbaikan</label>
                    <input type="text" name="estimasi_waktu_perbaikan" value="{{ old('estimasi_waktu_perbaikan', '1-2 hari kerja') }}" placeholder="Contoh: 1-2 hari kerja"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Perkiraan Biaya (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="perkiraan_biaya" value="{{ old('perkiraan_biaya', 0) }}" min="0" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Persentase Biaya Diagnosa (%)</label>
                    <input type="number" name="persen_biaya_diagnosa" value="{{ old('persen_biaya_diagnosa', $pengaturan->persen_biaya_diagnosa ?? 3) }}" min="0" max="100"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-xs text-gray-400 mt-1">Dikenakan bila service berat dibatalkan setelah diagnosa disetujui.</p>
                </div>
            </div>

            <!-- Kesepakatan DP -->
            <div class="p-4 bg-gray-50 border border-gray-200 rounded-lg space-y-3">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="wajib_dp" value="1" id="wajib_dp" {{ old('wajib_dp') ? 'checked' : '' }}
                        onchange="toggleDp(this.checked)" class="rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="text-sm font-semibold text-gray-800">Wajib Uang Muka (DP) Sebelum Perbaikan</span>
                </label>

                <div id="section-nominal-dp" class="{{ old('wajib_dp') ? '' : 'hidden' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nominal DP yang Diminta (Rp) <span class="text-red-500">*</span></label>
                    <input type="number" name="nominal_dp_diminta" value="{{ old('nominal_dp_diminta', 0) }}" min="0"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-xs text-amber-600 mt-1">Pengerjaan tidak akan masuk tahap perbaikan sebelum DP dibayar lunas.</p>
                </div>
            </div>

            <!-- Garansi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Masa Garansi (Hari) <span class="text-red-500">*</span></label>
                    <input type="number" name="lama_garansi_hari" value="{{ old('lama_garansi_hari', 30) }}" min="0" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-xs text-gray-400 mt-1">0 = tanpa garansi</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan Garansi</label>
                    <input type="text" name="keterangan_garansi" value="{{ old('keterangan_garansi', 'Garansi berlaku untuk sparepart & kerusakan yang sama.') }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('struk.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Buat Struk &amp; Cetak
            </button>
        </div>
    </form>
</div>

<script>
function togglePelanggan(type) {
    const sectionLama = document.getElementById('section-pelanggan-lama');
    const sectionBaru = document.getElementById('section-pelanggan-baru');
    if (type === 'lama') {
        sectionLama.classList.remove('hidden');
        sectionBaru.classList.add('hidden');
    } else {
        sectionLama.classList.add('hidden');
        sectionBaru.classList.remove('hidden');
    }
}

function toggleDp(isChecked) {
    const sectionDp = document.getElementById('section-nominal-dp');
    if (isChecked) {
        sectionDp.classList.remove('hidden');
    } else {
        sectionDp.classList.add('hidden');
    }
}

function updateInfoTeknisi() {
    const select = document.getElementById('id_teknisi');
    const box = document.getElementById('info-kemampuan-teknisi');
    const label = document.getElementById('label-jabatan-teknisi');
    const text = document.getElementById('text-kemampuan-teknisi');
    
    const opt = select.options[select.selectedIndex];
    if (opt && opt.value) {
        label.textContent = 'Kemampuan ' + opt.getAttribute('data-jabatan') + ':';
        text.textContent = opt.getAttribute('data-kemampuan');
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
    }
}

// Inisialisasi saat load
document.addEventListener('DOMContentLoaded', () => {
    updateInfoTeknisi();
});
</script>
@endsection
