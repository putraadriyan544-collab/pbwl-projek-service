<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kerusakan_diluar_diagnosa', function (Blueprint $table) {
            // Kolom agregat yang dihitung otomatis dari baris penggunaan_sparepart_diluar_diagnosa
            // Dihitung ulang setiap kali owner menetapkan/mengubah label pada baris anak
            $table->bigInteger('kerugian_teknisi')->default(0)->after('waktu_ditentukan');
            $table->bigInteger('kerugian_layanan')->default(0)->after('kerugian_teknisi');
            $table->unsignedBigInteger('tagihan_sparepart_ku')->default(0)->after('kerugian_layanan');
            // tagihan_sparepart_ku = jumlah harga_jual×pcs dari baris anak berlabel KU
        });
    }

    public function down(): void
    {
        Schema::table('kerusakan_diluar_diagnosa', function (Blueprint $table) {
            $table->dropColumn(['kerugian_teknisi', 'kerugian_layanan', 'tagihan_sparepart_ku']);
        });
    }
};
