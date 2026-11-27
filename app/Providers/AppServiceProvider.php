<?php

namespace App\Providers;

use App\Auth\PlainTextUserProvider;
use App\Models\Akun;
use App\Models\Struk;
use App\Policies\AkunPolicy;
use App\Policies\StrukPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mass assignment protection (Bagian 13B)
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Custom User Provider untuk plain-text password selama dev/testing (Bagian 12)
        Auth::provider('plain_text', function ($app, array $config) {
            return new PlainTextUserProvider($app['hash'], $config['model']);
        });

        // Register Policies
        Gate::policy(Akun::class, AkunPolicy::class);
        Gate::policy(Struk::class, StrukPolicy::class);

        // Register Gates untuk Hak Akses Fungsi (Modul 6 / Anti-BFLA)
        Gate::define('kelola-akun', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('kelola-struk', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('kelola-sparepart', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('tentukan-golongan', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('catat-pembayaran', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('penyesuaian-tagihan', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('lihat-laporan', fn (Akun $user): bool => $user->isAdmin());
        Gate::define('lihat-pendapatan-teknisi', fn (Akun $user): bool => $user->isAdmin() || $user->isTeknisi());
        Gate::define('kerjakan-struk', fn (Akun $user): bool => $user->isTeknisi());
    }
}
