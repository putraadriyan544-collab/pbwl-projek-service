<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TingkatKerumitan extends Model
{
    protected $table = 'tingkat_kerumitan';

    protected $fillable = [
        'nama',
        'tarif',
        'persentase_jasa',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'integer',
            'persentase_jasa' => 'integer',
        ];
    }

    public function struk(): HasMany
    {
        return $this->hasMany(Struk::class, 'id_kerumitan');
    }
}
