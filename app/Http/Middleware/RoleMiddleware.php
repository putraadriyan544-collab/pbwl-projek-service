<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->guest(route('login'));
        }

        // Cek akun aktif (Bagian 10B: Akun nonaktif tidak bisa akses dan sesinya diakhiri)
        if (! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda telah dinonaktifkan.'], 403);
            }
            return redirect()->route('login')->withErrors(['username' => 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.']);
        }

        // Verifikasi integritas role vs id_jabatan (Bagian 2)
        $roleValid = match ($user->role) {
            'admin' => (int) $user->id_jabatan === 5,
            'teknisi' => in_array((int) $user->id_jabatan, [1, 2, 3], true),
            'pelanggan' => (int) $user->id_jabatan === 4,
            default => false,
        };

        if (! $roleValid) {
            abort(403, 'Akses ditolak: Inkonsistensi role dan jabatan pengguna.');
        }

        // Jika tidak ada role spesifik yang dibatasi, cukup pastikan akun valid
        if (empty($roles)) {
            return $next($request);
        }

        // Periksa apakah role user termasuk dalam daftar role yang diizinkan
        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden: Akses fungsi role lain tidak diizinkan.'], 403);
            }
            abort(403, 'Akses ditolak: Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
