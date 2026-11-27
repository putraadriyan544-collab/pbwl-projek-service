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

    <!-- Status Bar -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <span class="text-xs uppercase font-semibold text-gray-400">Tahapan Saat Ini:</span>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold
                @if(in_array($struk->tahapan, ['selesai'])) bg-emerald-100 text-emerald-800
                @elseif(in_array($struk->tahapan, ['dibatalkan', 'tidak_dapat_diperbaiki'])) bg-red-100 text-red-800
                @elseif($struk->tahapan === 'menunggu_persetujuan') bg-amber-100 text-amber-800
                @else bg-blue-100 text-blue-800 @endif">
                {{ ucfirst(str_replace('_', ' ', $struk->tahapan)) }}
            </span>
        </div>
        <div class="flex items-center space-x-3">
            <span class="text-xs uppercase font-semibold text-gray-400">Status Pengerjaan:</span>
            <span class="text-sm font-medium text-gray-800">{{ ucfirst(str_replace('_', ' ', $struk->status_pengerjaan)) }}</span>
        </div>
        <div class="text-xs text-gray-500">
            Diterima: <span class="font-medium text-gray-700">{{ $struk->tanggal_masuk?->format('d F Y H:i') }} WIB</span>
        </div>
    </div>

    <!-- Grid Detail Info -->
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

        <!-- Info Estimasi & Biaya -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Estimasi &amp; Kesepakatan Biaya</h2>
            <dl class="grid grid-cols-3 gap-2 text-sm">
                <dt class="text-gray-500">Perkiraan Biaya</dt>
                <dd class="col-span-2 font-bold text-gray-900 text-base">Rp{{ number_format($struk->perkiraan_biaya, 0, ',', '.') }}</dd>

                <dt class="text-gray-500">Kesepakatan DP</dt>
                <dd class="col-span-2">
                    @if($struk->wajib_dp)
                        <span class="text-amber-700 font-semibold">Wajib DP: Rp{{ number_format($struk->nominal_dp_diminta, 0, ',', '.') }}</span>
                    @else
                        <span class="text-gray-600">Tidak wajib DP</span>
                    @endif
                </dd>

                <dt class="text-gray-500">Biaya Diagnosa</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->persen_biaya_diagnosa }}% (bila batal setelah disetujui)</dd>

                <dt class="text-gray-500">Estimasi Diagnosa</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->estimasi_tanggal_diagnosa?->format('d/m/Y') ?? '-' }}</dd>

                <dt class="text-gray-500">Estimasi Waktu</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->estimasi_waktu_perbaikan ?? '-' }}</dd>
            </dl>
        </div>

        <!-- Info Garansi & Ketentuan -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Garansi &amp; Pengambilan</h2>
            <dl class="grid grid-cols-3 gap-2 text-sm">
                <dt class="text-gray-500">Masa Garansi</dt>
                <dd class="col-span-2 font-medium text-gray-900">
                    {{ $struk->lama_garansi_hari > 0 ? $struk->lama_garansi_hari . ' Hari' : 'Tanpa Garansi' }}
                </dd>

                <dt class="text-gray-500">Ket. Garansi</dt>
                <dd class="col-span-2 text-gray-800">{{ $struk->keterangan_garansi ?? '-' }}</dd>

                <dt class="text-gray-500">Ketentuan Ambil</dt>
                <dd class="col-span-2 text-xs text-gray-600">{{ $struk->ketentuan_pengambilan ?? '-' }}</dd>
            </dl>
        </div>
    </div>

    <!-- Riwayat Aktivitas -->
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
            Penghapusan (soft delete) hanya diizinkan untuk struk yang salah input pada tahap penerimaan yang belum memiliki aktivitas lanjutan (diagnosa, persetujuan non-otomatis, pembayaran/DP, sparepart, atau laporan kerusakan).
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
