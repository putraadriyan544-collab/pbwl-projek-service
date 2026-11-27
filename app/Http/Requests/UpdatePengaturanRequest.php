<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'persen_biaya_diagnosa' => ['required', 'integer', 'min:0', 'max:100'],
            'diagnosa_bagian_teknisi' => ['required', 'integer', 'min:0', 'max:100'],
            'diagnosa_bagian_toko' => ['required', 'integer', 'min:0', 'max:100'],
            'jasa_bagian_teknisi' => ['required', 'integer', 'min:0', 'max:100'],
            'jasa_bagian_toko' => ['required', 'integer', 'min:0', 'max:100'],
            'ketentuan_pengambilan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $diagTeknisi = (int) $this->input('diagnosa_bagian_teknisi');
            $diagToko = (int) $this->input('diagnosa_bagian_toko');
            if ($diagTeknisi + $diagToko !== 100) {
                $validator->errors()->add('diagnosa_bagian_teknisi', 'Total persentase diagnosa (teknisi + toko) wajib 100%.');
            }

            $jasaTeknisi = (int) $this->input('jasa_bagian_teknisi');
            $jasaToko = (int) $this->input('jasa_bagian_toko');
            if ($jasaTeknisi + $jasaToko !== 100) {
                $validator->errors()->add('jasa_bagian_teknisi', 'Total persentase jasa (teknisi + toko) wajib 100%.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'persen_biaya_diagnosa' => 'persentase biaya diagnosa',
            'diagnosa_bagian_teknisi' => 'bagian diagnosa teknisi',
            'diagnosa_bagian_toko' => 'bagian diagnosa toko',
            'jasa_bagian_teknisi' => 'bagian jasa teknisi',
            'jasa_bagian_toko' => 'bagian jasa toko',
            'ketentuan_pengambilan' => 'ketentuan pengambilan unit',
        ];
    }
}
