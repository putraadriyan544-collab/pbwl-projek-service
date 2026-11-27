<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->unique()->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_teknisi')->constrained('akun')->restrictOnDelete();
            $table->text('hasil_diagnosa');
            $table->text('catatan_kondisi')->nullable();
            $table->dateTime('tanggal_diagnosa');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosa');
    }
};
