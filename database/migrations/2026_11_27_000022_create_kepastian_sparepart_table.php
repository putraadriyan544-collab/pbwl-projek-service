<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kepastian_sparepart', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_sparepart')->constrained('sparepart')->restrictOnDelete();
            $table->string('status_pesanan');
            $table->date('estimasi_tiba')->nullable();
            $table->date('tanggal_kabar_berikutnya')->nullable();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kepastian_sparepart');
    }
};
