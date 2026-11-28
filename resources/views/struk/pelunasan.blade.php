@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('struk.show', $struk) }}" class="text-slate-400 hover:text-slate-600 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m7 7H3"></path></svg>
                </a>
                <h1 class="text-2xl font-bold text-slate-800">Pelunasan & Penyerahan Unit</h1>
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 uppercase tracking-wider">
                    {{ $struk->kode_service }}
                </span>
            </div>
            <p class="text-slate-500 text-sm mt-1">Periksa rincian tagihan, catat pelunasan atau pengembalian dana, dan selesaikan service unit.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('struk.show', $struk) }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-xl hover:bg-slate-50 text-sm font-semibold transition">
                Kembali ke Detail
            </a>
            <a href="{{ route('struk.tutup_manual', $struk) }}" class="px-4 py-2 border border-red-300 text-red-600 rounded-xl hover:bg-red-50 text-sm font-semibold transition">
                Penutupan Manual
            </a>
        </div>
    </div>

    <!-- Feedback Message -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <p class="text-sm font-medium">{{ session('success') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl">
            <p class="text-sm font-bold mb-1">Terjadi kesalahan:</p>
            <ul class="list-disc pl-5 text-sm space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Rincian Keuangan & Tagihan (2 Kolom) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Rincian Biaya -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Rincian Perhitungan Tagihan</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between items-center py-1">
                        <span class="text-slate-600">Total Sparepart Ditagihkan (Diagnosa Disetujui + KU)</span>
                        <span class="font-semibold text-slate-800">Rp{{ number_format($calc['total_sparepart'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center py-1">
                        <div>
                            <span class="text-slate-600">Pendapatan Jasa Service</span>
                            <span class="text-xs text-slate-400 block">Tarif: Rp{{ number_format($calc['tarif'], 0, ',', '.') }} + ({{ $calc['persentase_jasa'] }}%)</span>
                        </div>
                        <span class="font-semibold text-slate-800">Rp{{ number_format($calc['pendapatan_jasa'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-t border-slate-100 text-base font-bold">
                        <span class="text-slate-800">Total Tagihan Awal</span>
                        <span class="text-slate-900">Rp{{ number_format($calc['total_tagihan'], 0, ',', '.') }}</span>
                    </div>

                    @if($calc['potongan_tagihan'] > 0)
                        <div class="flex justify-between items-center py-1 text-emerald-600">
                            <span>Potongan Tagihan (Diskon Toko)</span>
                            <span class="font-semibold">- Rp{{ number_format($calc['potongan_tagihan'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-t border-slate-100 font-bold text-emerald-700">
                            <span>Tagihan Akhir Pelanggan</span>
                            <span>Rp{{ number_format($calc['tagihan_akhir'], 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <!-- Pembayaran & Sisa Bayar -->
                    <div class="bg-slate-50 p-4 rounded-xl space-y-2 mt-4">
                        <div class="flex justify-between text-xs text-slate-600">
                            <span>DP Dibayar:</span>
                            <span class="font-medium text-slate-800">Rp{{ number_format($calc['dp_dibayar'], 0, ',', '.') }}</span>
                        </div>
                        @if($calc['pelunasan_dibayar'] > 0)
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>Pelunasan Dibayar:</span>
                                <span class="font-medium text-slate-800">Rp{{ number_format($calc['pelunasan_dibayar'], 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($calc['pengembalian_dibayar'] > 0)
                            <div class="flex justify-between text-xs text-rose-600">
                                <span>Kelebihan Dikembalikan:</span>
                                <span class="font-medium">- Rp{{ number_format($calc['pengembalian_dibayar'], 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="border-t border-slate-200 pt-2 flex justify-between items-center text-sm font-bold">
                            @if($calc['sisa_bayar'] > 0)
                                <span class="text-amber-700">Sisa Tagihan yang Harus Dibayar:</span>
                                <span class="text-amber-700 text-lg">Rp{{ number_format($calc['sisa_bayar'], 0, ',', '.') }}</span>
                            @elseif($calc['sisa_bayar'] < 0)
                                <span class="text-rose-700">Kelebihan Bayar yang Harus Dikembalikan:</span>
                                <span class="text-rose-700 text-lg">Rp{{ number_format(abs($calc['sisa_bayar']), 0, ',', '.') }}</span>
                            @else
                                <span class="text-emerald-700">Status Pembayaran:</span>
                                <span class="text-emerald-700 text-base font-extrabold flex items-center gap-1">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    LUNAS
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian Internal Toko & Teknisi (Hanya Admin) -->
            @can('viewAdmin', App\Models\Struk::class)
                <div class="bg-slate-900 text-white p-6 rounded-2xl shadow-sm border border-slate-800">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4">
                        <h3 class="text-base font-bold text-amber-400">Analisis Internal Toko & Teknisi (Rahasia)</h3>
                        <span class="text-xs bg-slate-800 px-2.5 py-1 rounded-md text-slate-300">Admin Only</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="bg-slate-800/60 p-3 rounded-xl space-y-1.5">
                            <span class="text-slate-400 font-medium">Jatah Teknisi Awal (70%):</span>
                            <p class="text-sm font-semibold text-white">Rp{{ number_format($calc['teknisi_awal'], 0, ',', '.') }}</p>
                            <span class="text-slate-400 font-medium block pt-1">Potongan Laporan Kerusakan (KR/KB):</span>
                            <p class="text-sm font-semibold text-rose-400">- Rp{{ number_format($calc['potongan_teknisi'], 0, ',', '.') }}</p>
                            <span class="text-slate-400 font-medium block pt-1">Jatah Teknisi Akhir:</span>
                            <p class="text-base font-bold text-emerald-400">Rp{{ number_format($calc['teknisi_akhir'], 0, ',', '.') }}</p>
                        </div>
                        <div class="bg-slate-800/60 p-3 rounded-xl space-y-1.5">
                            <span class="text-slate-400 font-medium">Jasa Toko (30%):</span>
                            <p class="text-sm font-semibold text-white">Rp{{ number_format($calc['toko_jasa'], 0, ',', '.') }}</p>
                            <span class="text-slate-400 font-medium block pt-1">Untung Sparepart:</span>
                            <p class="text-sm font-semibold text-white">Rp{{ number_format($calc['untung_sparepart'], 0, ',', '.') }}</p>
                            <span class="text-slate-400 font-medium block pt-1">Kerugian Kerusakan Toko:</span>
                            <p class="text-sm font-semibold text-rose-400">- Rp{{ number_format($calc['kerugian'], 0, ',', '.') }}</p>
                            <span class="text-slate-400 font-medium block pt-1">Hasil Bersih Toko:</span>
                            <p class="text-base font-bold {{ $calc['hasil_toko'] < 0 ? 'text-rose-400' : 'text-emerald-400' }}">
                                Rp{{ number_format($calc['hasil_toko'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>
            @endcan

            <!-- Penyesuaian Tagihan (Potongan / Diskon) -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Penyesuaian Tagihan (Potongan Toko)</h3>
                
                @if($struk->penyesuaianTagihan->isNotEmpty())
                    <div class="space-y-3 mb-4">
                        @foreach($struk->penyesuaianTagihan as $pot)
                            <div class="flex items-center justify-between p-3 rounded-xl {{ $pot->dibatalkan_pada ? 'bg-slate-50 opacity-60' : 'bg-emerald-50 border border-emerald-100' }}">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm {{ $pot->dibatalkan_pada ? 'line-through text-slate-500' : 'text-emerald-800' }}">
                                            Rp{{ number_format($pot->nominal, 0, ',', '.') }}
                                        </span>
                                        @if($pot->dibatalkan_pada)
                                            <span class="text-xs bg-slate-200 text-slate-600 px-2 py-0.5 rounded">Dibatalkan</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5">{{ $pot->alasan }}</p>
                                </div>
                                @if(!$pot->dibatalkan_pada && $struk->tahapan !== 'selesai')
                                    <form action="{{ route('struk.potongan.batal', [$struk, $pot]) }}" method="POST" onsubmit="return confirm('Batalkan potongan tagihan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="alasan_pembatalan" value="Dibatalkan oleh admin saat pelunasan">
                                        <button type="submit" class="text-xs text-rose-600 hover:text-rose-800 font-semibold">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($struk->tahapan !== 'selesai')
                    <form action="{{ route('struk.potongan.tambah', $struk) }}" method="POST" class="space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Potongan (Rp)</label>
                                <input type="number" name="nominal" min="1" max="{{ $calc['total_tagihan'] }}" placeholder="Contoh: 50000" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Persetujuan</label>
                                <input type="text" name="bukti_persetujuan" placeholder="Contoh: Chat WhatsApp / Disetujui Pelanggan" class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Potongan</label>
                            <input type="text" name="alasan" placeholder="Contoh: Kompensasi keterlambatan sparepart" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div class="text-right">
                            <button type="submit" class="px-4 py-2 bg-slate-800 text-white rounded-xl text-xs font-semibold hover:bg-slate-700 transition">
                                Tambah Potongan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan: Aksi Pelunasan / Pengembalian / Selesaikan (1 Kolom) -->
        <div class="space-y-6">
            <!-- Form Catat Pelunasan Jika Sisa Bayar > 0 -->
            @if($calc['sisa_bayar'] > 0 && $struk->tahapan !== 'selesai')
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Catat Pelunasan</h3>
                    <form action="{{ route('struk.pelunasan.bayar', $struk) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pelunasan (Rp)</label>
                            <input type="number" name="jumlah" value="{{ $calc['sisa_bayar'] }}" min="1" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 font-bold text-slate-800">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                            <select name="metode" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="tunai">Tunai / Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                            <input type="text" name="catatan" placeholder="Opsional" class="w-full text-sm rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition">
                            Catat Pelunasan
                        </button>
                    </form>
                </div>
            @endif

            <!-- Form Pengembalian Kelebihan Jika Sisa Bayar < 0 -->
            @if($calc['sisa_bayar'] < 0 && $struk->tahapan !== 'selesai')
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                    <h3 class="text-base font-bold text-rose-700 border-b border-rose-100 pb-3 mb-4">Pengembalian Kelebihan Dana</h3>
                    <form action="{{ route('struk.kembalikan_kelebihan', $struk) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Pengembalian (Rp)</label>
                            <input type="number" name="jumlah" value="{{ abs($calc['sisa_bayar']) }}" min="1" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-rose-500 focus:border-rose-500 font-bold text-rose-700">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pengembalian</label>
                            <select name="metode" required class="w-full text-sm rounded-xl border-slate-300 focus:ring-rose-500 focus:border-rose-500">
                                <option value="tunai">Tunai / Cash</option>
                                <option value="transfer">Transfer Bank</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                            <input type="text" name="catatan" placeholder="Contoh: Pengembalian sisa DP" class="w-full text-sm rounded-xl border-slate-300 focus:ring-rose-500 focus:border-rose-500">
                        </div>
                        <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-sm transition">
                            Catat Pengembalian Dana
                        </button>
                    </form>
                </div>
            @endif

            <!-- Aksi Penutupan Struk SELESAI -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3 mb-4">Penutupan & Penyerahan Unit</h3>
                
                @if($struk->tahapan === 'selesai')
                    <div class="p-4 bg-emerald-50 text-emerald-800 rounded-xl text-center">
                        <svg class="w-8 h-8 text-emerald-600 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p class="font-bold text-sm">Struk Sudah Selesai</p>
                        <p class="text-xs text-emerald-700 mt-1">Diselesaikan pada {{ $struk->tanggal_selesai?->format('d M Y H:i') }}</p>
                    </div>
                @else
                    <form action="{{ route('struk.tutup_selesai', $struk) }}" method="POST" class="space-y-4">
                        @csrf
                        
                        <!-- Peringatan jika belum penyerahan atau sisa bayar != 0 -->
                        @if($struk->tahapan !== 'penyerahan')
                            <div class="p-3 bg-amber-50 text-amber-800 rounded-xl text-xs">
                                <strong>Perhatian:</strong> Struk saat ini berada pada tahap <em>{{ $struk->tahapan }}</em>. Struk harus berada pada tahap <strong>penyerahan</strong> untuk diselesaikan.
                            </div>
                        @endif

                        @if($calc['sisa_bayar'] !== 0)
                            <div class="p-3 bg-rose-50 text-rose-800 rounded-xl text-xs">
                                <strong>Syarat Belum Terpenuhi:</strong> Tagihan harus lunas dan sisa bayar harus Rp0 (tidak ada kekurangan maupun kelebihan).
                            </div>
                        @endif

                        <!-- Multi Teknisi Pembagian -->
                        @if($teknisiList->count() > 1)
                            <div class="border border-slate-200 p-3 rounded-xl space-y-2 bg-slate-50">
                                <label class="block text-xs font-bold text-slate-700">Pembagian Jatah Awal Teknisi (Wajib Multi Teknisi)</label>
                                <p class="text-xs text-slate-500">Total teknisi awal: Rp{{ number_format($calc['teknisi_awal'], 0, ',', '.') }}</p>
                                @foreach($teknisiList as $penugasan)
                                    <div>
                                        <span class="text-xs font-semibold text-slate-700">{{ $penugasan->teknisi?->nama_pengguna }}:</span>
                                        <input type="number" name="pembagian_teknisi[{{ $penugasan->id_teknisi }}]" placeholder="Nominal Rp" required class="w-full text-xs rounded-lg border-slate-300">
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="text-xs text-slate-500 space-y-1">
                            <p>• Masa Garansi: <strong>{{ $struk->lama_garansi_hari }} Hari</strong></p>
                            <p>• Tanggal Penyerahan: <strong>Hari Ini (otomatis)</strong></p>
                        </div>

                        <button type="submit" 
                            @if($struk->tahapan !== 'penyerahan' || $calc['sisa_bayar'] !== 0) disabled @endif
                            class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-sm transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            Selesaikan & Serahkan Unit
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
