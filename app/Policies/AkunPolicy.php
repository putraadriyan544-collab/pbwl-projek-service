<?php

namespace App\Policies;

use App\Models\Akun;
use App\Models\Struk;

class AkunPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Akun $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Akun $user, Akun $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(Akun $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(Akun $user, Akun $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    /**
     * Determine whether the user can delete or deactivate the model.
     */
    public function delete(Akun $user, Akun $target): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        // Admin tidak bisa menghapus atau menonaktifkan dirinya sendiri (Bagian 10B)
        if ($user->id === $target->id) {
            return false;
        }

        // Admin aktif terakhir tidak bisa dinonaktifkan atau dihapus (Bagian 10B)
        if ($target->isAdmin() && $target->aktif) {
            $activeAdminCount = Akun::where('role', 'admin')->where('aktif', true)->count();
            if ($activeAdminCount <= 1) {
                return false;
            }
        }

        // Teknisi atau pelanggan dengan struk belum ditutup tidak bisa dinonaktifkan (Bagian 10B)
        $hasActiveStruk = Struk::where(function ($query) use ($target) {
            $query->where('id_teknisi', $target->id)
                ->orWhere('id_pelanggan', $target->id);
        })->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])->exists();

        if ($hasActiveStruk) {
            return false;
        }

        return true;
    }
}
