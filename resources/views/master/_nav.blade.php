<div class="border-b border-gray-200 mb-6">
    <nav class="-mb-px flex space-x-6 overflow-x-auto text-sm font-medium">
        <a href="{{ route('master.pengaturan') }}" 
            class="whitespace-nowrap pb-3 px-1 border-b-2 font-semibold transition {{ request()->routeIs('master.pengaturan*') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Pengaturan Toko
        </a>
        <a href="{{ route('master.kerumitan') }}" 
            class="whitespace-nowrap pb-3 px-1 border-b-2 font-semibold transition {{ request()->routeIs('master.kerumitan*') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Tingkat Kerumitan Tarif
        </a>
        <a href="{{ route('master.kategori') }}" 
            class="whitespace-nowrap pb-3 px-1 border-b-2 font-semibold transition {{ request()->routeIs('master.kategori*') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Persentase Label Kerusakan
        </a>
        <a href="{{ route('master.pembagian_jasa') }}" 
            class="whitespace-nowrap pb-3 px-1 border-b-2 font-semibold transition {{ request()->routeIs('master.pembagian_jasa*') ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Pembagian Jasa Service
        </a>
    </nav>
</div>
