<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckWajibGantiPassword
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->wajib_ganti_password) {
            $allowedRoutes = [
                'password.ganti',
                'password.ganti.update',
                'logout',
            ];

            $currentRoute = $request->route() ? $request->route()->getName() : null;

            if (! in_array($currentRoute, $allowedRoutes, true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Akun wajib ganti password sebelum mengakses layanan.',
                    ], 403);
                }

                return redirect()->route('password.ganti')
                    ->with('warning', 'Demi keamanan, Anda wajib mengganti password saat login pertama atau setelah reset.');
            }
        }

        return $next($request);
    }
}
