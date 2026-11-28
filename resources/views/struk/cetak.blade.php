<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Service - {{ $struk->kode_service }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body {
                background: white;
                color: black;
                font-size: 12px;
            }
            .no-print {
                display: none !important;
            }
            .print-border {
                border: 1px solid #000 !important;
            }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans p-4 sm:p-8">
    <div class="max-w-3xl mx-auto bg-white p-6 sm:p-10 rounded-xl shadow-lg border border-gray-200 print:shadow-none print:border-none print:p-0">
        <!-- Tombol Aksi Layar (Disembunyikan saat print) -->
        <div class="no-print mb-6 flex items-center justify-between border-b pb-4">
            <a href="{{ route('struk.show', $struk) }}" class="text-sm font-medium text-gray-600 hover:underline">
                &larr; Kembali ke Detail Struk
            </a>
            <button onclick="window.print()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Sekarang</span>
            </button>
        </div>

        <!-- Header Struk -->
        <div class="border-b-2 border-gray-800 pb-4 mb-6 text-center">
            <h1 class="text-2xl font-black uppercase tracking-wider text-gray-900">SERVICE ELEKTRONIK</h1>
            <p class="text-xs text-gray-600 font-medium">Layanan Perbaikan HP, Laptop, dan Printer Terpercaya</p>
            <p class="text-xs text-gray-500 mt-1">Zona Waktu: Asia/Jakarta &bull; Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB</p>
        </div>

        <!-- Nomor Struk & Akses Pelanggan -->
        <div class="bg-gray-50 border border-gray-300 rounded-lg p-4 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <span class="text-xs uppercase font-bold text-gray-500 block">Kode Service Pelanggan:</span>
                    <span class="text-2xl font-black text-emerald-700 tracking-wide block font-mono">{{ $struk->kode_service }}</span>
                    <span class="text-xs text-gray-500">Tanggal Masuk: {{ $struk->tanggal_masuk?->format('d/m/Y H:i') }}</span>
                </div>
                <div class="border-t sm:border-t-0 sm:border-l border-gray-300 pt-3 sm:pt-0 sm:pl-4">
                    <span class="text-xs uppercase font-bold text-gray-500 block">Akses Pantau Service Online:</span>
                    <div class="text-xs text-gray-700 mt-1">
                        Link: <span class="font-mono font-bold">{{ url('/login') }}</span>
                    </div>
                    <div class="text-xs text-gray-700 mt-0.5">
                        Username: <span class="font-bold">{{ $struk->pelanggan->username }}</span>
                    </div>

                    @if(session('temp_password'))
                    <div class="mt-2 p-2 bg-amber-50 border border-amber-300 rounded text-xs text-amber-900 font-medium">
                        Password Sementara: <span class="font-mono font-bold text-sm">{{ session('temp_password') }}</span>
                        <div class="text-[11px] text-amber-700 mt-0.5 font-normal">* Wajib ganti password saat login pertama kali.</div>
                    </div>
                    @else
                    <div class="text-[11px] text-gray-500 mt-1 italic">
                        (Gunakan password Anda untuk login dan memantau status perbaikan)
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Detail Unit & Keluhan -->
        <div class="mb-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700 border-b border-gray-200 pb-1 mb-3">1. Data Unit &amp; Pelanggan</h2>
            <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                <div>
                    <span class="text-gray-500">Nama Pelanggan:</span>
                    <div class="font-semibold text-gray-900">{{ $struk->pelanggan->nama_pengguna }}</div>
                </div>
                <div>
                    <span class="text-gray-500">No. Kontak / WA:</span>
                    <div class="font-semibold text-gray-900">{{ $struk->pelanggan->nomor_telepon }}</div>
                </div>
                <div>
                    <span class="text-gray-500">Barang / Kategori:</span>
                    <div class="font-semibold text-gray-900">{{ strtoupper($struk->kategori_barang) }} - {{ $struk->merek_tipe }}</div>
                </div>
                <div>
                    <span class="text-gray-500">Jenis Service:</span>
                    <div class="font-bold uppercase {{ $struk->jenis_service === 'ringan' ? 'text-emerald-700' : 'text-purple-700' }}">
                        Service {{ $struk->jenis_service }}
                    </div>
                </div>
                <div class="col-span-2">
                    <span class="text-gray-500">Keluhan Kerusakan:</span>
                    <div class="text-gray-800">{{ $struk->keluhan }}</div>
                </div>
                <div class="col-span-2">
                    <span class="text-gray-500">Kondisi Fisik / Kelengkapan:</span>
                    <div class="text-gray-800">{{ $struk->kondisi_fisik }}</div>
                </div>
            </div>
        </div>

        <!-- Estimasi & Kesepakatan Biaya -->
        <div class="mb-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700 border-b border-gray-200 pb-1 mb-3">2. Estimasi &amp; Kesepakatan Biaya</h2>
            <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                <div>
                    <span class="text-gray-500">Perkiraan Biaya Awal:</span>
                    <div class="font-bold text-gray-900 text-sm">Rp{{ number_format($struk->perkiraan_biaya, 0, ',', '.') }}</div>
                </div>
                <div>
                    <span class="text-gray-500">Kesepakatan Uang Muka (DP):</span>
                    <div class="font-semibold {{ $struk->wajib_dp ? 'text-amber-800' : 'text-gray-700' }}">
                        {{ $struk->wajib_dp ? 'Wajib DP: Rp' . number_format($struk->nominal_dp_diminta ?? $struk->nominal_dp, 0, ',', '.') : 'Tidak Wajib DP' }}
                    </div>
                </div>
                <div>
                    <span class="text-gray-500">Estimasi Diagnosa Selesai:</span>
                    <div class="text-gray-800">{{ $struk->estimasi_tanggal_diagnosa?->format('d/m/Y') ?? '-' }}</div>
                </div>
                <div>
                    <span class="text-gray-500">Estimasi Waktu Pengerjaan:</span>
                    <div class="text-gray-800">{{ $struk->estimasi_waktu_perbaikan ?? '-' }}</div>
                </div>
                @if($struk->tahapan === 'selesai' && $struk->total_yang_harus_dibayar_snap > 0)
                <div class="col-span-2 bg-emerald-50 border border-emerald-200 rounded p-2.5 text-xs text-emerald-900 grid grid-cols-2 gap-2 mt-1">
                    <div>
                        <span class="text-emerald-700 font-semibold block">Total Tagihan Final (Snapshot):</span>
                        <span class="text-sm font-bold text-emerald-900">Rp{{ number_format($struk->total_yang_harus_dibayar_snap, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-emerald-700 font-semibold block">Status Pembayaran:</span>
                        <span class="font-bold text-emerald-800">LUNAS / SELESAI</span>
                    </div>
                </div>
                @endif
                @if($struk->jenis_service === 'berat')
                <div class="col-span-2 text-[11px] text-gray-600 bg-gray-50 p-2 rounded">
                    * Persentase Biaya Diagnosa: <strong>{{ $struk->persen_biaya_diagnosa }}%</strong>. Dikenakan bila service berat dibatalkan pelanggan setelah persetujuan diagnosa.
                </div>
                @endif
            </div>
        </div>

        <!-- Garansi & Ketentuan -->
        <div class="mb-8">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700 border-b border-gray-200 pb-1 mb-3">3. Garansi &amp; Ketentuan Pengambilan</h2>
            <div class="text-xs space-y-1.5 text-gray-700">
                <div>
                    <strong>Masa Garansi:</strong> {{ $struk->lama_garansi_hari > 0 ? $struk->lama_garansi_hari . ' Hari' : 'Tanpa Garansi' }}
                    @if($struk->keterangan_garansi)
                        ({{ $struk->keterangan_garansi }})
                    @endif
                </div>
                <div class="text-[11px] text-gray-600 leading-relaxed">
                    <strong>Ketentuan:</strong> {{ $struk->ketentuan_pengambilan }}
                </div>
            </div>
        </div>

        <!-- Tanda Tangan -->
        <div class="grid grid-cols-2 text-center text-xs pt-4 border-t border-gray-300">
            <div>
                <p class="text-gray-500 mb-12">Pelanggan,</p>
                <p class="font-bold text-gray-900 border-t border-gray-400 inline-block px-8 pt-1">{{ $struk->pelanggan->nama_pengguna }}</p>
            </div>
            <div>
                <p class="text-gray-500 mb-12">Penerima / Teknisi Toko,</p>
                <p class="font-bold text-gray-900 border-t border-gray-400 inline-block px-8 pt-1">{{ $struk->teknisi?->nama_pengguna ?? ($struk->admin?->nama_pengguna ?? 'Penerima Toko') }}</p>
            </div>
        </div>
    </div>
</body>
</html>
