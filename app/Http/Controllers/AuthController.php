<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Services\AkunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected AkunService $akunService
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = Str::transliterate(Str::lower($request->input('username')).'|'.$request->ip());

        // Modul 6: Throttling percobaan login berlebihan (5x per menit)
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withInput($request->only('username'))->withErrors([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = $request->only('username', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Username atau password yang dimasukkan salah, atau akun Anda dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // Regenerasi session saat login untuk mencegah session fixation (Modul 6)
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->wajib_ganti_password) {
            return redirect()->route('password.ganti')
                ->with('warning', 'Ini adalah login pertama Anda atau password Anda telah direset. Silakan buat password baru.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', "Selamat datang kembali, {$user->nama_pengguna}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        // Invalidasi session dan token CSRF saat logout (Modul 6)
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }

    public function showGantiPassword(): View
    {
        return view('auth.ganti-password');
    }

    public function updateGantiPassword(GantiPasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $this->akunService->changePassword(
            $user,
            $request->input('password_lama'),
            $request->input('password_baru')
        );

        return redirect()->route('dashboard')
            ->with('success', 'Password Anda berhasil diperbarui.');
    }
}
