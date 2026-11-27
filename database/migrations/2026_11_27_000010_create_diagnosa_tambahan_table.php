<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnosa_tambahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->foreignId('id_teknisi')->constrained('akun')->restrictOnDelete();
            $table->text('temuan');
            $table->string('foto')->nullable();
            $table->foreignId('id_kerumitan_usulan')->nullable()->constrained('tingkat_kerumitan')->restrictOnDelete();
            $table->foreignId('id_persetujuan')->nullable()->constrained('persetujuan')->restrictOnDelete();
            $table->enum('status', ['draf', 'dikirim', 'ditarik'])->default('draf');
            $table->dateTime('waktu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosa_tambahan');
    }
};
