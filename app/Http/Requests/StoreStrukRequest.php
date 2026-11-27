<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStrukRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'tipe_pelanggan' => ['required', 'in:lama,baru'],
            'id_pelanggan' => ['required_if:tipe_pelanggan,lama', 'nullable', 'exists:akun,id'],
            'pelanggan_nama' => ['required_if:tipe_pelanggan,baru', 'nullable', 'string', 'max:255'],
            'pelanggan_username' => ['required_if:tipe_pelanggan,baru', 'nullable', 'string', 'max:50', 'unique:akun,username'],
            'pelanggan_telepon' => ['required_if:tipe_pelanggan,baru', 'nullable', 'string', 'max:30'],
            'pelanggan_password' => ['nullable', 'string', 'min:6'],

            'id_teknisi' => ['required', 'exists:akun,id'],
            'kategori_barang' => ['required', 'in:hp,laptop,printer'],
            'merek_tipe' => ['required', 'string', 'max:255'],
            'keluhan' => ['required', 'string'],
            'kondisi_fisik' => ['required', 'string'],
            'jenis_service' => ['required', 'in:ringan,berat'],

            'estimasi_tanggal_diagnosa' => ['nullable', 'date'],
            'estimasi_waktu_perbaikan' => ['nullable', 'string', 'max:100'],
            'perkiraan_biaya' => ['required', 'integer', 'min:0'],
            'wajib_dp' => ['nullable', 'boolean'],
            'nominal_dp_diminta' => ['required_if:wajib_dp,1,true', 'nullable', 'integer', 'min:0'],
            'persen_biaya_diagnosa' => ['nullable', 'integer', 'min:0', 'max:100'],
            'lama_garansi_hari' => ['required', 'integer', 'min:0'],
            'keterangan_garansi' => ['nullable', 'string'],
        ];
    }

    /**
     * Prepare data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'wajib_dp' => $this->boolean('wajib_dp'),
            'nominal_dp_diminta' => $this->boolean('wajib_dp') ? (int) $this->input('nominal_dp_diminta', 0) : 0,
            'perkiraan_biaya' => (int) $this->input('perkiraan_biaya', 0),
            'lama_garansi_hari' => (int) $this->input('lama_garansi_hari', 0),
        ]);
    }

    /**
     * Custom message validation.
     */
    public function messages(): array
    {
        return [
            'id_pelanggan.required_if' => 'Pelanggan lama wajib dipilih.',
            'pelanggan_nama.required_if' => 'Nama pelanggan baru wajib diisi.',
            'pelanggan_username.required_if' => 'Username pelanggan baru wajib diisi.',
            'pelanggan_username.unique' => 'Username ini sudah digunakan, silakan pilih yang lain.',
            'pelanggan_telepon.required_if' => 'Nomor telepon pelanggan baru wajib diisi.',
            'id_teknisi.required' => 'Teknisi wajib dipilih.',
            'kategori_barang.required' => 'Kategori barang wajib dipilih.',
            'merek_tipe.required' => 'Merek dan tipe barang wajib diisi.',
            'keluhan.required' => 'Keluhan kerusakan wajib diisi.',
            'kondisi_fisik.required' => 'Kondisi fisik unit wajib dicatat.',
            'jenis_service.required' => 'Jenis service wajib dipilih (ringan / berat).',
            'nominal_dp_diminta.required_if' => 'Nominal DP wajib diisi jika DP diwajibkan.',
        ];
    }
}
