<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\RiwayatAktivitas;
use App\Models\Sparepart;
use App\Models\Struk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DamageReportService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Buat laporan kerusakan di luar diagnosa.
     */
    public function buatLaporan(Struk $struk, Akun $pelapor, array $data): KerusakanDiluarDiagnosa
    {
        $isAssignedTeknisi = $pelapor->isTeknisi() && (int) $struk->id_teknisi === (int) $pelapor->id;
        $isAdmin = $pelapor->isAdmin();

        if (! $isAssignedTeknisi && ! $isAdmin) {
            throw ValidationException::withMessages([
                'role' => 'Hanya teknisi yang ditugaskan atau admin yang dapat membuat laporan kerusakan.',
            ]);
        }

        return DB::transaction(function () use ($struk, $pelapor, $data, $isAdmin) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            $kategori = KategoriKerusakan::findOrFail((int) $data['id_kategori_kerusakan']);

            $idRisiko = ! empty($data['id_risiko']) ? (int) $data['id_risiko'] : null;

            // Persen potongan teknisi (backward compat)
            $persenPotongan = isset($data['persen_potongan'])
                ? (int) $data['persen_potongan']
                : (int) $kategori->persen_potongan;

            $teknisiPenanggungId = ! empty($data['id_teknisi_penanggung'])
                ? (int) $data['id_teknisi_penanggung']
                : ($kategori->penanggung === 'Teknisi' ? $locked->id_teknisi : null);

            $laporan = KerusakanDiluarDiagnosa::create([
                'id_struk'           => $locked->id,
                'id_teknisi'         => $pelapor->id,
                'id_teknisi_penanggung' => $teknisiPenanggungId,
                'deskripsi'          => $data['deskripsi'],
                'foto'               => $data['foto'] ?? null,
                'id_kategori_kerusakan' => $kategori->id,
                'persen_potongan'    => $persenPotongan,
                'id_admin_penentu'   => $isAdmin ? $pelapor->id : null,
                'waktu_ditentukan'   => $isAdmin ? now() : null,
                'id_risiko'          => $idRisiko,
            ]);

            // Tambahkan sparepart jika ada
            if (! empty($data['spareparts']) && is_array($data['spareparts'])) {
                foreach ($data['spareparts'] as $item) {
                    if (empty($item['id_sparepart'])) {
                        continue;
                    }
                    $part   = Sparepart::findOrFail((int) $item['id_sparepart']);
                    $jumlah = max(1, (int) ($item['jumlah'] ?? 1));

                    PenggunaanSparepartDiluarDiagnosa::create([
                        'id_kerusakan_diluar_diagnosa' => $laporan->id,
                        'id_sparepart' => $part->id,
                        'jumlah'       => $jumlah,
                        'harga_beli'   => $part->harga_beli,
                        'harga_jual'   => $part->harga_jual,
                    ]);
                }

                // Jika kategori sudah ditentukan (admin membuat laporan sekaligus),
                // hitung kerugian langsung.
                if ($isAdmin && $laporan->id_admin_penentu) {
                    $this->hitungUlangKerugianLaporan($laporan->fresh('penggunaanSparepart'), $kategori);
                }
            }

            RiwayatAktivitas::create([
                'id_struk'   => $locked->id,
                'id_akun'    => $pelapor->id,
                'aksi'       => 'laporan_kerusakan_luar_diagnosa',
                'nilai_lama' => null,
                'nilai_baru' => [
                    'id_laporan' => $laporan->id,
                    'kategori'   => $kategori->kode,
                    'penanggung' => $kategori->penanggung ?? null,
                    'deskripsi'  => $laporan->deskripsi,
                ],
                'alasan' => "Pembuatan laporan kerusakan kategori {$kategori->kode} ({$kategori->label}).",
                'waktu'  => now(),
            ]);

            return $laporan;
        });
    }

    /**
     * Admin menetapkan atau merevisi kategori kerusakan.
     * Stage I v2: setelah menetapkan kategori, hitung & simpan kerugian per baris sparepart,
     * lalu update agregat di KerusakanDiluarDiagnosa.
     */
    public function tentukanKategoriAdmin(
        KerusakanDiluarDiagnosa $laporan,
        Akun $admin,
        int $kategoriId,
        ?int $persenPotongan = null,
        ?int $teknisiPenanggungId = null
    ): KerusakanDiluarDiagnosa {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak menetapkan kategori kerusakan.']);
        }

        return DB::transaction(function () use ($laporan, $admin, $kategoriId, $persenPotongan, $teknisiPenanggungId) {
            $locked   = KerusakanDiluarDiagnosa::where('id', $laporan->id)->lockForUpdate()->firstOrFail();
            $kategori = KategoriKerusakan::findOrFail($kategoriId);

            $oldKategori = $locked->kategoriKerusakan?->kode;
            $locked->id_kategori_kerusakan  = $kategori->id;
            $locked->persen_potongan        = $persenPotongan !== null ? $persenPotongan : (int) $kategori->persen_potongan;
            $locked->id_teknisi_penanggung  = $teknisiPenanggungId ?? ($kategori->penanggung === 'Teknisi' ? $locked->struk?->id_teknisi : null);
            $locked->id_admin_penentu       = $admin->id;
            $locked->waktu_ditentukan       = now();
            $locked->save();

            // Hitung ulang kerugian per baris sparepart dan agregat laporan
            $locked->load('penggunaanSparepart');
            $this->hitungUlangKerugianLaporan($locked, $kategori);

            RiwayatAktivitas::create([
                'id_struk'   => $locked->id_struk,
                'id_akun'    => $admin->id,
                'aksi'       => 'penetapan_kategori_kerusakan',
                'nilai_lama' => ['kategori' => $oldKategori],
                'nilai_baru' => [
                    'kategori'       => $kategori->kode,
                    'persen_potongan'=> $locked->persen_potongan,
                    'penanggung'     => $kategori->penanggung ?? null,
                ],
                'alasan' => "Admin menetapkan kategori kerusakan ke {$kategori->kode} ({$kategori->label}).",
                'waktu'  => now(),
            ]);

            return $locked;
        });
    }

    /**
     * Hitung kerugian per baris sparepart dan update agregat pada laporan.
     * Kerugian dihitung dari harga_beli (modal).
     * KU: harga jual ditagihkan ke pelanggan, bukan kerugian.
     * CD: 0% kerugian kedua pihak.
     */
    protected function hitungUlangKerugianLaporan(
        KerusakanDiluarDiagnosa $laporan,
        KategoriKerusakan $kategori
    ): void {
        $pTek = (int) ($kategori->persentase_teknisi ?? 0);
        $pLay = (int) ($kategori->persentase_layanan ?? 0);
        $isKU = $kategori->kode === 'KU';
        $isCD = $kategori->kode === 'CD';

        $totalKerugianTeknisi = 0;
        $totalKerugianLayanan = 0;
        $totalTagihanKU       = 0;

        foreach ($laporan->penggunaanSparepart as $item) {
            $modal  = (int) $item->harga_beli * (int) $item->jumlah;
            $tagJual = (int) $item->harga_jual * (int) $item->jumlah;

            if ($isCD) {
                // CD: tidak ada kerugian ke siapapun
                $kerTek = 0;
                $kerLay = 0;
            } elseif ($isKU) {
                // KU: harga jual ditagihkan ke pelanggan, bukan kerugian sistem
                $kerTek = 0;
                $kerLay = 0;
                $totalTagihanKU += $tagJual;
            } else {
                $kerTek = (int) round($modal * $pTek / 100);
                $kerLay = (int) round($modal * $pLay / 100);
            }

            $totalKerugianTeknisi += $kerTek;
            $totalKerugianLayanan += $kerLay;

            // Simpan snapshot persentase & kerugian per baris (kolom baru v2)
            $updateData = [];
            if (array_key_exists('persen_teknisi_snap', $item->getFillable())) {
                $updateData['persen_teknisi_snap']       = $pTek;
                $updateData['persen_layanan_snap']       = $pLay;
                $updateData['nominal_kerugian_teknisi']  = $kerTek;
                $updateData['nominal_kerugian_layanan']  = $kerLay;
                $updateData['status_keputusan']          = 'diputuskan';
            }
            if (! empty($updateData)) {
                $item->update($updateData);
            }
        }

        // Update agregat pada laporan
        $updateLaporan = [
            'kerugian_teknisi'    => $totalKerugianTeknisi,
            'kerugian_layanan'    => $totalKerugianLayanan,
        ];
        if (array_key_exists('tagihan_sparepart_ku', $laporan->getFillable())) {
            $updateLaporan['tagihan_sparepart_ku'] = $totalTagihanKU;
        }
        $laporan->update($updateLaporan);
    }

    /**
     * Hapus laporan kerusakan (Soft Delete, Admin Only).
     */
    public function hapusLaporan(KerusakanDiluarDiagnosa $laporan, Akun $admin, string $alasan): void
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak menghapus laporan kerusakan.']);
        }

        if (empty(trim($alasan))) {
            throw ValidationException::withMessages(['alasan' => 'Alasan penghapusan laporan kerusakan wajib diisi.']);
        }

        DB::transaction(function () use ($laporan, $admin, $alasan) {
            $locked = KerusakanDiluarDiagnosa::where('id', $laporan->id)->lockForUpdate()->firstOrFail();

            // Cek apakah ada sparepart yang sudah dikeluarkan dan belum dikembalikan
            $hasIssuedParts = $locked->penggunaanSparepart()
                ->whereNotNull('waktu_dikeluarkan')
                ->whereNull('waktu_dikembalikan')
                ->exists();

            if ($hasIssuedParts) {
                throw ValidationException::withMessages([
                    'sparepart' => 'Laporan tidak dapat dihapus karena sparepart yang digunakan belum dikembalikan ke stok.',
                ]);
            }

            $locked->dihapus_oleh = $admin->id;
            $locked->alasan_hapus = $alasan;
            $locked->save();
            $locked->delete();

            RiwayatAktivitas::create([
                'id_struk'   => $locked->id_struk,
                'id_akun'    => $admin->id,
                'aksi'       => 'hapus_laporan_kerusakan',
                'nilai_lama' => ['id_laporan' => $locked->id, 'deskripsi' => $locked->deskripsi],
                'nilai_baru' => null,
                'alasan'     => $alasan,
                'waktu'      => now(),
            ]);
        });
    }
}
