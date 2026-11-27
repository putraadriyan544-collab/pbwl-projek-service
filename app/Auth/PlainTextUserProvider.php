<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use RuntimeException;

class PlainTextUserProvider extends EloquentUserProvider
{
    /**
     * Validate a user against the given credentials.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @return bool
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        // Cegah penggunaan password teks biasa di luar environment local dan testing
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Mode password teks biasa dilarang pada environment non-local/testing! Wajib menggunakan hashing.');
        }

        // Akun nonaktif tidak boleh login
        if (isset($user->aktif) && ! $user->aktif) {
            return false;
        }

        $plain = $credentials['password'] ?? null;

        if ($plain === null) {
            return false;
        }

        // TODO: wajib hash sebelum production
        return hash_equals((string) $user->getAuthPassword(), (string) $plain);
    }
}
