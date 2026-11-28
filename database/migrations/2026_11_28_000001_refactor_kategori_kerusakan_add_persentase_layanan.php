<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_kerusakan', function (Blueprint $table) {
            // Tambah dua kolom persentase terpisah (teknisi & layanan)
            // Kolom lama persen_potongan tetap ada untuk kompatibilitas mundur
            $table->unsignedInteger('persentase_teknisi')->default(0)->after('persen_potongan');
            $table->unsignedInteger('persentase_layanan')->default(0)->after('persentase_teknisi');
        });

        // Isi nilai baru berdasarkan dokumen aturan:
        // CD: 0 & 0, KK: 0 & 100, KU: 0 & 0, KR: 25 & 75, KB: 50 & 50
        DB::table('kategori_kerusakan')->where('kode', 'CD')->update([
            'persentase_teknisi' => 0,
            'persentase_layanan' => 0,
        ]);
        DB::table('kategori_kerusakan')->where('kode', 'KK')->update([
            'persentase_teknisi' => 0,
            'persentase_layanan' => 100,
        ]);
        DB::table('kategori_kerusakan')->where('kode', 'KU')->update([
            'persentase_teknisi' => 0,
            'persentase_layanan' => 0,
        ]);
        DB::table('kategori_kerusakan')->where('kode', 'KR')->update([
            'persentase_teknisi' => 25,
            'persentase_layanan' => 75,
        ]);
        DB::table('kategori_kerusakan')->where('kode', 'KB')->update([
            'persentase_teknisi' => 50,
            'persentase_layanan' => 50,
        ]);
    }

    public function down(): void
    {
        Schema::table('kategori_kerusakan', function (Blueprint $table) {
            $table->dropColumn(['persentase_teknisi', 'persentase_layanan']);
        });
    }
};
