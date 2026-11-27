<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use RuntimeException;

class PlainTextUserProvider extends EloquentUserProvider
{
    /**
     * Validate a user against the given credentials.
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        // Cegah penggunaan password teks biasa di luar environment local dan testing (Bagian 12)
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Mode password teks biasa dilarang pada environment non-local/testing! Wajib menggunakan hashing.');
        }

        // Akun nonaktif tidak boleh login (Bagian 10B)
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

    /**
     * Cegah rehash otomatis saat login yang mengubah password di database (Bagian 12).
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        // Sengaja dikosongkan agar password teks biasa tidak di-rehash ke hash bcrypt
    }
}
