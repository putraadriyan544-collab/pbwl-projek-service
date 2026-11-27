<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Service Elektronik</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen px-4">
    <div class="max-w-md w-full bg-white rounded-xl shadow-md p-8 border border-gray-200">
        <div class="text-center mb-6">
            <div class="inline-flex p-3 bg-emerald-50 text-emerald-600 rounded-full mb-3">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Sistem Service Elektronik</h1>
            <p class="text-sm text-gray-500 mt-1">Layanan Perbaikan HP, Laptop, dan Printer</p>
        </div>

        @if(session('success'))
        <div class="mb-4 p-3 bg-emerald-50 text-emerald-800 text-sm rounded border border-emerald-200">
            {{ session('success') }}
        </div>
        @endif

        @if(session('warning'))
        <div class="mb-4 p-3 bg-amber-50 text-amber-800 text-sm rounded border border-amber-200">
            {{ session('warning') }}
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 text-red-700 text-sm rounded border border-red-200">
            {{ $errors->first() }}
        </div>
        @endif

        <!-- Form Login (Modul 6: CSRF Token) -->
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username / Email</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus
                    class="w-full px-3 py-2 border rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm {{ $errors->has('username') ? 'border-red-400' : 'border-gray-300' }}"
                    placeholder="nama@email.com atau username">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required
                    class="w-full px-3 py-2 border rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm border-gray-300"
                    placeholder="••••••••">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center text-gray-600">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 mr-2">
                    Ingat Saya
                </label>
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition">
                Masuk ke Sistem
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-gray-200 text-xs text-gray-500 text-center">
            <span class="font-semibold text-gray-600">Akun Demo (Pengembangan):</span><br>
            Admin: <code class="bg-gray-100 px-1 rounded">owner@service.test</code> (pass: <code class="bg-gray-100 px-1 rounded">password</code>)<br>
            Teknisi: <code class="bg-gray-100 px-1 rounded">senior@service.test</code> (pass: <code class="bg-gray-100 px-1 rounded">password</code>)<br>
            Pelanggan: <code class="bg-gray-100 px-1 rounded">pelanggan@service.test</code> (pass: <code class="bg-gray-100 px-1 rounded">password</code>)
        </div>
    </div>
</body>
</html>
