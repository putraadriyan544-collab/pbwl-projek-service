<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penggunaan_sparepart_diluar_diagnosa', function (Blueprint $table) {
            // Label kerusakan per baris sparepart (bukan per laporan)
            $table->foreignId('id_label_kerusakan')
                ->nullable()
                ->after('id_sparepart')
                ->constrained('kategori_kerusakan')
                ->restrictOnDelete();

            // Status keputusan owner atas label
            $table->enum('status_keputusan', ['menunggu', 'diputuskan'])
                ->default('menunggu')
                ->after('id_label_kerusakan');

            // Snapshot persentase pada saat label ditetapkan
            $table->unsignedInteger('persen_teknisi_snap')->default(0)->after('status_keputusan');
            $table->unsignedInteger('persen_layanan_snap')->default(0)->after('persen_teknisi_snap');

            // Nominal kerugian per baris (dihitung dari harga_beli × pcs × %)
            $table->bigInteger('nominal_kerugian_teknisi')->default(0)->after('persen_layanan_snap');
            $table->bigInteger('nominal_kerugian_layanan')->default(0)->after('nominal_kerugian_teknisi');

            // Status pengeluaran stok untuk baris ini
            $table->enum('status_stok', ['belum_keluar', 'sudah_keluar'])
                ->default('belum_keluar')
                ->after('nominal_kerugian_layanan');
            $table->dateTime('jam_dikeluarkan')->nullable()->after('status_stok');
            $table->foreignId('id_admin_pengeluar')
                ->nullable()
                ->after('jam_dikeluarkan')
                ->constrained('akun')
                ->restrictOnDelete();

            // Bukti dari teknisi
            $table->text('deskripsi_kronologi')->nullable()->after('id_admin_pengeluar');
            $table->string('foto_bukti')->nullable()->after('deskripsi_kronologi');
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->after('foto_bukti')
                ->constrained('akun')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penggunaan_sparepart_diluar_diagnosa', function (Blueprint $table) {
            $table->dropForeign(['id_label_kerusakan']);
            $table->dropForeign(['id_admin_pengeluar']);
            $table->dropForeign(['dibuat_oleh']);
            $table->dropColumn([
                'id_label_kerusakan', 'status_keputusan',
                'persen_teknisi_snap', 'persen_layanan_snap',
                'nominal_kerugian_teknisi', 'nominal_kerugian_layanan',
                'status_stok', 'jam_dikeluarkan', 'id_admin_pengeluar',
                'deskripsi_kronologi', 'foto_bukti', 'dibuat_oleh',
            ]);
        });
    }
};
