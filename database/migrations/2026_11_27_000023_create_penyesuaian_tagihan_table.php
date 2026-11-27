<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->text('alasan');
            $table->text('bukti_persetujuan')->nullable();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('akun')->restrictOnDelete();
            $table->text('alasan_pembatalan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_tagihan');
    }
};
