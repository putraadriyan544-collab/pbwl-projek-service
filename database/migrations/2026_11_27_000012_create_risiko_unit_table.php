<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risiko_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_struk')->constrained('struk')->restrictOnDelete();
            $table->string('bagian');
            $table->text('keterangan_risiko');
            $table->foreignId('id_sparepart')->constrained('sparepart')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedBigInteger('harga_beli')->default(0);
            $table->unsignedBigInteger('harga_jual')->default(0);
            $table->foreignId('id_persetujuan')->nullable()->constrained('persetujuan')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risiko_unit');
    }
};
