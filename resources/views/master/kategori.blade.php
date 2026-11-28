@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @include('master._nav')

    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">Master Label & Kategori Kerusakan</h1>
        <p class="text-sm text-gray-500">
            Pengaturan label kerusakan di luar diagnosa. Label <strong>CD, KK, dan KU</strong> terkunci persentasenya oleh SOP sistem. Label <strong>KR dan KB</strong> dapat disesuaikan persentasenya dengan syarat total persentase Teknisi + Layanan harus tepat 100%.
        </p>
    </div>

    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-lg text-sm text-emerald-800 font-medium">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 bg-red-50 border border-red-200 rounded-lg text-sm text-red-800 space-y-1">
        @foreach($errors->all() as $err)
            <div>{{ $err }}</div>
        @endforeach
    </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider text-left">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kode</th>
                    <th class="px-4 py-3 font-semibold">Label &amp; Deskripsi</th>
                    <th class="px-4 py-3 font-semibold">Penanggung / Ditagihkan</th>
                    <th class="px-4 py-3 font-semibold text-center">% Teknisi</th>
                    <th class="px-4 py-3 font-semibold text-center">% Layanan</th>
                    <th class="px-4 py-3 font-semibold text-center">Status Aturan</th>
                    <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-700 text-xs">
                @foreach($kategoris as $kat)
                @php
                    $isLocked = in_array($kat->kode, ['CD', 'KK', 'KU']);
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-bold font-mono text-emerald-700 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold
                            {{ in_array($kat->kode, ['CD', 'KK']) ? 'bg-blue-100 text-blue-800' : ($kat->kode === 'KU' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                            [{{ $kat->kode }}]
                        </span>
                    </td>
                    <td class="px-4 py-3 min-w-[280px]">
                        <form id="form-kat-{{ $kat->id }}" method="POST" action="{{ route('master.kategori.update', $kat) }}" class="space-y-1.5">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="text-[10px] text-gray-400 uppercase font-semibold">Nama Label:</label>
                                <input type="text" name="label" value="{{ old('label_'.$kat->id, $kat->label) }}" required
                                    class="w-full px-2 py-1 border border-gray-300 rounded text-xs focus:ring-emerald-500 focus:border-emerald-500 font-semibold text-gray-900">
                            </div>
                            <div>
                                <label class="text-[10px] text-gray-400 uppercase font-semibold">Deskripsi / SOP:</label>
                                <input type="text" name="deskripsi" value="{{ old('deskripsi_'.$kat->id, $kat->deskripsi) }}" required
                                    class="w-full px-2 py-1 border border-gray-300 rounded text-xs focus:ring-emerald-500 focus:border-emerald-500 text-gray-600">
                            </div>
                        </form>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($kat->kode === 'KU')
                            <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded font-semibold block">Ditagihkan Pelanggan</span>
                            <span class="text-[10px] text-gray-400">Tampil di struk pelanggan</span>
                        @elseif($kat->kode === 'CD')
                            <span class="text-blue-700 bg-blue-50 px-2 py-0.5 rounded font-semibold block">Cacat Pabrik (Retur)</span>
                            <span class="text-[10px] text-gray-400">0% kerugian teknisi/toko</span>
                        @elseif($kat->kode === 'KK')
                            <span class="text-purple-700 bg-purple-50 px-2 py-0.5 rounded font-semibold block">Toko / Layanan (SOP)</span>
                            <span class="text-[10px] text-gray-400">100% ditanggung layanan</span>
                        @else
                            <span class="text-red-700 bg-red-50 px-2 py-0.5 rounded font-semibold block">Teknisi &amp; Layanan</span>
                            <span class="text-[10px] text-gray-400">Bagi kerugian proporsional</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($isLocked)
                            <span class="font-mono font-bold text-gray-600 px-2 py-1 bg-gray-100 rounded inline-block min-w-[50px]">
                                {{ $kat->persentase_teknisi }}%
                            </span>
                        @else
                            <input type="number" name="persentase_teknisi" form="form-kat-{{ $kat->id }}" 
                                value="{{ old('persentase_teknisi_'.$kat->id, $kat->persentase_teknisi) }}" min="0" max="100" required
                                class="w-16 px-2 py-1 border border-gray-300 rounded text-xs text-center font-mono font-bold focus:ring-emerald-500 focus:border-emerald-500"
                                oninput="syncRowLayanan({{ $kat->id }}, this.value)">
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($isLocked)
                            <span class="font-mono font-bold text-gray-600 px-2 py-1 bg-gray-100 rounded inline-block min-w-[50px]">
                                {{ $kat->persentase_layanan }}%
                            </span>
                        @else
                            <input type="number" name="persentase_layanan" id="layanan_input_{{ $kat->id }}" form="form-kat-{{ $kat->id }}" 
                                value="{{ old('persentase_layanan_'.$kat->id, $kat->persentase_layanan) }}" min="0" max="100" required
                                class="w-16 px-2 py-1 border border-gray-300 rounded text-xs text-center font-mono font-bold focus:ring-emerald-500 focus:border-emerald-500">
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($isLocked)
                            <span class="text-gray-500 bg-gray-100 px-2 py-0.5 rounded text-[11px] font-semibold">Terkunci SOP</span>
                        @else
                            <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded text-[11px] font-bold">Dapat Diubah</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <button type="submit" form="form-kat-{{ $kat->id }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-semibold transition shadow-sm">
                            Simpan
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
function syncRowLayanan(id, tekVal) {
    const val = parseInt(tekVal) || 0;
    const sisa = Math.max(0, Math.min(100, 100 - val));
    const target = document.getElementById('layanan_input_' + id);
    if (target) {
        target.value = sisa;
    }
}
</script>
@endsection
