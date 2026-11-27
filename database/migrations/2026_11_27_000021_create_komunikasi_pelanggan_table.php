<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komunikasi_pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->string('cara');
            $table->text('tujuan');
            $table->text('hasil');
            $table->string('bukti')->nullable();
            $table->date('tanggal_tindak_lanjut')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komunikasi_pelanggan');
    }
};
