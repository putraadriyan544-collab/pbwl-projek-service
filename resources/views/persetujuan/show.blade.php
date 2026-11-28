@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center space-x-2 text-sm text-gray-500 mb-1">
                <a href="{{ route('struk.show', $struk) }}" class="hover:underline">Struk Service</a>
                <span>/</span>
                <span>Persetujuan</span>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <span>Persetujuan Biaya &amp; Pengerjaan</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    Versi {{ $persetujuanAktif->versi }}
                </span>
            </h1>
        </div>
        <a href="{{ route('struk.show', $struk) }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali
        </a>
    </div>

    <!-- Rincian Biaya yang Diajukan -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden space-y-4 p-6">
        <h2 class="text-base font-bold text-gray-900 border-b border-gray-100 pb-2">Rincian Estimasi Biaya</h2>

        <div class="space-y-3 text-sm">
            <div class="flex justify-between py-1 border-b border-gray-100">
                <span class="text-gray-600">Tarif Jasa Perbaikan (Tingkat {{ $struk->kerumitan->nama ?? 'Standar' }}):</span>
                <span class="font-semibold text-gray-900">Rp{{ number_format($struk->tarif, 0, ',', '.') }}</span>
            </div>

            <!-- Sparepart Reguler -->
            <div class="py-1 border-b border-gray-100">
                <div class="font-medium text-gray-800 mb-1">Sparepart yang Dibutuhkan:</div>
                @forelse($persetujuanAktif->sparepartDiagnosa as $spd)
                <div class="flex justify-between text-xs text-gray-600 pl-3 py-0.5">
                    <span>{{ $spd->sparepart->nama_sparepart }} ({{ $spd->jumlah }} unit @ Rp{{ number_format($spd->harga_jual, 0, ',', '.') }})</span>
                    <span class="font-medium text-gray-800">Rp{{ number_format($spd->harga_jual * $spd->jumlah, 0, ',', '.') }}</span>
                </div>
                @empty
                <div class="text-xs text-gray-400 pl-3">Tidak ada penggantian sparepart reguler.</div>
                @endforelse
            </div>

            <!-- Risiko Kondisi Unit (KU) -->
            @if($persetujuanAktif->risikoUnit->count() > 0)
            <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg space-y-2">
                <div class="font-bold text-amber-900 flex items-center">
                    <svg class="w-4 h-4 mr-1 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Risiko Kondisi Unit (KU):
                </div>
                @foreach($persetujuanAktif->risikoUnit as $ku)
                <div class="text-xs text-amber-800 pl-2">
                    <div class="font-semibold">{{ $ku->bagian }} (Biaya cadangan sparepart: Rp{{ number_format($ku->harga_jual * $ku->jumlah, 0, ',', '.') }})</div>
                    <div class="text-amber-700 italic">{{ $ku->keterangan_risiko }}</div>
                </div>
                @endforeach
            </div>
            @endif

            <!-- Ringkasan Total -->
            <div class="pt-3 border-t-2 border-gray-200 space-y-1">
                <div class="flex justify-between font-medium text-gray-700">
                    <span>Total Estimasi Tanpa Risiko KU:</span>
                    <span class="font-bold text-gray-900">Rp{{ number_format($persetujuanAktif->estimasi_tanpa_ku, 0, ',', '.') }}</span>
                </div>
                @if($persetujuanAktif->risikoUnit->count() > 0)
                <div class="flex justify-between font-medium text-amber-800">
                    <span>Total Estimasi Maksimal (Bila Risiko KU Terjadi):</span>
                    <span class="font-bold text-amber-900">Rp{{ number_format($persetujuanAktif->estimasi_dengan_ku, 0, ',', '.') }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Form Keputusan Persetujuan -->
    @if($persetujuanAktif->keputusan === 'menunggu')
    @php
        $biayaDiagnosaBatal = (int) round(($struk->perkiraan_biaya * $struk->persen_biaya_diagnosa) / 100);
    @endphp
    <form method="POST" action="{{ route('persetujuan.store', $struk) }}" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
        @csrf

        <div class="flex items-center justify-between border-b border-gray-100 pb-2">
            <h2 class="text-base font-bold text-gray-900">Keputusan Persetujuan</h2>
            @if(auth()->user()->isAdmin())
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800">
                Admin Mewakili Pelanggan
            </span>
            @else
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                Persetujuan Pelanggan Mandiri
            </span>
            @endif
        </div>

        @if(auth()->user()->isAdmin())
        <div class="p-3 bg-purple-50 border border-purple-200 rounded-lg text-xs text-purple-900 space-y-2">
            <span class="font-bold block">Pencatatan Konfirmasi Mewakili Pelanggan (Bagian 7):</span>
            <p>Admin dapat mewakili persetujuan setelah berkomunikasi langsung dengan pelanggan. Pilih saluran komunikasi:</p>
            <div class="flex flex-wrap gap-4 pt-1">
                <label class="flex items-center space-x-2 cursor-pointer font-medium text-gray-800">
                    <input type="radio" name="saluran_komunikasi" value="whatsapp" checked class="text-purple-600 focus:ring-purple-500">
                    <span>WhatsApp</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer font-medium text-gray-800">
                    <input type="radio" name="saluran_komunikasi" value="telepon" class="text-purple-600 focus:ring-purple-500">
                    <span>Telepon Langsung</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer font-medium text-gray-800">
                    <input type="radio" name="saluran_komunikasi" value="langsung" class="text-purple-600 focus:ring-purple-500">
                    <span>Tatap Muka di Toko</span>
                </label>
            </div>
        </div>
        @else
        <!-- Informasi Pembatalan untuk Pelanggan -->
        <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900">
            <strong>Informasi Pembatalan:</strong> Anda berhak membatalkan perbaikan unit setelah memeriksa hasil diagnosa dan rincian biaya di atas. Sesuai kesepakatan awal, pembatalan service berat setelah diagnosa dikenakan biaya diagnosa <strong>{{ $struk->persen_biaya_diagnosa }}% (Rp{{ number_format($biayaDiagnosaBatal, 0, ',', '.') }})</strong>.
        </div>
        @endif

        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="border-2 border-emerald-500 bg-emerald-50 rounded-xl p-4 cursor-pointer flex items-center space-x-3 transition hover:shadow-sm">
                    <input type="radio" name="keputusan" value="setuju" checked class="text-emerald-600 focus:ring-emerald-500">
                    <div>
                        <span class="block text-sm font-bold text-emerald-900">
                            {{ auth()->user()->isAdmin() ? 'Setujui Perbaikan (Mewakili Pelanggan)' : 'Setujui Perbaikan' }}
                        </span>
                        <span class="block text-xs text-emerald-700 mt-0.5">Lanjutkan pengerjaan unit service sesuai estimasi</span>
                    </div>
                </label>

                <label class="border-2 border-gray-300 hover:border-red-400 hover:bg-red-50 rounded-xl p-4 cursor-pointer flex items-center space-x-3 transition hover:shadow-sm">
                    <input type="radio" name="keputusan" value="tolak" class="text-red-600 focus:ring-red-500">
                    <div>
                        <span class="block text-sm font-bold text-red-900">
                            {{ auth()->user()->isAdmin() ? 'Batalkan Service (Pelanggan Menolak)' : 'Batalkan Service (Tolak Hasil Diagnosa)' }}
                        </span>
                        <span class="block text-xs text-red-700 mt-0.5">Batalkan perbaikan &amp; selesaikan struk dengan biaya diagnosa</span>
                    </div>
                </label>
            </div>

            @if($persetujuanAktif->risikoUnit->count() > 0)
            <div class="pt-1">
                <label class="flex items-start space-x-2 cursor-pointer">
                    <input type="checkbox" name="setuju_ku" value="1" checked class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                    <span class="text-xs text-gray-700">
                        Saya memahami dan menyetujui penanganan Risiko Kondisi Unit (KU) bila terjadi komplikasi saat pembongkaran sesuai penjelasan di atas.
                    </span>
                </label>
            </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Catatan Tambahan (Opsional)</label>
                <textarea name="catatan" rows="2" placeholder="Catatan hasil komunikasi atau alasan pembatalan..."
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"></textarea>
            </div>
        </div>

        <div class="flex justify-end pt-3">
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Simpan Keputusan Persetujuan
            </button>
        </div>
    </form>
    @else
    <div class="bg-gray-50 border border-gray-200 rounded-xl p-6 text-center space-y-2">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold {{ $persetujuanAktif->keputusan === 'setuju' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
            Keputusan: {{ strtoupper($persetujuanAktif->keputusan) }}
        </span>
        <p class="text-xs text-gray-500">
            Diberikan oleh {{ $persetujuanAktif->akunPemberi->nama_pengguna ?? 'Sistem' }} (via {{ $persetujuanAktif->cara }}) pada {{ $persetujuanAktif->waktu?->format('d/m/Y H:i') }} WIB.
        </p>
        @if($persetujuanAktif->catatan)
        <p class="text-xs text-gray-700 italic">"{{ $persetujuanAktif->catatan }}"</p>
        @endif
    </div>
    @endif
</div>
@endsection
