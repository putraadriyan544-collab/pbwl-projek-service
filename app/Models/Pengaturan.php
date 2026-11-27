<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'persen_biaya_diagnosa',
        'diagnosa_bagian_teknisi',
        'diagnosa_bagian_toko',
        'jasa_bagian_teknisi',
        'jasa_bagian_toko',
        'ketentuan_pengambilan',
    ];

    protected function casts(): array
    {
        return [
            'persen_biaya_diagnosa' => 'integer',
            'diagnosa_bagian_teknisi' => 'integer',
            'diagnosa_bagian_toko' => 'integer',
            'jasa_bagian_teknisi' => 'integer',
            'jasa_bagian_toko' => 'integer',
        ];
    }
}
