@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('struk.show', $struk) }}" class="text-slate-400 hover:text-slate-600 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m7 7H3"></path></svg>
                </a>
                <h1 class="text-2xl font-bold text-slate-800">Formulir Penutupan Manual</h1>
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700 uppercase tracking-wider">
                    {{ $struk->kode_service }}
                </span>
            </div>
            <p class="text-slate-500 text-sm mt-1">Gunakan untuk kasus service batal setelah perbaikan dimulai, batal sebelum perbaikan yang tidak bisa dihapus, atau unit tidak dapat diperbaiki.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl">
            <p class="text-sm font-bold mb-1">Terjadi kesalahan validasi:</p>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('struk.tutup_manual.post', $struk) }}" method="POST" class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 space-y-6">
        @csrf

        <!-- Jenis Penutupan & Alasan -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Pilih Status Penutupan Akhir</label>
                <select name="target_tahapan" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="dibatalkan">Dibatalkan</option>
                    <option value="tidak_dapat_diperbaiki">Tidak Dapat Diperbaiki</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Total DP yang Pernah Dibayar</label>
                <input type="text" disabled value="Rp{{ number_format($dpDibayar, 0, ',', '.') }}" class="w-full text-sm rounded-xl bg-slate-100 border-slate-300 text-slate-700 font-bold">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penutupan (Wajib Diisi)</label>
            <textarea name="alasan" rows="2" required placeholder="Jelaskan alasan pembatalan atau ketidakmampuan perbaikan..." class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
        </div>

        <!-- Nominal Ditagihkan & Pembagian Jatah -->
        <div class="border-t border-slate-200 pt-4 space-y-4">
            <h3 class="text-base font-bold text-slate-800">Nominal Tagihan & Pembagian</h3>
            <p class="text-xs text-slate-500">Jumlah Bagian Teknisi + Bagian Toko harus sama persis dengan Nominal yang Ditagihkan.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Ditagihkan (Rp)</label>
                    <input type="number" name="nominal" id="input_nominal" value="0" min="0" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-bold text-slate-800">
                    <span class="text-xs text-slate-400">Boleh Rp0</span>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bagian Teknisi (Rp)</label>
                    <input type="number" name="bagian_teknisi" id="input_teknisi" value="0" min="0" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bagian Toko (Rp)</label>
                    <input type="number" name="bagian_toko" id="input_toko" value="0" min="0" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-semibold text-slate-800">
                </div>
            </div>
        </div>

        <!-- Nasib Sparepart yang Telah Dikeluarkan -->
        @if($struk->sparepartDiagnosa->isNotEmpty() || $struk->kerusakanDiluarDiagnosa->isNotEmpty())
            <div class="border-t border-slate-200 pt-4 space-y-4">
                <h3 class="text-base font-bold text-slate-800">Nasib Sparepart yang Sudah Dikeluarkan</h3>
                <p class="text-xs text-slate-500">Pilih apakah sparepart kembali ke stok toko atau tidak kembali (rusak/terpasang). Modal sparepart yang tidak kembali akan dihitung sebagai modal hilang toko.</p>

                <!-- Sparepart Diagnosa -->
                @if($struk->sparepartDiagnosa->isNotEmpty())
                    <div class="space-y-2">
                        <span class="text-xs font-bold text-slate-700 block">Sparepart Diagnosa:</span>
                        @foreach($struk->sparepartDiagnosa as $sp)
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl text-xs">
                                <div>
                                    <span class="font-semibold text-slate-800">{{ $sp->sparepart?->nama_sparepart }}</span>
                                    <span class="text-slate-500 block">Jumlah: {{ $sp->jumlah }} | Harga Beli: Rp{{ number_format($sp->harga_beli, 0, ',', '.') }}</span>
                                </div>
                                <select name="sparepart_diagnosa[{{ $sp->id }}]" class="text-xs rounded-lg border-slate-300">
                                    <option value="kembali">Kembali ke Stok (Retur)</option>
                                    <option value="tidak_kembali">Tidak Kembali (Modal Hilang)</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Sparepart Laporan Kerusakan -->
                @foreach($struk->kerusakanDiluarDiagnosa as $lap)
                    @if($lap->penggunaanSparepart->isNotEmpty())
                        <div class="space-y-2 pt-2">
                            <span class="text-xs font-bold text-slate-700 block">Sparepart Laporan (Golongan {{ $lap->kategoriKerusakan?->kode ?? '-' }}):</span>
                            @foreach($lap->penggunaanSparepart as $sp)
                                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl text-xs">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ $sp->sparepart?->nama_sparepart }}</span>
                                        <span class="text-slate-500 block">Jumlah: {{ $sp->jumlah }} | Harga Beli: Rp{{ number_format($sp->harga_beli, 0, ',', '.') }}</span>
                                    </div>
                                    <select name="sparepart_kerusakan[{{ $sp->id }}]" class="text-xs rounded-lg border-slate-300">
                                        <option value="kembali">Kembali ke Stok (Retur)</option>
                                        <option value="tidak_kembali">Tidak Kembali</option>
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="border-t border-slate-200 pt-4 flex justify-end gap-3">
            <a href="{{ route('struk.show', $struk) }}" class="px-5 py-2.5 border border-slate-300 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold shadow-sm transition">
                Konfirmasi Penutupan Manual
            </button>
        </div>
    </form>
</div>
@endsection
