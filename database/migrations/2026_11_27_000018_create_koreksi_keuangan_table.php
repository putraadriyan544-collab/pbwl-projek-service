<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koreksi_keuangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_teknisi')->nullable()->constrained('akun')->restrictOnDelete();
            $table->bigInteger('selisih_total_tagihan')->default(0);
            $table->bigInteger('selisih_teknisi')->default(0);
            $table->bigInteger('selisih_toko')->default(0);
            $table->foreignId('id_pembayaran')->nullable()->constrained('pembayaran')->restrictOnDelete();
            $table->foreignId('id_mutasi')->nullable()->constrained('mutasi_stok')->restrictOnDelete();
            $table->text('alasan');
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koreksi_keuangan');
    }
};
