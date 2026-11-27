<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_sparepart_diluar_diagnosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kerusakan_diluar_diagnosa')->constrained('kerusakan_diluar_diagnosa', indexName: 'fk_psdd_kdd')->restrictOnDelete();
            $table->foreignId('id_sparepart')->constrained('sparepart', indexName: 'fk_psdd_sp')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedBigInteger('harga_beli')->default(0);
            $table->unsignedBigInteger('harga_jual')->default(0);
            $table->dateTime('waktu_dikeluarkan')->nullable();
            $table->dateTime('waktu_dikembalikan')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('akun', indexName: 'fk_psdd_konf')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_sparepart_diluar_diagnosa');
    }
};
