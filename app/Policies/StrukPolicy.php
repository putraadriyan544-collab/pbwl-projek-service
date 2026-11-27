<?php

namespace App\Policies;

use App\Models\Akun;
use App\Models\Struk;

class StrukPolicy
{
    /**
     * Determine whether the user can view any receipts.
     */
    public function viewAny(Akun $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the specific receipt.
     * Pencegahan IDOR / BOLA (Bagian 2 & Modul 6):
     * - Struk terhapus: hanya admin
     * - Admin: semua struk
     * - Teknisi: hanya struk yang ditugaskan kepadanya
     * - Pelanggan: hanya struk miliknya
     */
    public function view(Akun $user, Struk $struk): bool
    {
        if ($struk->trashed()) {
            return $user->isAdmin();
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeknisi()) {
            return (int) $struk->id_teknisi === (int) $user->id;
        }

        if ($user->isPelanggan()) {
            return (int) $struk->id_pelanggan === (int) $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create receipts.
     */
    public function create(Akun $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the receipt.
     */
    public function update(Akun $user, Struk $struk): bool
    {
        if ($struk->trashed()) {
            return false;
        }

        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the receipt.
     */
    public function delete(Akun $user, Struk $struk): bool
    {
        return $user->isAdmin() && ! $struk->trashed();
    }

    /**
     * Hak akses pengisian diagnosa (Hanya teknisi yang ditugaskan).
     */
    public function diagnosa(Akun $user, Struk $struk): bool
    {
        if ($struk->trashed()) {
            return false;
        }

        return $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;
    }

    /**
     * Hak akses persetujuan (Pelanggan pemilik atau Admin mewakili).
     */
    public function persetujuan(Akun $user, Struk $struk): bool
    {
        if ($struk->trashed()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPelanggan() && (int) $struk->id_pelanggan === (int) $user->id;
    }
}
