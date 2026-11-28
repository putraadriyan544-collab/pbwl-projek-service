<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_dp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_pelanggan')->constrained('akun')->restrictOnDelete();

            // dp_masuk: jumlah uang DP yang diterima pada transaksi ini
            $table->unsignedBigInteger('dp_masuk');

            // nominal_dp: salinan dari diagnosa.nominal_dp saat pelanggan menyetujui
            // (untuk jejak audit: berapa DP yang diminta vs yang masuk)
            $table->unsignedBigInteger('nominal_dp')->default(0);

            // Catatan opsional (metode pembayaran, keterangan)
            $table->string('metode', 50)->nullable();
            $table->text('catatan')->nullable();

            $table->foreignId('dicatat_oleh')->constrained('akun')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_dp');
    }
};
