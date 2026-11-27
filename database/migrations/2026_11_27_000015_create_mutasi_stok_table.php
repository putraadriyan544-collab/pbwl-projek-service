<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_sparepart')->constrained('sparepart')->restrictOnDelete();
            $table->integer('jumlah');
            $table->enum('jenis', [
                'barang_masuk',
                'pakai_diagnosa',
                'pakai_luar_diagnosa',
                'penyesuaian',
                'pengembalian',
            ]);
            $table->foreignId('id_struk')->nullable()->constrained('struk', indexName: 'fk_mutasi_struk')->restrictOnDelete();
            $table->foreignId('id_sparepart_diagnosa')->nullable()->constrained('sparepart_diagnosa', indexName: 'fk_mutasi_spd')->restrictOnDelete();
            $table->foreignId('id_penggunaan')->nullable()->constrained('penggunaan_sparepart_diluar_diagnosa', indexName: 'fk_mutasi_penggunaan')->restrictOnDelete();
            $table->text('alasan');
            $table->foreignId('id_akun')->constrained('akun')->restrictOnDelete();
            $table->timestamps();

            $table->index(['id_sparepart', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
    }
};
