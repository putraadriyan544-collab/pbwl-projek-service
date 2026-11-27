<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PenyesuaianStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'jenis_aksi' => ['required', 'in:tambah,sesuaikan'],
            'jumlah' => ['required_if:jenis_aksi,tambah', 'nullable', 'integer', 'min:1'],
            'stok_tujuan' => ['required_if:jenis_aksi,sesuaikan', 'nullable', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_aksi' => 'jenis tindakan stok',
            'jumlah' => 'jumlah barang masuk',
            'stok_tujuan' => 'stok hasil penyesuaian',
            'alasan' => 'alasan mutasi stok',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi untuk tindakan ini.',
            'in' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal bernilai :min.',
        ];
    }
}
