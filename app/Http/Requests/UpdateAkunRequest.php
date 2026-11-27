<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $targetId = $this->route('akun')?->id ?? $this->route('akun');

        return [
            'username' => ['required', 'string', 'max:100', 'unique:akun,username,'.$targetId],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'nama_pengguna' => ['required', 'string', 'max:150'],
            'role' => ['sometimes', 'in:admin,teknisi,pelanggan'],
            'id_jabatan' => ['nullable', 'integer', 'exists:jabatan,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'username / email',
            'nomor_telepon' => 'nomor telepon',
            'nama_pengguna' => 'nama pengguna',
            'role' => 'peran',
            'id_jabatan' => 'jabatan',
            'password' => 'kata sandi baru',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'unique' => ':attribute sudah digunakan oleh akun lain.',
            'in' => ':attribute yang dipilih tidak valid.',
            'min' => ':attribute minimal :min karakter.',
            'exists' => ':attribute tidak ditemukan dalam sistem.',
        ];
    }
}
