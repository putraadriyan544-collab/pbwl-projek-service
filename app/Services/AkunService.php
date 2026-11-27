<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KomunikasiPelanggan;
use App\Models\MutasiStok;
use App\Models\Pembayaran;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AkunService
{
    /**
     * Buat akun baru dengan validasi integritas role dan jabatan.
     */
    public function createAkun(array $data): Akun
    {
        $role = $data['role'];

        // Jabatan wajib cocok dengan role (Bagian 2)
        $idJabatan = match ($role) {
            'admin' => 5,
            'pelanggan' => 4,
            'teknisi' => isset($data['id_jabatan']) && in_array((int) $data['id_jabatan'], [1, 2, 3], true)
                ? (int) $data['id_jabatan']
                : 1, // Default Junior
            default => throw ValidationException::withMessages(['role' => 'Role tidak valid']),
        };

        return Akun::create([
            'username' => $data['username'],
            'nomor_telepon' => $data['nomor_telepon'],
            // TODO: wajib hash sebelum production
            'password' => $data['password'],
            'wajib_ganti_password' => $data['wajib_ganti_password'] ?? false,
            'nama_pengguna' => $data['nama_pengguna'],
            'role' => $role,
            'id_jabatan' => $idJabatan,
            'aktif' => $data['aktif'] ?? true,
        ]);
    }

    /**
     * Update akun dengan pengamanan data sensitif.
     */
    public function updateAkun(Akun $akun, array $data): Akun
    {
        return DB::transaction(function () use ($akun, $data) {
            $locked = Akun::where('id', $akun->id)->lockForUpdate()->firstOrFail();

            $updateData = [
                'nama_pengguna' => $data['nama_pengguna'] ?? $locked->nama_pengguna,
                'nomor_telepon' => $data['nomor_telepon'] ?? $locked->nomor_telepon,
            ];

            if (isset($data['username']) && $data['username'] !== $locked->username) {
                $updateData['username'] = $data['username'];
            }

            // Jika ada perubahan password dari form edit
            if (! empty($data['password'])) {
                // TODO: wajib hash sebelum production
                $updateData['password'] = $data['password'];
            }

            // Jika role diubah oleh admin
            if (isset($data['role']) && $data['role'] !== $locked->role) {
                $updateData['role'] = $data['role'];
                $updateData['id_jabatan'] = match ($data['role']) {
                    'admin' => 5,
                    'pelanggan' => 4,
                    'teknisi' => isset($data['id_jabatan']) && in_array((int) $data['id_jabatan'], [1, 2, 3], true)
                        ? (int) $data['id_jabatan']
                        : 1,
                    default => $locked->id_jabatan,
                };
            } elseif ($locked->role === 'teknisi' && isset($data['id_jabatan'])) {
                if (in_array((int) $data['id_jabatan'], [1, 2, 3], true)) {
                    $updateData['id_jabatan'] = (int) $data['id_jabatan'];
                }
            }

            $locked->update($updateData);

            return $locked->fresh();
        });
    }

    /**
     * Hapus atau nonaktifkan akun sesuai aturan Bagian 10B:
     * - Hard delete hanya jika belum pernah terhubung ke data apa pun; selain itu dinonaktifkan.
     * - Akun nonaktif tidak bisa login dan sesinya diakhiri.
     * - Username tidak dipakai ulang.
     * - Admin tidak bisa menghapus/menonaktifkan dirinya sendiri atau admin aktif terakhir.
     * - Teknisi atau pelanggan dengan struk belum ditutup tidak bisa dinonaktifkan (teknisi dipindahkan dulu).
     */
    public function deleteOrDeactivate(Akun $actor, Akun $target, ?string $alasan = null): array
    {
        return DB::transaction(function () use ($actor, $target, $alasan) {
            $lockedTarget = Akun::where('id', $target->id)->lockForUpdate()->firstOrFail();

            // Cegah admin menghapus atau menonaktifkan dirinya sendiri
            if ($actor->id === $lockedTarget->id) {
                throw ValidationException::withMessages([
                    'akun' => 'Anda tidak dapat menghapus atau menonaktifkan akun Anda sendiri.',
                ]);
            }

            // Cegah menonaktifkan admin aktif terakhir
            if ($lockedTarget->isAdmin() && $lockedTarget->aktif) {
                $activeAdminCount = Akun::where('role', 'admin')->where('aktif', true)->count();
                if ($activeAdminCount <= 1) {
                    throw ValidationException::withMessages([
                        'akun' => 'Tidak dapat menonaktifkan atau menghapus admin aktif terakhir.',
                    ]);
                }
            }

            // Cegah jika ada struk yang belum ditutup
            $hasActiveStruk = Struk::where(function ($query) use ($lockedTarget) {
                $query->where('id_teknisi', $lockedTarget->id)
                    ->orWhere('id_pelanggan', $lockedTarget->id);
            })->whereNotIn('tahapan', ['selesai', 'dibatalkan', 'tidak_dapat_diperbaiki'])->exists();

            if ($hasActiveStruk) {
                $roleLabel = $lockedTarget->role === 'teknisi' ? 'Teknisi' : 'Pelanggan';
                throw ValidationException::withMessages([
                    'akun' => "{$roleLabel} ini masih memiliki struk service yang belum selesai. Pindahkan teknisi atau selesaikan struk terlebih dahulu.",
                ]);
            }

            // Cek apakah akun pernah terhubung ke data apa pun
            $hasRelations = Struk::where('id_pelanggan', $lockedTarget->id)
                ->orWhere('id_teknisi', $lockedTarget->id)
                ->orWhere('id_admin', $lockedTarget->id)
                ->exists()
                || MutasiStok::where('id_akun', $lockedTarget->id)->exists()
                || Pembayaran::where('id_admin', $lockedTarget->id)->exists()
                || KomunikasiPelanggan::where('id_admin', $lockedTarget->id)->exists();

            if ($hasRelations) {
                // Nonaktifkan akun (Soft deactivation)
                $lockedTarget->update(['aktif' => false]);

                return [
                    'action' => 'deactivated',
                    'message' => "Akun {$lockedTarget->nama_pengguna} memiliki riwayat transaksi, sehingga dinonaktifkan (tidak dapat login kembali).",
                ];
            }

            // Jika benar-benar bersih tanpa riwayat, hard delete
            $nama = $lockedTarget->nama_pengguna;
            $lockedTarget->delete();

            return [
                'action' => 'deleted',
                'message' => "Akun {$nama} belum pernah memiliki riwayat dan berhasil dihapus secara permanen.",
            ];
        });
    }

    /**
     * Ganti password oleh user sendiri.
     */
    public function changePassword(Akun $user, string $oldPassword, string $newPassword): void
    {
        // TODO: wajib hash sebelum production
        if (! hash_equals((string) $user->password, (string) $oldPassword)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => $newPassword,
            'wajib_ganti_password' => false,
        ]);
    }
}
