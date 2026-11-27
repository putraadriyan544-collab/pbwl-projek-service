<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSparepartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_sparepart' => ['required', 'string', 'max:150', 'unique:sparepart,nama_sparepart'],
            'harga_beli' => ['required', 'integer', 'min:0'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'stok_awal' => ['nullable', 'integer', 'min:0'],
            'alasan_stok_awal' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_sparepart' => 'nama sparepart',
            'harga_beli' => 'harga beli (modal)',
            'harga_jual' => 'harga jual (tagihan)',
            'stok_awal' => 'stok awal',
            'alasan_stok_awal' => 'alasan stok awal',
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
