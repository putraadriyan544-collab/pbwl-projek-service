@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb & Nav -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('struk.index') }}" class="hover:underline">Struk Service</a>
                <span>/</span>
                <span class="font-semibold text-gray-800">{{ $struk->kode_service }}</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-3">
                <span>{{ $struk->merek_tipe }}</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                    {{ $struk->jenis_service === 'ringan' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }}">
                    Service {{ ucfirst($struk->jenis_service) }}
                </span>
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('struk.cetak', $struk) }}" target="_blank" 
                class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak Struk
            </a>

            @if((auth()->user()->isAdmin() || (auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())) && !in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki']))
            <a href="{{ route('laporan.create', $struk) }}" 
                class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg shadow-sm transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                + Lapor Kerusakan di Luar Diagnosa
            </a>
            @endif

            @if(auth()->user()->isAdmin() && $struk->tahapan === 'penerimaan')
            <button type="button" onclick="document.getElementById('modal-hapus-struk').classList.remove('hidden')"
                class="inline-flex items-center px-4 py-2 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-sm font-medium rounded-lg transition">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Hapus Struk Salah Input
            </button>
            @endif
        </div>
    </div>

    <!-- Stepper Alur Tahapan Pengerjaan (Bagian 5) -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        @php
            $flow = ['penerimaan', 'diagnosa', 'menunggu_persetujuan', 'perbaikan', 'quality_control', 'penyerahan', 'selesai'];
            $currentIndex = array_search($struk->tahapan, $flow);
        @endphp
        <div class="flex items-center min-w-[700px] justify-between text-xs">
            @foreach($flow as $idx => $step)
            <div class="flex items-center {{ !$loop->last ? 'flex-1' : '' }}">
                <div class="flex items-center space-x-1.5">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs
                        @if($struk->tahapan === $step) bg-emerald-600 text-white ring-4 ring-emerald-100
                        @elseif($currentIndex !== false && $idx < $currentIndex) bg-emerald-100 text-emerald-800
                        @else bg-gray-100 text-gray-400 @endif">
                        {{ $idx + 1 }}
                    </span>
                    <span class="font-medium {{ $struk->tahapan === $step ? 'text-emerald-700 font-bold' : 'text-gray-500' }}">
                        {{ ucfirst(str_replace('_', ' ', $step)) }}
                    </span>
                </div>
                @if(!$loop->last)
                <div class="flex-1 h-0.5 mx-2 {{ $currentIndex !== false && $idx < $currentIndex ? 'bg-emerald-300' : 'bg-gray-200' }}"></div>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    <!-- Toolbar Aksi Dinamis Sesuai Tahapan & Role -->
    <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center space-x-2">
            <span class="text-xs font-semibold text-emerald-900 uppercase">Aksi Tahap {{ ucfirst(str_replace('_', ' ', $struk->tahapan)) }}:</span>
            <span class="text-xs text-emerald-700">Status Pengerjaan: <strong>{{ ucfirst($struk->status_pengerjaan) }}</strong></span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Teknisi Yang Bertugas -->
            @if(auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id() || auth()->user()->isAdmin())
                @if(in_array($struk->tahapan, ['penerimaan', 'diagnosa']))
                <a href="{{ route('diagnosa.create', $struk) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                    &rarr; Isi / Edit Diagnosa Primer
                </a>
                @endif

                @if($struk->tahapan === 'perbaikan')
                <a href="{{ route('diagnosa.tambahan.create', $struk) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                    + Temuan Diagnosa Tambahan
                </a>
                <form method="POST" action="{{ route('workflow.tahapan', $struk) }}" class="inline">
                    @csrf
                    <input type="hidden" name="target_tahapan" value="quality_control">
                    <input type="hidden" name="alasan" value="Perbaikan selesai, lanjut ke tahap Quality Control (QC).">
                    <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                        &rarr; Selesai Perbaikan &amp; Masuk QC
                    </button>
                </form>
                @endif

                @if($struk->tahapan === 'quality_control')
                <form method="POST" action="{{ route('workflow.tahapan', $struk) }}" class="inline">
                    @csrf
                    <input type="hidden" name="target_tahapan" value="penyerahan">
                    <input type="hidden" name="alasan" value="Lolos Quality Control (QC). Siap untuk penyerahan unit.">
                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                        &check; Lolos QC (Siap Penyerahan)
                    </button>
                </form>
                <form method="POST" action="{{ route('workflow.tahapan', $struk) }}" class="inline">
                    @csrf
                    <input type="hidden" name="target_tahapan" value="perbaikan">
                    <input type="hidden" name="alasan" value="Gagal Quality Control (QC). Dikembalikan ke teknisi untuk perbaikan ulang.">
                    <button type="submit" class="px-3 py-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-lg transition shadow-sm">
                        &times; Gagal QC (Kembali ke Perbaikan)
                    </button>
                </form>
                @endif
            @endif

            <!-- Persetujuan Pelanggan / Admin -->
            @if($struk->tahapan === 'menunggu_persetujuan')
                @if(auth()->user()->isPelanggan() || auth()->user()->isAdmin())
                <a href="{{ route('persetujuan.show', $struk) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg transition shadow-sm animate-pulse">
                    &rarr; Tinjau &amp; Beri Persetujuan Biaya
                </a>
                @endif
            @endif

            <!-- Admin DP & Kerumitan -->
            @if(auth()->user()->isAdmin())
                @if($struk->wajib_dp)
                <button type="button" onclick="document.getElementById('modal-pembayaran-dp').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-50 border border-blue-300 text-blue-800 hover:bg-blue-100 text-xs font-bold rounded-lg transition">
                    + Catat Pembayaran DP
                </button>
                @endif

                <button type="button" onclick="document.getElementById('modal-kerumitan').classList.remove('hidden')" class="px-3 py-1.5 bg-purple-50 border border-purple-300 text-purple-800 hover:bg-purple-100 text-xs font-bold rounded-lg transition">
                    Tetapkan Kerumitan Definitif
                </button>

                @if($struk->tahapan === 'penyerahan')
                <form method="POST" action="{{ route('workflow.tahapan', $struk) }}" class="inline">
                    @csrf
                    <input type="hidden" name="target_tahapan" value="selesai">
                    <input type="hidden" name="alasan" value="Unit telah diserahkan dan selesai.">
                    <button type="submit" class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg transition shadow-sm">
                        &check; Selesaikan Service
                    </button>
                </form>
                @endif
            @endif
        </div>
    </div>

    <!-- Diagnosa & Sparepart Box (Jika Ada) -->
    @if($struk->diagnosa || $struk->sparepartDiagnosa->count() > 0 || $struk->risikoUnit->count() > 0)
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2 flex items-center justify-between">
            <span>Hasil Diagnosa &amp; Estimasi Kerusakan</span>
            @if($struk->id_kerumitan)
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800">
                Kerumitan Definitif: {{ $struk->kerumitan->nama ?? 'Standar' }} (Tarif Rp{{ number_format($struk->tarif, 0, ',', '.') }})
            </span>
            @elseif($struk->id_kerumitan_usulan)
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-700">
                Usulan Kerumitan: {{ $struk->kerumitanUsulan->nama ?? 'Standar' }}
            </span>
            @endif
        </h2>

        @if($struk->diagnosa)
        <div class="text-sm">
            <span class="text-xs font-semibold uppercase text-gray-400 block">Diagnosa Kerusakan:</span>
            <p class="text-gray-800 font-medium mt-0.5">{{ $struk->diagnosa->hasil_diagnosa }}</p>
            @if($struk->diagnosa->catatan_kondisi)
            <p class="text-xs text-gray-500 mt-1 italic">Catatan Fisik: {{ $struk->diagnosa->catatan_kondisi }}</p>
            @endif
        </div>
        @endif

        @if($struk->sparepartDiagnosa->count() > 0)
        <div>
            <span class="text-xs font-semibold uppercase text-gray-400 block mb-1">Daftar Kebutuhan Sparepart:</span>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Nama Sparepart</th>
                            <th class="px-3 py-2 text-center">Jumlah</th>
                            <th class="px-3 py-2 text-right">Harga Satuan</th>
                            <th class="px-3 py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($struk->sparepartDiagnosa as $spd)
                        <tr>
                            <td class="px-3 py-2 font-medium text-gray-900">{{ $spd->sparepart->nama_sparepart }}</td>
                            <td class="px-3 py-2 text-center">{{ $spd->jumlah }}</td>
                            <td class="px-3 py-2 text-right">Rp{{ number_format($spd->harga_jual, 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right font-bold text-gray-800">Rp{{ number_format($spd->harga_jual * $spd->jumlah, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($struk->risikoUnit->count() > 0)
        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg space-y-1">
            <span class="text-xs font-bold text-amber-900 block">Kondisi Unit Berisiko (KU):</span>
            @foreach($struk->risikoUnit as $ku)
            <div class="text-xs text-amber-800 flex justify-between">
                <span>&bull; {{ $ku->bagian }}: {{ $ku->keterangan_risiko }}</span>
                <span class="font-bold">Cadangan: Rp{{ number_format($ku->harga_jual * $ku->jumlah, 0, ',', '.') }}</span>
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endif

    {{-- Laporan Kerusakan KU (tampil ke pelanggan, hanya baris berlabel KU) --}}
    @php
        $laporanKUShow = $struk->kerusakanDiluarDiagnosa()
            ->whereHas('kategoriKerusakan', fn($q) => $q->where('kode', 'KU'))
            ->with('kategoriKerusakan')
            ->get();
    @endphp
    @if($laporanKUShow->count() > 0)
    <div class="bg-white p-6 rounded-xl border border-amber-200 shadow-sm space-y-2">
        <h2 class="text-base font-bold text-amber-900 border-b border-amber-100 pb-2">Laporan Kondisi Unit (KU)</h2>
        @foreach($laporanKUShow as $lap)
        <div class="text-sm text-amber-800 p-3 bg-amber-50 rounded-lg">
            <span class="font-medium">[KU]</span> {{ $lap->deskripsi }}
        </div>
        @endforeach
    </div>
    @endif

    {{-- Daftar Laporan Kerusakan di Luar Diagnosa untuk Admin & Teknisi --}}
    @if(auth()->user()->isAdmin() || auth()->user()->isTeknisi())
    @php
        $semuaLaporanKerusakan = $struk->kerusakanDiluarDiagnosa()->with(['kategoriKerusakan', 'teknisi', 'adminPenentu', 'penggunaanSparepart.sparepart'])->latest('id')->get();
    @endphp
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-2">
            <div>
                <h2 class="text-base font-bold text-gray-900">Laporan Kerusakan di Luar Diagnosa</h2>
                <p class="text-xs text-gray-500">Daftar insiden / temuan tak terduga yang dilaporkan saat pengerjaan unit.</p>
            </div>
            @if((auth()->user()->isAdmin() || (auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())) && !in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki']))
            <a href="{{ route('laporan.create', $struk) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs font-semibold shadow-sm transition">
                + Buat Laporan Baru
            </a>
            @endif
        </div>

        @if($semuaLaporanKerusakan->count() > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Label / Golongan</th>
                        <th class="px-3 py-2 text-left">Kronologi Kejadian</th>
                        <th class="px-3 py-2 text-left">Pelapor</th>
                        <th class="px-3 py-2 text-center">Sparepart Pengganti</th>
                        <th class="px-3 py-2 text-right">Potongan / Biaya</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($semuaLaporanKerusakan as $lap)
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                                {{ in_array($lap->kategoriKerusakan->kode ?? '', ['CD', 'KK']) ? 'bg-blue-100 text-blue-800' : (($lap->kategoriKerusakan->kode ?? '') === 'KU' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                [{{ $lap->kategoriKerusakan->kode ?? '-' }}] {{ $lap->kategoriKerusakan->label ?? '' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 max-w-xs">
                            <div class="text-gray-900 font-medium">{{ $lap->deskripsi }}</div>
                            <div class="text-[10px] text-gray-400">{{ $lap->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-gray-700">
                            {{ $lap->teknisi->nama_pengguna ?? '-' }}
                        </td>
                        <td class="px-3 py-2 text-center whitespace-nowrap">
                            @if($lap->penggunaanSparepart->count() > 0)
                                <span class="font-bold text-gray-800">{{ $lap->penggunaanSparepart->count() }} item</span>
                            @else
                                <span class="text-gray-400">Tanpa sparepart</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            @if(($lap->kerugian_teknisi ?? 0) > 0)
                                <div class="text-red-600 font-bold">Teknisi: Rp{{ number_format($lap->kerugian_teknisi, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->kerugian_layanan ?? 0) > 0)
                                <div class="text-blue-700 font-medium">Layanan: Rp{{ number_format($lap->kerugian_layanan, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->tagihan_sparepart_ku ?? 0) > 0)
                                <div class="text-amber-700 font-medium">Pelanggan: Rp{{ number_format($lap->tagihan_sparepart_ku, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->kerugian_teknisi ?? 0) == 0 && ($lap->kerugian_layanan ?? 0) == 0 && ($lap->tagihan_sparepart_ku ?? 0) == 0)
                                <span class="text-gray-400">Rp0</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('laporan.show', [$struk, $lap]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded font-semibold text-xs transition">
                                Detail &rarr;
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="p-4 bg-gray-50 rounded-lg text-center text-xs text-gray-500">
            Belum ada laporan kerusakan di luar diagnosa untuk struk ini.
            @if((auth()->user()->isAdmin() || (auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())) && !in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki']))
            <div class="mt-2">
                <a href="{{ route('laporan.create', $struk) }}" class="inline-block px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs font-semibold shadow-sm transition">
                    + Buat Laporan Kerusakan
                </a>
            </div>
            @endif
        </div>
        @endif
    </div>
    @endif

    <!-- Status DP & Persetujuan Biaya -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Status Persetujuan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-3">
            <div class="flex justify-between items-center border-b border-gray-100 pb-2">
                <h2 class="text-base font-bold text-gray-900">Status Persetujuan Biaya</h2>
                @php
                    $persetujuanTerakhir = $struk->persetujuan()->latest('versi')->first();
                @endphp
                @if($persetujuanTerakhir)
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                    {{ $persetujuanTerakhir->keputusan === 'setuju' ? 'bg-emerald-100 text-emerald-800' : ($persetujuanTerakhir->keputusan === 'tolak' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                    Versi {{ $persetujuanTerakhir->versi }}: {{ strtoupper($persetujuanTerakhir->keputusan) }}
                </span>
                @endif
            </div>

            @if($persetujuanTerakhir)
            <dl class="grid grid-cols-3 gap-2 text-xs">
                <dt class="text-gray-500">Estimasi Tanpa KU</dt>
                <dd class="col-span-2 font-bold text-gray-900 text-sm">Rp{{ number_format($persetujuanTerakhir->estimasi_tanpa_ku, 0, ',', '.') }}</dd>

                <dt class="text-gray-500">Estimasi Dengan KU</dt>
                <dd class="col-span-2 font-medium text-amber-800">Rp{{ number_format($persetujuanTerakhir->estimasi_dengan_ku, 0, ',', '.') }}</dd>

                <dt class="text-gray-500">Cara Persetujuan</dt>
                <dd class="col-span-2 text-gray-700">{{ ucfirst(str_replace('_', ' ', $persetujuanTerakhir->cara)) }}</dd>
            </dl>
            <div class="pt-2">
                <a href="{{ route('persetujuan.show', $struk) }}" class="text-xs font-semibold text-emerald-600 hover:underline">
                    &rarr; Lihat Rincian Persetujuan Lengkap
                </a>
            </div>
            @else
            <p class="text-xs text-gray-400">Belum ada pengajuan persetujuan aktif.</p>
            @endif
        </div>

        <!-- Status Uang Muka (DP) -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-3">
            @php
                $totalDp = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');
                $isDpLunas = !$struk->wajib_dp || ($totalDp >= $struk->nominal_dp_diminta);
            @endphp
            <div class="flex justify-between items-center border-b border-gray-100 pb-2">
                <h2 class="text-base font-bold text-gray-900">Ketentuan DP</h2>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                    {{ $isDpLunas ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                    {{ $isDpLunas ? 'DP LUNAS / TERPENUHI' : 'DP KURANG' }}
                </span>
            </div>

            <dl class="grid grid-cols-3 gap-2 text-xs">
                <dt class="text-gray-500">Wajib DP</dt>
                <dd class="col-span-2 font-medium text-gray-900">{{ $struk->wajib_dp ? 'Ya' : 'Tidak Wajib' }}</dd>

                @if($struk->wajib_dp)
                <dt class="text-gray-500">DP Diminta</dt>
                <dd class="col-span-2 font-bold text-gray-900">Rp{{ number_format($struk->nominal_dp_diminta, 0, ',', '.') }}</dd>

                <dt class="text-gray-500">DP Terbayar</dt>
                <dd class="col-span-2 font-bold text-emerald-700">Rp{{ number_format($totalDp, 0, ',', '.') }}</dd>

                @if(!$isDpLunas)
                <dt class="text-gray-500">Kekurangan DP</dt>
                <dd class="col-span-2 font-bold text-red-600">Rp{{ number_format($struk->nominal_dp_diminta - $totalDp, 0, ',', '.') }}</dd>
                @endif
                @endif
            </dl>
        </div>
    </div>

<!-- Rincian Biaya & Tagihan Transparan (Shielding Sesuai Modul 2 & 13) -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Rincian Biaya &amp; Tagihan Service</h2>
                <p class="text-xs text-gray-500">Transparansi rincian biaya pengerjaan dan status pembayaran</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                {{ ($kalkulasi['sisa_bayar'] ?? 0) <= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                {{ ($kalkulasi['sisa_bayar'] ?? 0) <= 0 ? 'LUNAS / TIDAK ADA TAGIHAN' : 'SISA BAYAR: Rp' . number_format($kalkulasi['sisa_bayar'], 0, ',', '.') }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Komponen Biaya -->
            <div class="space-y-2 text-xs">
                <div class="flex justify-between py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Total Harga Sparepart (Harga Jual):</span>
                    <span class="font-semibold text-gray-900">Rp{{ number_format($kalkulasi['total_sparepart'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Biaya Jasa Perbaikan:</span>
                    <span class="font-semibold text-gray-900">Rp{{ number_format($kalkulasi['pendapatan_jasa'] ?? 0, 0, ',', '.') }}</span>
                </div>
                @if(($kalkulasi['potongan_tagihan'] ?? 0) > 0)
                <div class="flex justify-between py-1.5 border-b border-gray-100 text-emerald-700">
                    <span>Potongan / Diskon Tagihan:</span>
                    <span class="font-bold">-Rp{{ number_format($kalkulasi['potongan_tagihan'], 0, ',', '.') }}</span>
                </div>
                @endif
                <div class="flex justify-between py-2 border-t border-gray-200 text-sm font-bold">
                    <span class="text-gray-900">Total Tagihan Akhir:</span>
                    <span class="text-emerald-700">Rp{{ number_format($kalkulasi['tagihan_akhir'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Komponen Pembayaran -->
            <div class="space-y-2 text-xs bg-gray-50 p-4 rounded-lg border border-gray-200">
                <div class="flex justify-between py-1 border-b border-gray-200">
                    <span class="text-gray-600">Uang Muka (DP) Dibayar:</span>
                    <span class="font-medium text-emerald-700">Rp{{ number_format($kalkulasi['dp_dibayar'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-gray-200">
                    <span class="text-gray-600">Pelunasan Dibayar:</span>
                    <span class="font-medium text-emerald-700">Rp{{ number_format($kalkulasi['pelunasan_dibayar'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between py-1.5 border-t border-gray-300 text-sm font-bold">
                    <span class="text-gray-800">Sisa Tagihan yang Harus Dibayar:</span>
                    <span class="{{ ($kalkulasi['sisa_bayar'] ?? 0) > 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        Rp{{ number_format(max(0, $kalkulasi['sisa_bayar'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>

                <!-- Bagian Khusus Internal Teknisi & Admin (Pelanggan Dilarang Melihat) -->
                @if(auth()->user()->isAdmin())
                <div class="mt-3 pt-2 border-t border-gray-300 text-[11px] text-gray-500 space-y-1 bg-white p-2.5 rounded border border-gray-200">
                    <div class="font-bold text-gray-700 uppercase tracking-wider">Internal Toko (Admin Only):</div>
                    <div class="flex justify-between">
                        <span>Bagian Jasa Toko:</span>
                        <span class="font-semibold text-gray-800">Rp{{ number_format($kalkulasi['toko_jasa'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Jatah Teknisi Bersih:</span>
                        <span class="font-semibold text-gray-800">Rp{{ number_format($kalkulasi['teknisi_akhir'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Hasil Bersih Toko:</span>
                        <span class="font-bold text-purple-700">Rp{{ number_format($kalkulasi['hasil_toko'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
                @elseif(auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())
                <div class="mt-3 pt-2 border-t border-gray-300 text-[11px] text-gray-500 space-y-1 bg-white p-2.5 rounded border border-gray-200">
                    <div class="font-bold text-gray-700 uppercase tracking-wider">Hak Jasa Anda (Teknisi):</div>
                    <div class="flex justify-between">
                        <span>Jatah Awal:</span>
                        <span class="font-semibold text-gray-800">Rp{{ number_format($kalkulasi['teknisi_awal'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    @if(($kalkulasi['potongan_teknisi'] ?? 0) > 0)
                    <div class="flex justify-between text-red-600">
                        <span>Potongan Kelalaian (KR/KB):</span>
                        <span class="font-bold">-Rp{{ number_format($kalkulasi['potongan_teknisi'], 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between font-bold text-emerald-700">
                        <span>Jatah Akhir Diterima:</span>
                        <span>Rp{{ number_format($kalkulasi['teknisi_akhir'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Kepastian Sparepart Terlambat (Jika Ada Pesanan Indent/Keterlambatan) -->
    @if($struk->kepastianSparepart->count() > 0)
    <div class="bg-amber-50 p-6 rounded-xl border border-amber-200 shadow-sm space-y-3">
        <div class="flex items-center space-x-2 text-amber-900">
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <h2 class="text-base font-bold">Informasi Kepastian Pengadaan Sparepart</h2>
        </div>
        <p class="text-xs text-amber-800">
            Pemberitahuan resmi mengenai estimasi kedatangan sparepart pesanan khusus / indent untuk unit service ini:
        </p>

        <div class="overflow-x-auto bg-white rounded-lg border border-amber-200">
            <table class="min-w-full divide-y divide-amber-100 text-xs">
                <thead class="bg-amber-100 text-amber-900 font-bold">
                    <tr>
                        <th class="px-3 py-2 text-left">Nama Sparepart</th>
                        <th class="px-3 py-2 text-center">Status Pesanan</th>
                        <th class="px-3 py-2 text-center">Estimasi Tiba</th>
                        <th class="px-3 py-2 text-center">Tanggal Kabar Berikutnya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-amber-100">
                    @foreach($struk->kepastianSparepart as $kps)
                    <tr>
                        <td class="px-3 py-2 font-medium text-gray-900">{{ $kps->sparepart->nama_sparepart }}</td>
                        <td class="px-3 py-2 text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800">
                                {{ $kps->status_pesanan }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center text-gray-800 font-semibold">
                            {{ $kps->estimasi_tiba ? $kps->estimasi_tiba->format('d/m/Y') : 'Dalam Konfirmasi' }}
                        </td>
                        <td class="px-3 py-2 text-center text-gray-700">
                            {{ $kps->tanggal_kabar_berikutnya ? $kps->tanggal_kabar_berikutnya->format('d/m/Y') : '-' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Daftar Laporan Kerusakan di Luar Diagnosa untuk Admin & Teknisi --}}
    @if(auth()->user()->isAdmin() || auth()->user()->isTeknisi())
    @php
        $semuaLaporanKerusakan = $struk->kerusakanDiluarDiagnosa()->with(['kategoriKerusakan', 'teknisi', 'adminPenentu', 'penggunaanSparepart.sparepart'])->latest('id')->get();
    @endphp
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-2">
            <div>
                <h2 class="text-base font-bold text-gray-900">Laporan Kerusakan di Luar Diagnosa</h2>
                <p class="text-xs text-gray-500">Daftar insiden / temuan tak terduga yang dilaporkan saat pengerjaan unit.</p>
            </div>
            @if((auth()->user()->isAdmin() || (auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())) && !in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki']))
            <a href="{{ route('laporan.create', $struk) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs font-semibold shadow-sm transition">
                + Buat Laporan Baru
            </a>
            @endif
        </div>

        @if($semuaLaporanKerusakan->count() > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Label / Golongan</th>
                        <th class="px-3 py-2 text-left">Kronologi Kejadian</th>
                        <th class="px-3 py-2 text-left">Pelapor</th>
                        <th class="px-3 py-2 text-center">Sparepart Pengganti</th>
                        <th class="px-3 py-2 text-right">Potongan / Biaya</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($semuaLaporanKerusakan as $lap)
                    <tr>
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                                {{ in_array($lap->kategoriKerusakan->kode ?? '', ['CD', 'KK']) ? 'bg-blue-100 text-blue-800' : (($lap->kategoriKerusakan->kode ?? '') === 'KU' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                [{{ $lap->kategoriKerusakan->kode ?? '-' }}] {{ $lap->kategoriKerusakan->label ?? '' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 max-w-xs">
                            <div class="text-gray-900 font-medium">{{ $lap->deskripsi }}</div>
                            <div class="text-[10px] text-gray-400">{{ $lap->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-gray-700">
                            {{ $lap->teknisi->nama_pengguna ?? '-' }}
                        </td>
                        <td class="px-3 py-2 text-center whitespace-nowrap">
                            @if($lap->penggunaanSparepart->count() > 0)
                                <span class="font-bold text-gray-800">{{ $lap->penggunaanSparepart->count() }} item</span>
                            @else
                                <span class="text-gray-400">Tanpa sparepart</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            @if(($lap->kerugian_teknisi ?? 0) > 0)
                                <div class="text-red-600 font-bold">Teknisi: Rp{{ number_format($lap->kerugian_teknisi, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->kerugian_layanan ?? 0) > 0)
                                <div class="text-blue-700 font-medium">Layanan: Rp{{ number_format($lap->kerugian_layanan, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->tagihan_sparepart_ku ?? 0) > 0)
                                <div class="text-amber-700 font-medium">Pelanggan: Rp{{ number_format($lap->tagihan_sparepart_ku, 0, ',', '.') }}</div>
                            @endif
                            @if(($lap->kerugian_teknisi ?? 0) == 0 && ($lap->kerugian_layanan ?? 0) == 0 && ($lap->tagihan_sparepart_ku ?? 0) == 0)
                                <span class="text-gray-400">Rp0</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <a href="{{ route('laporan.show', [$struk, $lap]) }}" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded font-semibold text-xs transition">
                                Detail &rarr;
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="p-4 bg-gray-50 rounded-lg text-center text-xs text-gray-500">
            Belum ada laporan kerusakan di luar diagnosa untuk struk ini.
            @if((auth()->user()->isAdmin() || (auth()->user()->isTeknisi() && (int)$struk->id_teknisi === (int)auth()->id())) && !in_array($struk->tahapan, ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki']))
            <div class="mt-2">
                <a href="{{ route('laporan.create', $struk) }}" class="inline-block px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs font-semibold shadow-sm transition">
                    + Buat Laporan Kerusakan
                </a>
            </div>
            @endif
        </div>
        @endif
    </div>
    @endif

    <!-- Informasi Garansi Nyata (SOP Klaim Offline di Toko) -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-3">
        <div class="flex items-center justify-between border-b border-gray-100 pb-2">
            <div class="flex items-center space-x-2 text-gray-900">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <h2 class="text-base font-bold">Informasi Garansi Resmi Perbaikan</h2>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold
                {{ $struk->lama_garansi_hari > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                {{ $struk->lama_garansi_hari > 0 ? $struk->lama_garansi_hari . ' Hari Garansi' : 'Tanpa Garansi' }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div>
                <dl class="space-y-1.5">
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-gray-500">Masa Berlaku Garansi:</span>
                        <span class="font-bold text-gray-900">{{ $struk->lama_garansi_hari }} Hari Kalender</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-gray-100">
                        <span class="text-gray-500">Tanggal Garansi Berakhir:</span>
                        <span class="font-bold text-emerald-700">{{ $struk->tanggal_garansi_berakhir ? $struk->tanggal_garansi_berakhir->format('d F Y') : 'Dihitung saat penyerahan unit' }}</span>
                    </div>
                    <div class="py-1">
                        <span class="text-gray-500 block mb-0.5">Keterangan Garansi:</span>
                        <span class="text-gray-800 italic">{{ $struk->keterangan_garansi ?? 'Garansi toko berlaku untuk bagian pengerjaan dan sparepart yang diganti pada nota ini.' }}</span>
                    </div>
                </dl>
            </div>

            <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-1.5">
                <div class="font-bold text-gray-800 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Prosedur Resmi Klaim Garansi:</span>
                </div>
                <p class="text-[11px] text-gray-600 leading-relaxed">
                    Klaim garansi dilakukan secara <strong>langsung (offline)</strong> di toko kami dengan membawa unit elektronik serta struk/bukti service fisik. Segel garansi wajib dalam kondisi utuh dan tidak terdapat kerusakan fisik baru akibat cairan atau benturan.
                </p>
            </div>
        </div>
    </div>

     
    <!-- Grid Detail Info Unit & Pelanggan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Info Barang & Keluhan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Informasi Unit Service</h2>
            <dl class="grid grid-cols-3 gap-2 text-sm">
                <dt class="text-gray-500">Kategori</dt>
                <dd class="col-span-2 font-medium text-gray-900">{{ strtoupper($struk->kategori_barang) }}</dd>

                <dt class="text-gray-500">Merek / Tipe</dt>
                <dd class="col-span-2 font-medium text-gray-900">{{ $struk->merek_tipe }}</dd>

                <dt class="text-gray-500">Keluhan</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->keluhan }}</dd>

                <dt class="text-gray-500">Kondisi Fisik</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->kondisi_fisik }}</dd>
            </dl>
        </div>

        <!-- Info Pelanggan & Teknisi -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Pelanggan &amp; Teknisi</h2>
            <dl class="grid grid-cols-3 gap-2 text-sm">
                <dt class="text-gray-500">Pelanggan</dt>
                <dd class="col-span-2 font-medium text-gray-900">{{ $struk->pelanggan->nama_pengguna }} ({{ $struk->pelanggan->username }})</dd>

                <dt class="text-gray-500">Telepon / WA</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->pelanggan->nomor_telepon }}</dd>

                <dt class="text-gray-500">Teknisi</dt>
                <dd class="col-span-2 font-medium text-gray-900">
                    {{ $struk->teknisi->nama_pengguna }}
                    <span class="text-xs text-gray-500">({{ $struk->teknisi->jabatan->nama_jabatan ?? '' }})</span>
                </dd>

                <dt class="text-gray-500">Admin Penerima</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->admin->nama_pengguna ?? '-' }}</dd>
            </dl>
        </div>
    </div>

    <!-- Riwayat Aktivitas & Audit Log -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Riwayat Aktivitas &amp; Log</h2>
        <div class="flow-root">
            <ul class="-mb-8">
                @forelse($struk->riwayatAktivitas()->latest('waktu')->get() as $log)
                <li>
                    <div class="relative pb-8">
                        @if(!$loop->last)
                        <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                        @endif
                        <div class="relative flex space-x-3">
                            <div>
                                <span class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center ring-8 ring-white text-emerald-600 text-xs font-bold">
                                    &bull;
                                </span>
                            </div>
                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ ucfirst(str_replace('_', ' ', $log->aksi)) }}</p>
                                    @if($log->alasan)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $log->alasan }}</p>
                                    @endif
                                </div>
                                <div class="text-right text-xs whitespace-nowrap text-gray-400">
                                    <div>{{ $log->akun->nama_pengguna ?? 'Sistem' }}</div>
                                    <div>{{ $log->waktu?->format('d/m/Y H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>
                @empty
                <li class="text-sm text-gray-500 py-2">Belum ada riwayat aktivitas tercatat.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<!-- Modal Pembayaran DP (Admin) -->
@if(auth()->user()->isAdmin())
<div id="modal-pembayaran-dp" class="fixed inset-0 z-50 overflow-y-auto bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl space-y-4">
        <h3 class="text-lg font-bold text-gray-900">Catat Pembayaran Uang Muka (DP)</h3>
        <form method="POST" action="{{ route('pembayaran.dp.store', $struk) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nominal Pembayaran DP (Rp) <span class="text-red-500">*</span></label>
                <input type="number" name="jumlah" value="{{ max(0, $struk->nominal_dp_diminta - $totalDp) }}" min="1" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Metode Pembayaran <span class="text-red-500">*</span></label>
                <select name="metode" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="tunai">Tunai / Cash</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="qris">QRIS</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                <input type="text" name="catatan" placeholder="Catatan pembayaran DP..." class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-pembayaran-dp').classList.add('hidden')" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg text-sm">Simpan DP</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tetapkan Kerumitan Definitif (Admin) -->
<div id="modal-kerumitan" class="fixed inset-0 z-50 overflow-y-auto bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl space-y-4">
        <h3 class="text-lg font-bold text-gray-900">Tetapkan Kerumitan Definitif</h3>
        <p class="text-xs text-gray-500">Admin menetapkan tarif dan bagi hasil definitif untuk struk ini.</p>
        <form method="POST" action="{{ route('workflow.kerumitan', $struk) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Tingkat Kerumitan <span class="text-red-500">*</span></label>
                <select name="id_kerumitan" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    @foreach(\App\Models\TingkatKerumitan::all() as $tk)
                        <option value="{{ $tk->id }}" {{ $struk->id_kerumitan == $tk->id ? 'selected' : '' }}>
                            {{ $tk->nama }} - Tarif Rp{{ number_format($tk->tarif, 0, ',', '.') }} (Jasa Teknisi {{ $tk->persentase_jasa }}%)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-kerumitan').classList.add('hidden')" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-semibold rounded-lg text-sm">Tetapkan Kerumitan</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal Hapus Struk Salah Input -->
@if(auth()->user()->isAdmin() && $struk->tahapan === 'penerimaan')
<div id="modal-hapus-struk" class="fixed inset-0 z-50 overflow-y-auto bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center space-x-3 text-red-600">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <h3 class="text-lg font-bold text-gray-900">Hapus Struk Salah Input?</h3>
        </div>

        <p class="text-xs text-gray-600">
            Penghapusan (soft delete) hanya diizinkan untuk struk yang salah input pada tahap penerimaan yang belum memiliki aktivitas lanjutan.
        </p>

        <form method="POST" action="{{ route('struk.destroy', $struk) }}" class="space-y-4">
            @csrf
            @method('DELETE')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Alasan Penghapusan <span class="text-red-500">*</span></label>
                <textarea name="alasan" rows="3" required placeholder="Jelaskan alasan kesalahan input (minimal 5 karakter)..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500"></textarea>
            </div>

            <div class="flex justify-end space-x-3 pt-2">
                <button type="button" onclick="document.getElementById('modal-hapus-struk').classList.add('hidden')"
                    class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-semibold rounded-lg shadow-sm">
                    Konfirmasi Hapus
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
