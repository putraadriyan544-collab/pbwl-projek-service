<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSparepartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $sparepartId = $this->route('sparepart')?->id ?? $this->route('sparepart');

        return [
            'nama_sparepart' => ['required', 'string', 'max:150', 'unique:sparepart,nama_sparepart,'.$sparepartId],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_sparepart' => 'nama sparepart',
            'harga_beli' => 'harga beli (modal)',
            'harga_jual' => 'harga jual (tagihan)',
            'aktif' => 'status aktif',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah terdaftar di sistem.',
            'integer' => ':attribute harus berupa angka bulat rupiah.',
            'min' => ':attribute minimal bernilai :min.',
        ];
    }
}
