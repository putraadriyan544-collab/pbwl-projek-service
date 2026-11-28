<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Sistem Service Elektronik' }} - Service Elektronik</title>
    <!-- Tailwind CSS CDN untuk styling instan & responsif di semua perangkat -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 antialiased min-h-screen flex flex-col">
    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 font-bold text-lg text-emerald-600">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                        </svg>
                        <span>Service Elektronik</span>
                    </a>
                </div>

                @auth
                <!-- Menu Desktop -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('dashboard') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Dashboard
                    </a>

                    <a href="{{ route('struk.index') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('struk.*') && !request()->routeIs('struk.terhapus') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Data Struk Service
                    </a>

                    @if(auth()->user()->isAdmin() || auth()->user()->isTeknisi())
                    <a href="{{ route('sparepart.index') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('sparepart.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Sparepart & Stok
                    </a>
                    @endif

                    @if(auth()->user()->isAdmin())
                    <a href="{{ route('laporan.index') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('laporan.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Laporan &amp; Grafik
                    </a>
                    <a href="{{ route('struk.create') }}" class="px-3 py-2 rounded-md text-sm font-medium bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm">
                        + Terima Unit
                    </a>
                    <a href="{{ route('akun.index') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('akun.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Kelola Akun
                    </a>
                    <a href="{{ route('struk.terhapus') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('struk.terhapus') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Struk Terhapus
                    </a>
                    <a href="{{ route('master.pengaturan') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('master.*') ? 'text-emerald-700 bg-emerald-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' }}">
                        Pengaturan
                    </a>
                    @endif

                    <div class="flex items-center space-x-3 border-l border-gray-200 pl-4">
                        <div class="text-right">
                            <div class="text-sm font-semibold text-gray-900">{{ auth()->user()->nama_pengguna }}</div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium 
                                {{ auth()->user()->role === 'admin' ? 'bg-purple-100 text-purple-800' : (auth()->user()->role === 'teknisi' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ ucfirst(auth()->user()->role) }} ({{ auth()->user()->jabatan->nama_jabatan ?? '' }})
                            </span>
                        </div>

                        <a href="{{ route('password.ganti') }}" title="Ganti Password" class="p-2 text-gray-500 hover:text-gray-700 rounded-full hover:bg-gray-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md text-sm font-medium transition">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Tombol Mobile Menu -->
                <div class="flex md:hidden items-center">
                    <button id="mobile-menu-btn" type="button" class="p-2 rounded-md text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
                @endauth
            </div>
        </div>

        @auth
        <!-- Mobile Dropdown Menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 bg-white px-4 pt-2 pb-4 space-y-2">
            <div class="pb-2 border-b border-gray-200 mb-2">
                <div class="font-semibold text-gray-800">{{ auth()->user()->nama_pengguna }}</div>
                <div class="text-xs text-gray-500">{{ ucfirst(auth()->user()->role) }} - {{ auth()->user()->jabatan->nama_jabatan ?? '' }}</div>
            </div>
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Dashboard
            </a>
            <a href="{{ route('struk.index') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Data Struk Service
            </a>
            @if(auth()->user()->isAdmin() || auth()->user()->isTeknisi())
            <a href="{{ route('sparepart.index') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Sparepart & Stok
            </a>
            @endif
            @if(auth()->user()->isAdmin())
            <a href="{{ route('laporan.index') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Laporan &amp; Grafik
            </a>
            <a href="{{ route('struk.create') }}" class="block px-3 py-2 rounded-md text-base font-medium text-emerald-700 font-semibold hover:bg-emerald-50">
                + Terima Unit Baru
            </a>
            <a href="{{ route('akun.index') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Kelola Akun
            </a>
            <a href="{{ route('struk.terhapus') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Struk Terhapus
            </a>
            <a href="{{ route('master.pengaturan') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Pengaturan
            </a>
            @endif
            <a href="{{ route('password.ganti') }}" class="block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:bg-gray-100">
                Ganti Password
            </a>
            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 text-base font-medium text-red-600 hover:bg-red-50 rounded-md">
                    Logout
                </button>
            </form>
        </div>
        @endauth
    </nav>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Flash Notifications -->
        @if(session('success'))
        <div class="mb-4 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r shadow-sm">
            <div class="flex items-center">
                <svg class="h-5 w-5 text-emerald-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span class="text-sm text-emerald-800">{{ session('success') }}</span>
            </div>
        </div>
        @endif

        @if(session('warning'))
        <div class="mb-4 bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r shadow-sm">
            <div class="flex items-center">
                <svg class="h-5 w-5 text-amber-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span class="text-sm text-amber-800">{{ session('warning') }}</span>
            </div>
        </div>
        @endif

        @if(session('error') || $errors->any())
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r shadow-sm">
            <div class="flex items-center mb-1">
                <svg class="h-5 w-5 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-sm font-semibold text-red-800">{{ session('error') ?? 'Terdapat kesalahan pada input Anda:' }}</span>
            </div>
            @if($errors->any())
            <ul class="list-disc list-inside text-xs text-red-700 pl-6 space-y-0.5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            @endif
        </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-auto py-4 text-center text-xs text-gray-500">
        &copy; {{ date('Y') }} Service Elektronik (HP, Laptop, Printer) &bull; Waktu: {{ now()->translatedFormat('d F Y H:i') }} WIB
    </footer>

    <script>
        const btn = document.getElementById('mobile-menu-btn');
        const menu = document.getElementById('mobile-menu');
        if (btn && menu) {
            btn.addEventListener('click', () => {
                menu.classList.toggle('hidden');
            });
        }
    </script>
</body>
</html>
