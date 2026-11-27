<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Diagnosa;
use App\Models\DiagnosaTambahan;
use App\Models\Persetujuan;
use App\Models\RiwayatAktivitas;
use App\Models\RisikoUnit;
use App\Models\Sparepart;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiagnosaService
{
    public function __construct(
        protected WorkflowService $workflowService
    ) {}

    /**
     * Simpan diagnosa primer teknisi (Bagian 6).
     */
    public function simpanDiagnosaPrimer(Struk $struk, Akun $teknisi, array $data): Diagnosa
    {
        if (! $teknisi->isAdmin() && ((int) $struk->id_teknisi !== (int) $teknisi->id)) {
            throw ValidationException::withMessages([
                'teknisi' => 'Hanya teknisi yang ditugaskan yang dapat mengisi diagnosa.',
            ]);
        }

        return DB::transaction(function () use ($struk, $teknisi, $data) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            // Jika masih di penerimaan, pindahkan ke tahap diagnosa
            if ($locked->tahapan === 'penerimaan') {
                $locked->tahapan = 'diagnosa';
                $locked->save();
            }

            // Simpan / update diagnosa primer
            $diagnosa = Diagnosa::updateOrCreate(
                ['id_struk' => $locked->id],
                [
                    'id_teknisi' => $teknisi->id,
                    'hasil_diagnosa' => $data['hasil_diagnosa'],
                    'catatan_kondisi' => $data['catatan_kondisi'] ?? null,
                    'tanggal_diagnosa' => now(),
                ]
            );

            // Simpan usulan kerumitan
            if (! empty($data['id_kerumitan_usulan'])) {
                $locked->id_kerumitan_usulan = (int) $data['id_kerumitan_usulan'];
                // Jika jenis service berat dan belum ada kerumitan definitif, gunakan tarif usulan untuk estimasi
                if (! $locked->id_kerumitan) {
                    $kerumitan = TingkatKerumitan::find($data['id_kerumitan_usulan']);
                    if ($kerumitan) {
                        $locked->tarif = $kerumitan->tarif;
                        $locked->persentase_jasa = $kerumitan->persentase_jasa;
                    }
                }
            }
            $locked->save();

            // Simpan estimasi sparepart jika ada
            if (! empty($data['spareparts']) && is_array($data['spareparts'])) {
                foreach ($data['spareparts'] as $item) {
                    if (empty($item['id_sparepart'])) {
                        continue;
                    }
                    $part = Sparepart::findOrFail((int) $item['id_sparepart']);
                    $jumlah = max(1, (int) ($item['jumlah'] ?? 1));

                    SparepartDiagnosa::create([
                        'id_struk' => $locked->id,
                        'id_sparepart' => $part->id,
                        'jumlah' => $jumlah,
                        'harga_beli' => $part->harga_beli,
                        'harga_jual' => $part->harga_jual,
                    ]);
                }
            }

            // Simpan risiko unit (KU) jika ada
            if (! empty($data['risiko_unit']) && is_array($data['risiko_unit'])) {
                foreach ($data['risiko_unit'] as $ku) {
                    if (empty($ku['bagian']) || empty($ku['id_sparepart'])) {
                        continue;
                    }
                    $part = Sparepart::findOrFail((int) $ku['id_sparepart']);
                    $jumlah = max(1, (int) ($ku['jumlah'] ?? 1));

                    RisikoUnit::create([
                        'id_struk' => $locked->id,
                        'bagian' => $ku['bagian'],
                        'keterangan_risiko' => $ku['keterangan_risiko'] ?? '',
                        'id_sparepart' => $part->id,
                        'jumlah' => $jumlah,
                        'harga_beli' => $part->harga_beli,
                        'harga_jual' => $part->harga_jual,
                    ]);
                }
            }

            // Hitung total estimasi
            $totalJasa = (int) $locked->tarif;
            $totalSparepartNonKu = (int) $locked->sparepartDiagnosa()->sum(DB::raw('harga_jual * jumlah'));
            $totalKu = (int) $locked->risikoUnit()->sum(DB::raw('harga_jual * jumlah'));

            $estimasiTanpaKu = $totalJasa + $totalSparepartNonKu;
            $estimasiDenganKu = $estimasiTanpaKu + $totalKu;

            // Jika service berat, buat pengajuan persetujuan versi 1 & ubah tahapan
            if ($locked->jenis_service === 'berat') {
                $persetujuan = Persetujuan::updateOrCreate(
                    [
                        'id_struk' => $locked->id,
                        'versi' => 1,
                    ],
                    [
                        'status_pengajuan' => 'aktif',
                        'keputusan' => 'menunggu',
                        'cara' => 'pelanggan',
                        'estimasi_tanpa_ku' => $estimasiTanpaKu,
                        'estimasi_dengan_ku' => $estimasiDenganKu,
                        'snapshot_estimasi' => [
                            'tarif_jasa' => $totalJasa,
                            'sparepart_non_ku' => $totalSparepartNonKu,
                            'risiko_ku' => $totalKu,
                            'estimasi_tanpa_ku' => $estimasiTanpaKu,
                            'estimasi_dengan_ku' => $estimasiDenganKu,
                        ],
                    ]
                );

                // Tautkan sparepart_diagnosa dan risiko_unit ke persetujuan versi 1
                $locked->sparepartDiagnosa()->whereNull('id_persetujuan')->update(['id_persetujuan' => $persetujuan->id]);
                $locked->risikoUnit()->whereNull('id_persetujuan')->update(['id_persetujuan' => $persetujuan->id]);

                // Transisi ke menunggu_persetujuan
                $this->workflowService->transisiTahapan($locked, 'menunggu_persetujuan', $teknisi, 'Diagnosa primer selesai, menunggu persetujuan pelanggan.');
            }

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $teknisi->id,
                'aksi' => 'pengisian_diagnosa_primer',
                'nilai_lama' => null,
                'nilai_baru' => ['hasil_diagnosa' => $diagnosa->hasil_diagnosa],
                'alasan' => 'Teknisi menyelesaikan diagnosa primer.',
                'waktu' => now(),
            ]);

            return $diagnosa;
        });
    }

    /**
     * Simpan diagnosa tambahan saat perbaikan atau QC (Bagian 6 & Test C).
     */
    public function simpanDiagnosaTambahan(Struk $struk, Akun $teknisi, array $data): DiagnosaTambahan
    {
        if (! $teknisi->isAdmin() && ((int) $struk->id_teknisi !== (int) $teknisi->id)) {
            throw ValidationException::withMessages([
                'teknisi' => 'Hanya teknisi yang ditugaskan yang dapat membuat diagnosa tambahan.',
            ]);
        }

        return DB::transaction(function () use ($struk, $teknisi, $data) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->tahapan, ['perbaikan', 'quality_control'], true)) {
                throw ValidationException::withMessages([
                    'tahapan' => 'Diagnosa tambahan hanya dapat diajukan pada tahap perbaikan atau quality control.',
                ]);
            }

            // Cari versi persetujuan terakhir
            $latestPersetujuan = $locked->persetujuan()->latest('versi')->first();
            $nextVersi = $latestPersetujuan ? $latestPersetujuan->versi + 1 : 1;

            // Arsipkan persetujuan aktif sebelumnya
            if ($latestPersetujuan && $latestPersetujuan->status_pengajuan === 'aktif') {
                $latestPersetujuan->status_pengajuan = 'digantikan';
                $latestPersetujuan->save();
            }

            // Buat diagnosa tambahan
            $diagTambahan = DiagnosaTambahan::create([
                'id_struk' => $locked->id,
                'id_teknisi' => $teknisi->id,
                'temuan' => $data['temuan'],
                'foto' => $data['foto'] ?? null,
                'id_kerumitan_usulan' => $data['id_kerumitan_usulan'] ?? null,
                'status' => 'dikirim',
                'waktu' => now(),
            ]);

            // Jika ada sparepart tambahan
            if (! empty($data['spareparts']) && is_array($data['spareparts'])) {
                foreach ($data['spareparts'] as $item) {
                    if (empty($item['id_sparepart'])) {
                        continue;
                    }
                    $part = Sparepart::findOrFail((int) $item['id_sparepart']);
                    $jumlah = max(1, (int) ($item['jumlah'] ?? 1));

                    SparepartDiagnosa::create([
                        'id_struk' => $locked->id,
                        'id_sparepart' => $part->id,
                        'jumlah' => $jumlah,
                        'harga_beli' => $part->harga_beli,
                        'harga_jual' => $part->harga_jual,
                        'id_diagnosa_tambahan' => $diagTambahan->id,
                    ]);
                }
            }

            // Hitung ulang estimasi baru
            $totalJasa = (int) $locked->tarif;
            $totalSparepartNonKu = (int) $locked->sparepartDiagnosa()->sum(DB::raw('harga_jual * jumlah'));
            $totalKu = (int) $locked->risikoUnit()->sum(DB::raw('harga_jual * jumlah'));

            $estimasiTanpaKu = $totalJasa + $totalSparepartNonKu;
            $estimasiDenganKu = $estimasiTanpaKu + $totalKu;

            // Buat pengajuan persetujuan versi berikutnya
            $newPersetujuan = Persetujuan::create([
                'id_struk' => $locked->id,
                'versi' => $nextVersi,
                'status_pengajuan' => 'aktif',
                'keputusan' => 'menunggu',
                'cara' => 'pelanggan',
                'estimasi_tanpa_ku' => $estimasiTanpaKu,
                'estimasi_dengan_ku' => $estimasiDenganKu,
                'snapshot_estimasi' => [
                    'versi' => $nextVersi,
                    'alasan_revisi' => $data['temuan'],
                    'tarif_jasa' => $totalJasa,
                    'sparepart_non_ku' => $totalSparepartNonKu,
                    'risiko_ku' => $totalKu,
                    'estimasi_tanpa_ku' => $estimasiTanpaKu,
                    'estimasi_dengan_ku' => $estimasiDenganKu,
                ],
            ]);

            $diagTambahan->id_persetujuan = $newPersetujuan->id;
            $diagTambahan->save();

            // Mundurkan tahapan ke menunggu_persetujuan
            $this->workflowService->transisiTahapan(
                $locked,
                'menunggu_persetujuan',
                $teknisi,
                "Diagnosa tambahan diajukan: {$data['temuan']}. Tahapan kembali menunggu persetujuan (Versi {$nextVersi})."
            );

            return $diagTambahan;
        });
    }

    /**
     * Admin menetapkan tingkat kerumitan definitif (Bagian 9).
     */
    public function tetapkanKerumitanDefinitif(Struk $struk, Akun $admin, int $idKerumitan): Struk
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages(['role' => 'Hanya admin yang berhak menetapkan tingkat kerumitan definitif.']);
        }

        return DB::transaction(function () use ($struk, $admin, $idKerumitan) {
            $locked = Struk::where('id', $struk->id)->lockForUpdate()->firstOrFail();
            $kerumitan = TingkatKerumitan::findOrFail($idKerumitan);

            $oldKerumitan = $locked->id_kerumitan;
            $locked->id_kerumitan = $kerumitan->id;
            $locked->tarif = $kerumitan->tarif;
            $locked->persentase_jasa = $kerumitan->persentase_jasa;
            $locked->save();

            // Hitung ulang estimasi pada persetujuan aktif jika masih dalam proses persetujuan
            $persetujuanAktif = $locked->persetujuan()->where('status_pengajuan', 'aktif')->latest('versi')->first();
            if ($persetujuanAktif && $persetujuanAktif->keputusan === 'menunggu') {
                $totalSparepartNonKu = (int) $locked->sparepartDiagnosa()->sum(DB::raw('harga_jual * jumlah'));
                $totalKu = (int) $locked->risikoUnit()->sum(DB::raw('harga_jual * jumlah'));

                $persetujuanAktif->estimasi_tanpa_ku = $kerumitan->tarif + $totalSparepartNonKu;
                $persetujuanAktif->estimasi_dengan_ku = $persetujuanAktif->estimasi_tanpa_ku + $totalKu;
                $persetujuanAktif->save();
            }

            RiwayatAktivitas::create([
                'id_struk' => $locked->id,
                'id_akun' => $admin->id,
                'aksi' => 'penetapan_kerumitan',
                'nilai_lama' => ['id_kerumitan' => $oldKerumitan],
                'nilai_baru' => [
                    'id_kerumitan' => $kerumitan->id,
                    'nama' => $kerumitan->nama,
                    'tarif' => $kerumitan->tarif,
                ],
                'alasan' => "Admin menetapkan tingkat kerumitan: {$kerumitan->nama}.",
                'waktu' => now(),
            ]);

            return $locked;
        });
    }
}
