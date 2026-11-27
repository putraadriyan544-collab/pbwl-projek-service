<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('struk', function (Blueprint $table) {
            $table->id();
            $table->string('kode_service')->unique();
            $table->foreignId('id_pelanggan')->constrained('akun')->restrictOnDelete();
            $table->foreignId('id_admin')->constrained('akun')->restrictOnDelete();
            $table->foreignId('id_teknisi')->constrained('akun')->restrictOnDelete();
            $table->enum('kategori_barang', ['hp', 'laptop', 'printer']);
            $table->string('merek_tipe');
            $table->text('keluhan');
            $table->text('kondisi_fisik');
            $table->enum('jenis_service', ['ringan', 'berat']);
            $table->foreignId('id_kerumitan_usulan')->nullable()->constrained('tingkat_kerumitan')->restrictOnDelete();
            $table->foreignId('id_kerumitan')->nullable()->constrained('tingkat_kerumitan')->restrictOnDelete();
            $table->unsignedBigInteger('tarif')->default(0);
            $table->unsignedInteger('persentase_jasa')->default(0);
            $table->enum('tahapan', [
                'penerimaan',
                'diagnosa',
                'menunggu_persetujuan',
                'perbaikan',
                'quality_control',
                'penyerahan',
                'selesai',
                'dibatalkan',
                'tidak_dapat_diperbaiki',
            ])->default('penerimaan');
            $table->enum('status_pengerjaan', [
                'diproses',
                'ditunda',
                'menunggu_sparepart',
                'selesai',
            ])->default('diproses');
            $table->dateTime('tanggal_masuk');
            $table->date('estimasi_tanggal_diagnosa')->nullable();
            $table->string('estimasi_waktu_perbaikan')->nullable();
            $table->unsignedBigInteger('perkiraan_biaya')->default(0);
            $table->boolean('wajib_dp')->default(false);
            $table->unsignedBigInteger('nominal_dp_diminta')->default(0);
            $table->unsignedInteger('persen_biaya_diagnosa')->default(3);
            $table->unsignedInteger('diagnosa_bagian_teknisi')->default(70);
            $table->unsignedInteger('jasa_bagian_teknisi')->default(70);
            $table->unsignedInteger('lama_garansi_hari')->default(0);
            $table->text('keterangan_garansi')->nullable();
            $table->text('ketentuan_pengambilan')->nullable();
            $table->dateTime('tanggal_penyerahan')->nullable();
            $table->dateTime('tanggal_garansi_berakhir')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->softDeletes();
            $table->foreignId('id_admin_penghapus')->nullable()->constrained('akun')->restrictOnDelete();
            $table->text('alasan_hapus')->nullable();
            $table->timestamps();

            $table->index(['tahapan', 'status_pengerjaan']);
            $table->index('tanggal_masuk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('struk');
    }
};
