<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->unsignedInteger('versi')->default(1);
            $table->enum('status_pengajuan', ['aktif', 'ditarik', 'digantikan'])->default('aktif');
            $table->enum('keputusan', ['menunggu', 'setuju', 'tolak'])->default('menunggu');
            $table->enum('cara', ['pelanggan', 'diwakili_admin', 'otomatis']);
            $table->foreignId('id_akun_pemberi')->nullable()->constrained('akun')->restrictOnDelete();
            $table->unsignedBigInteger('estimasi_tanpa_ku')->default(0);
            $table->unsignedBigInteger('estimasi_dengan_ku')->default(0);
            $table->text('catatan')->nullable();
            $table->dateTime('waktu')->nullable();
            $table->json('snapshot_estimasi')->nullable();
            $table->timestamps();

            $table->index(['id_struk', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan');
    }
};
