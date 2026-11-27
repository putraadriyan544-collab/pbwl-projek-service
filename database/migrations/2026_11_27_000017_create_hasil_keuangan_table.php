<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_keuangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->unique()->constrained('struk')->restrictOnDelete();
            $table->enum('jenis_penutupan', ['selesai', 'batal', 'tidak_dapat_diperbaiki']);
            $table->dateTime('tanggal_tutup');
            $table->unsignedBigInteger('nominal_manual')->default(0);
            $table->unsignedBigInteger('total_sparepart_jual')->default(0);
            $table->unsignedBigInteger('total_modal_ditagihkan')->default(0);
            $table->unsignedBigInteger('pendapatan_jasa')->default(0);
            $table->unsignedBigInteger('total_tagihan')->default(0);
            $table->unsignedBigInteger('potongan_tagihan')->default(0);
            $table->unsignedBigInteger('biaya_diagnosa')->default(0);
            $table->unsignedBigInteger('teknisi_awal')->default(0);
            $table->unsignedBigInteger('potongan_teknisi')->default(0);
            $table->unsignedBigInteger('teknisi_akhir')->default(0);
            $table->unsignedBigInteger('toko_dari_jasa_atau_diagnosa')->default(0);
            $table->bigInteger('untung_sparepart')->default(0);
            $table->unsignedBigInteger('kerugian_sparepart')->default(0);
            $table->bigInteger('hasil_toko')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_keuangan');
    }
};
