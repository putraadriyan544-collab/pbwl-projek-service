<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('struk', function (Blueprint $table) {
            // DP: salinan nominal_dp dari diagnosa saat pelanggan menyetujui
            $table->unsignedBigInteger('nominal_dp')->default(0)->after('nominal_dp_diminta');

            // Uang yang dibayar pelanggan saat penyerahan (untuk hitung kembalian)
            $table->unsignedBigInteger('uang_dibayar')->default(0)->after('nominal_dp');

            // ============================================================
            // Kolom Snapshot — diisi saat tahapan = 'selesai'
            // Setelah dikunci, perhitungan laporan membaca dari sini
            // ============================================================

            // Snapshot tarif & persentase (dari tingkat_kerumitan yang dipilih)
            $table->unsignedBigInteger('snap_nominal_tarif')->default(0)->after('uang_dibayar');
            $table->unsignedInteger('snap_persentase_jasa')->default(0)->after('snap_nominal_tarif');

            // Snapshot pembagian jasa (dari tabel persentase_pembagian_jasa)
            $table->unsignedInteger('snap_persen_teknisi')->default(0)->after('snap_persentase_jasa');
            $table->unsignedInteger('snap_persen_layanan')->default(0)->after('snap_persen_teknisi');

            // Snapshot hasil perhitungan
            $table->unsignedBigInteger('snap_tagihan_sparepart')->default(0)->after('snap_persen_layanan');
            $table->unsignedBigInteger('snap_tagihan_sparepart_ku')->default(0)->after('snap_tagihan_sparepart');
            $table->unsignedBigInteger('snap_nominal_jasa')->default(0)->after('snap_tagihan_sparepart_ku');
            $table->unsignedBigInteger('snap_total_yang_harus_dibayar')->default(0)->after('snap_nominal_jasa');

            // Snapshot kerugian & pendapatan
            $table->bigInteger('snap_kerugian_teknisi')->default(0)->after('snap_total_yang_harus_dibayar');
            $table->bigInteger('snap_kerugian_layanan')->default(0)->after('snap_kerugian_teknisi');
            $table->bigInteger('snap_pendapatan_teknisi')->default(0)->after('snap_kerugian_layanan');
            $table->bigInteger('snap_pendapatan_layanan')->default(0)->after('snap_pendapatan_teknisi');

            // Kembalian pelanggan (uang_dibayar - sisa_tagihan), bisa negatif jika kurang bayar
            $table->bigInteger('snap_kembalian_pelanggan')->default(0)->after('snap_pendapatan_layanan');

            // Waktu dikunci (diisi saat selesai, null = belum terkunci)
            $table->dateTime('dikunci_pada')->nullable()->after('snap_kembalian_pelanggan');
        });
    }

    public function down(): void
    {
        Schema::table('struk', function (Blueprint $table) {
            $table->dropColumn([
                'nominal_dp',
                'uang_dibayar',
                'snap_nominal_tarif',
                'snap_persentase_jasa',
                'snap_persen_teknisi',
                'snap_persen_layanan',
                'snap_tagihan_sparepart',
                'snap_tagihan_sparepart_ku',
                'snap_nominal_jasa',
                'snap_total_yang_harus_dibayar',
                'snap_kerugian_teknisi',
                'snap_kerugian_layanan',
                'snap_pendapatan_teknisi',
                'snap_pendapatan_layanan',
                'snap_kembalian_pelanggan',
                'dikunci_pada',
            ]);
        });
    }
};
