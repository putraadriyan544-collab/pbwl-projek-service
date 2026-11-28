<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persentase_pembagian_jasa', function (Blueprint $table) {
            $table->id();
            $table->string('nama_komisi', 50)->unique(); // 'Teknisi' | 'Layanan'
            $table->unsignedInteger('persentase')->default(0); // total keduanya harus = 100
            $table->timestamps();
        });

        // Isi data awal: Teknisi 80%, Layanan 20%
        DB::table('persentase_pembagian_jasa')->insert([
            ['id' => 1, 'nama_komisi' => 'Teknisi', 'persentase' => 80, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama_komisi' => 'Layanan', 'persentase' => 20, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('persentase_pembagian_jasa');
    }
};
