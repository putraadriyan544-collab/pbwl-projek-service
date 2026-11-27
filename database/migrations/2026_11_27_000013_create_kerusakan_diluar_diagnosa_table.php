<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kerusakan_diluar_diagnosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_teknisi')->constrained('akun')->restrictOnDelete();
            $table->foreignId('id_teknisi_penanggung')->nullable()->constrained('akun')->restrictOnDelete();
            $table->text('deskripsi');
            $table->string('foto')->nullable();
            $table->foreignId('id_kategori_kerusakan')->nullable()->constrained('kategori_kerusakan')->restrictOnDelete();
            $table->unsignedInteger('persen_potongan')->default(0);
            $table->foreignId('id_admin_penentu')->nullable()->constrained('akun')->restrictOnDelete();
            $table->dateTime('waktu_ditentukan')->nullable();
            $table->foreignId('id_risiko')->nullable()->constrained('risiko_unit')->restrictOnDelete();
            $table->softDeletes();
            $table->foreignId('dihapus_oleh')->nullable()->constrained('akun')->restrictOnDelete();
            $table->text('alasan_hapus')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kerusakan_diluar_diagnosa');
    }
};
