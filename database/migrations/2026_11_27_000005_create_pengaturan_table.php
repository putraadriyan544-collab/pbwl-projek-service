<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('persen_biaya_diagnosa')->default(3);
            $table->unsignedInteger('diagnosa_bagian_teknisi')->default(70);
            $table->unsignedInteger('diagnosa_bagian_toko')->default(30);
            $table->unsignedInteger('jasa_bagian_teknisi')->default(70);
            $table->unsignedInteger('jasa_bagian_toko')->default(30);
            $table->text('ketentuan_pengambilan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
