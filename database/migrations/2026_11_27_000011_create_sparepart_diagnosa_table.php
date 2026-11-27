<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sparepart_diagnosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_sparepart')->constrained('sparepart')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedBigInteger('harga_beli')->default(0);
            $table->unsignedBigInteger('harga_jual')->default(0);
            $table->foreignId('id_persetujuan')->nullable()->constrained('persetujuan')->restrictOnDelete();
            $table->foreignId('id_diagnosa_tambahan')->nullable()->constrained('diagnosa_tambahan')->restrictOnDelete();
            $table->dateTime('waktu_dikeluarkan')->nullable();
            $table->dateTime('waktu_dikembalikan')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('akun')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sparepart_diagnosa');
    }
};
