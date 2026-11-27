<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('nomor_telepon');
            $table->string('password');
            $table->boolean('wajib_ganti_password')->default(false);
            $table->string('nama_pengguna');
            $table->enum('role', ['admin', 'teknisi', 'pelanggan']);
            $table->foreignId('id_jabatan')->constrained('jabatan')->restrictOnDelete();
            $table->boolean('aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun');
    }
};
