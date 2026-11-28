<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnosa', function (Blueprint $table) {
            // DP yang diminta teknisi pada diagnosa ini
            $table->boolean('wajib_dp')->default(false)->after('id_teknisi');
            $table->unsignedBigInteger('nominal_dp')->default(0)->after('wajib_dp');

            // Snapshot tagihan sparepart (sum harga_jual×pcs dari sparepart_diagnosa)
            // Dihitung saat teknisi menyimpan diagnosa, disalin lagi saat struk selesai
            $table->unsignedBigInteger('tagihan_sparepart')->default(0)->after('nominal_dp');

            // Keuntungan sparepart toko (sum (harga_jual - harga_beli) × pcs)
            $table->bigInteger('keuntungan_sparepart')->default(0)->after('tagihan_sparepart');

            // Deskripsi kerusakan spesifik (selain hasil_diagnosa yang sudah ada)
            $table->text('deskripsi_kerusakan')->nullable()->after('keuntungan_sparepart');

            // Catatan untuk pelanggan (ditampilkan saat menunggu persetujuan)
            $table->text('catatan_teknisi')->nullable()->after('deskripsi_kerusakan');
        });
    }

    public function down(): void
    {
        Schema::table('diagnosa', function (Blueprint $table) {
            $table->dropColumn([
                'wajib_dp',
                'nominal_dp',
                'tagihan_sparepart',
                'keuntungan_sparepart',
                'deskripsi_kerusakan',
                'catatan_teknisi',
            ]);
        });
    }
};
