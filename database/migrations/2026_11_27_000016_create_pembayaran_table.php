<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->enum('jenis', ['dp', 'pelunasan', 'pengembalian', 'koreksi']);
            $table->unsignedBigInteger('jumlah');
            $table->string('metode');
            $table->text('catatan')->nullable();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
