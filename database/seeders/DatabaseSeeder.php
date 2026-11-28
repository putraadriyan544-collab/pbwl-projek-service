<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\Jabatan;
use App\Models\KategoriKerusakan;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\Sparepart;
use App\Models\TingkatKerumitan;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Jabatan (5 jabatan)
        $jabatanData = [
            [
                'id' => 1,
                'nama_jabatan' => 'Junior',
                'deskripsi' => 'Software dan perawatan ringan (instal ulang OS, flashing HP, reset printer, bersihkan debu). Belum boleh membongkar unit berisiko.',
            ],
            [
                'id' => 2,
                'nama_jabatan' => 'Senior',
                'deskripsi' => 'Tugas Junior, ditambah penggantian hardware (LCD HP, baterai/keyboard laptop, mekanik/roller printer).',
            ],
            [
                'id' => 3,
                'nama_jabatan' => 'Master',
                'deskripsi' => 'Semua tugas, termasuk perbaikan tingkat board/mesin.',
            ],
            [
                'id' => 4,
                'nama_jabatan' => 'Pelanggan Biasa',
                'deskripsi' => 'Pelanggan layanan service.',
            ],
            [
                'id' => 5,
                'nama_jabatan' => 'Owner',
                'deskripsi' => 'Pemilik toko dan administrator sistem.',
            ],
        ];

        foreach ($jabatanData as $j) {
            Jabatan::updateOrCreate(['id' => $j['id']], $j);
        }

        // 2. Tingkat Kerumitan (3 tingkat)
        $kerumitanData = [
            [
                'id' => 1,
                'nama' => 'Ringan',
                'tarif' => 35000,
                'persentase_jasa' => 20,
            ],
            [
                'id' => 2,
                'nama' => 'Sedang',
                'tarif' => 60000,
                'persentase_jasa' => 35,
            ],
            [
                'id' => 3,
                'nama' => 'Berat',
                'tarif' => 150000,
                'persentase_jasa' => 50,
            ],
        ];

        foreach ($kerumitanData as $k) {
            TingkatKerumitan::updateOrCreate(['id' => $k['id']], $k);
        }

        // 3. Kategori Kerusakan (5 kategori) — algoritma v2: dua kolom persentase
        $kategoriData = [
            [
                'kode' => 'CD',
                'label' => 'Cacat sparepart',
                'deskripsi' => 'Cacat sparepart dari pabrik/distributor.',
                'penanggung' => 'Toko',
                'tampil_pelanggan' => false,
                'ditagihkan' => false,
                'persen_potongan' => 0,       // lama (kompatibilitas)
                'persentase_teknisi' => 0,     // baru
                'persentase_layanan' => 0,     // baru
            ],
            [
                'kode' => 'KK',
                'label' => 'Kecelakaan kerja, SOP sudah diikuti',
                'deskripsi' => 'Kecelakaan kerja saat SOP sudah diikuti.',
                'penanggung' => 'Toko',
                'tampil_pelanggan' => false,
                'ditagihkan' => false,
                'persen_potongan' => 0,
                'persentase_teknisi' => 0,     // layanan tanggung semua
                'persentase_layanan' => 100,
            ],
            [
                'kode' => 'KU',
                'label' => 'Kondisi unit sudah berisiko',
                'deskripsi' => 'Kondisi unit memang sudah rapuh atau berisiko sejak awal dan telah disetujui pelanggan.',
                'penanggung' => 'Pelanggan',
                'tampil_pelanggan' => true,
                'ditagihkan' => true,          // harga JUAL ditagihkan ke pelanggan
                'persen_potongan' => 0,
                'persentase_teknisi' => 0,     // bukan kerugian siapa pun
                'persentase_layanan' => 0,
            ],
            [
                'kode' => 'KR',
                'label' => 'Kelalaian ringan',
                'deskripsi' => 'Kelalaian teknisi kategori ringan.',
                'penanggung' => 'Teknisi',
                'tampil_pelanggan' => false,
                'ditagihkan' => false,
                'persen_potongan' => 25,
                'persentase_teknisi' => 25,
                'persentase_layanan' => 75,
            ],
            [
                'kode' => 'KB',
                'label' => 'Kelalaian berat / abai SOP / berulang',
                'deskripsi' => 'Kelalaian teknisi berat, abai SOP, atau berulang.',
                'penanggung' => 'Teknisi',
                'tampil_pelanggan' => false,
                'ditagihkan' => false,
                'persen_potongan' => 50,
                'persentase_teknisi' => 50,
                'persentase_layanan' => 50,
            ],
        ];

        foreach ($kategoriData as $kat) {
            KategoriKerusakan::updateOrCreate(['kode' => $kat['kode']], $kat);
        }

        // 4. Pengaturan Default
        Pengaturan::updateOrCreate(
            ['id' => 1],
            [
                'persen_biaya_diagnosa' => 3,
                'diagnosa_bagian_teknisi' => 70,
                'diagnosa_bagian_toko' => 30,
                'jasa_bagian_teknisi' => 70,
                'jasa_bagian_toko' => 30,
                'ketentuan_pengambilan' => 'Unit yang telah selesai diservice wajib diambil oleh pelanggan sesuai kesepakatan. Toko menyimpan dan merawat unit pelanggan dengan aman selama masa tunggu penyerahan.',
            ]
        );

        // 5. Akun Contoh Tiap Role
        // TODO: wajib hash sebelum production
        $owner = Akun::updateOrCreate(
            ['username' => 'owner@service.test'],
            [
                'nomor_telepon' => '081234567890',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Owner Toko',
                'role' => 'admin',
                'id_jabatan' => 5,
                'aktif' => true,
            ]
        );

        $junior = Akun::updateOrCreate(
            ['username' => 'junior@service.test'],
            [
                'nomor_telepon' => '081234567891',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Teknisi Junior (Andi)',
                'role' => 'teknisi',
                'id_jabatan' => 1,
                'aktif' => true,
            ]
        );

        $senior = Akun::updateOrCreate(
            ['username' => 'senior@service.test'],
            [
                'nomor_telepon' => '081234567892',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Teknisi Senior (Budi)',
                'role' => 'teknisi',
                'id_jabatan' => 2,
                'aktif' => true,
            ]
        );

        $master = Akun::updateOrCreate(
            ['username' => 'master@service.test'],
            [
                'nomor_telepon' => '081234567893',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Teknisi Master (Candra)',
                'role' => 'teknisi',
                'id_jabatan' => 3,
                'aktif' => true,
            ]
        );

        $pelanggan1 = Akun::updateOrCreate(
            ['username' => 'pelanggan@service.test'],
            [
                'nomor_telepon' => '081234567894',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Bu Fida',
                'role' => 'pelanggan',
                'id_jabatan' => 4,
                'aktif' => true,
            ]
        );

        $pelanggan2 = Akun::updateOrCreate(
            ['username' => 'pelanggan2@service.test'],
            [
                'nomor_telepon' => '081234567895',
                'password' => 'password',
                'wajib_ganti_password' => false,
                'nama_pengguna' => 'Pak Ahmad',
                'role' => 'pelanggan',
                'id_jabatan' => 4,
                'aktif' => true,
            ]
        );

        // 6. Sparepart Contoh
        $sparepartItems = [
            [
                'nama_sparepart' => 'LCD Samsung A20',
                'harga_beli' => 250000,
                'harga_jual' => 320000,
                'stok' => 4,
            ],
            [
                'nama_sparepart' => 'Baterai Samsung A20',
                'harga_beli' => 200000,
                'harga_jual' => 260000,
                'stok' => 2,
            ],
            [
                'nama_sparepart' => 'Kamera Samsung A20',
                'harga_beli' => 100000,
                'harga_jual' => 100000,
                'stok' => 5,
            ],
            [
                'nama_sparepart' => 'Sparepart Test 200k',
                'harga_beli' => 150000,
                'harga_jual' => 200000,
                'stok' => 10,
            ],
        ];

        foreach ($sparepartItems as $item) {
            $sp = Sparepart::updateOrCreate(
                ['nama_sparepart' => $item['nama_sparepart']],
                [
                    'harga_beli' => $item['harga_beli'],
                    'harga_jual' => $item['harga_jual'],
                    'stok' => $item['stok'],
                    'aktif' => true,
                ]
            );

            // Mutasi stok awal jika belum ada mutasi
            $hasMutasi = MutasiStok::where('id_sparepart', $sp->id)->exists();
            if (! $hasMutasi && $item['stok'] > 0) {
                MutasiStok::create([
                    'id_sparepart' => $sp->id,
                    'jumlah' => $item['stok'],
                    'jenis' => 'barang_masuk',
                    'id_struk' => null,
                    'id_sparepart_diagnosa' => null,
                    'id_penggunaan' => null,
                    'alasan' => 'Stok awal sistem',
                    'id_akun' => $owner->id,
                ]);
            }
        }
    }
}
