<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_teknisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_teknisi')->constrained('akun')->restrictOnDelete();
            $table->dateTime('mulai');
            $table->dateTime('selesai')->nullable();
            $table->text('alasan')->nullable();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_teknisi');
    }
};
