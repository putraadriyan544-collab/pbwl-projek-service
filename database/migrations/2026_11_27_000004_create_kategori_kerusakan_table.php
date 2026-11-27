<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_kerusakan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('label');
            $table->text('deskripsi');
            $table->string('penanggung');
            $table->boolean('tampil_pelanggan')->default(false);
            $table->boolean('ditagihkan')->default(false);
            $table->unsignedInteger('persen_potongan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_kerusakan');
    }
};
