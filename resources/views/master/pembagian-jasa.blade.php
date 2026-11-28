@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    @include('master._nav')

    <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
        <h1 class="text-2xl font-bold text-gray-900">Pembagian Jasa Service</h1>
        <p class="text-sm text-gray-500">Konfigurasi persentase pembagian nominal jasa antara Teknisi dan Layanan (Toko).</p>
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

    <form method="POST" action="{{ route('master.pembagian_jasa.update') }}" class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Persentase Teknisi (%)</label>
                    <div class="relative">
                        <input type="number" name="persen_teknisi" id="input_teknisi" value="{{ old('persen_teknisi', $persenTeknisi) }}" min="0" max="100" required
                            class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono font-bold"
                            oninput="syncLayanan(this.value)">
                    </div>
                    <span class="text-xs text-gray-400 mt-1 block">Default awal: 80%</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-700 mb-1">Persentase Layanan / Toko (%)</label>
                    <div class="relative">
                        <input type="number" name="persen_layanan" id="input_layanan" value="{{ old('persen_layanan', $persenLayanan) }}" min="0" max="100" required
                            class="w-full px-3 py-2 border rounded-md text-sm border-gray-300 focus:ring-emerald-500 focus:border-emerald-500 font-mono font-bold"
                            oninput="syncTeknisi(this.value)">
                    </div>
                    <span class="text-xs text-gray-400 mt-1 block">Default awal: 20%</span>
                </div>
            </div>

            <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-800 flex items-center justify-between">
                <span>Total Persentase:</span>
                <span id="total_display" class="font-bold text-sm">100%</span>
            </div>
        </div>

        <div class="pt-4 border-t border-gray-100 flex items-center justify-end space-x-3">
            <a href="{{ route('dashboard') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                Batal
            </a>
            <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-md text-sm font-medium transition shadow-sm">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
function syncLayanan(val) {
    const num = parseInt(val) || 0;
    const sisa = Math.max(0, Math.min(100, 100 - num));
    document.getElementById('input_layanan').value = sisa;
    updateTotal();
}
function syncTeknisi(val) {
    const num = parseInt(val) || 0;
    const sisa = Math.max(0, Math.min(100, 100 - num));
    document.getElementById('input_teknisi').value = sisa;
    updateTotal();
}
function updateTotal() {
    const tek = parseInt(document.getElementById('input_teknisi').value) || 0;
    const lay = parseInt(document.getElementById('input_layanan').value) || 0;
    const tot = tek + lay;
    const disp = document.getElementById('total_display');
    disp.textContent = tot + '%';
    if (tot === 100) {
        disp.className = 'font-bold text-sm text-emerald-700';
    } else {
        disp.className = 'font-bold text-sm text-red-600';
    }
}
</script>
@endsection
