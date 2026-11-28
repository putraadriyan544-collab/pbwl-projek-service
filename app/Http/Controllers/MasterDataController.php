<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePengaturanRequest;
use App\Models\KategoriKerusakan;
use App\Models\Pengaturan;
use App\Models\PersentasePembagianJasa;
use App\Models\TingkatKerumitan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    /**
     * Kelola Tingkat Kerumitan
     */
    public function kerumitanIndex(): View
    {
        Gate::authorize('kelola-struk');

        $kerumitans = TingkatKerumitan::orderBy('id', 'asc')->get();

        return view('master.kerumitan', compact('kerumitans'));
    }

    public function kerumitanUpdate(Request $request, TingkatKerumitan $tingkatKerumitan): RedirectResponse
    {
        Gate::authorize('kelola-struk');

        $request->validate([
            'tarif' => ['required', 'integer', 'min:0'],
            'persentase_jasa' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal bernilai :min.',
            'max' => ':attribute maksimal bernilai :max.',
        ], [
            'tarif' => 'tarif minimum charge',
            'persentase_jasa' => 'persentase jasa',
        ]);

        $tingkatKerumitan->update([
            'tarif' => (int) $request->input('tarif'),
            'persentase_jasa' => (int) $request->input('persentase_jasa'),
        ]);

        return redirect()->route('master.kerumitan')
            ->with('success', "Tarif dan persentase kerumitan {$tingkatKerumitan->nama} berhasil diperbarui.");
    }

    /**
     * Kelola Kategori Kerusakan (Kode & aturan hitung terkunci per Bagian 10B)
     */
    public function kategoriIndex(): View
    {
        Gate::authorize('tentukan-golongan');

        $kategoris = KategoriKerusakan::orderBy('id', 'asc')->get();

        return view('master.kategori', compact('kategoris'));
    }

    public function kategoriUpdate(Request $request, KategoriKerusakan $kategoriKerusakan): RedirectResponse
    {
        Gate::authorize('tentukan-golongan');

        $rules = [
            'label' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:500'],
        ];

        // Label KR dan KB boleh diubah persentasenya (total harus 100%)
        if (in_array($kategoriKerusakan->kode, ['KR', 'KB'], true)) {
            $rules['persentase_teknisi'] = ['required', 'integer', 'min:0', 'max:100'];
            $rules['persentase_layanan'] = ['required', 'integer', 'min:0', 'max:100'];
        }

        $request->validate($rules, [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min%.',
            'max' => ':attribute maksimal :max%.',
        ]);

        $data = [
            'label' => $request->input('label'),
            'deskripsi' => $request->input('deskripsi'),
        ];

        if (in_array($kategoriKerusakan->kode, ['KR', 'KB'], true)) {
            $tek = (int) $request->input('persentase_teknisi');
            $lay = (int) $request->input('persentase_layanan');

            if ($tek + $lay !== 100) {
                return back()->withErrors(['persentase_teknisi' => 'Total persentase teknisi dan layanan harus tepat 100%.'])->withInput();
            }

            $data['persentase_teknisi'] = $tek;
            $data['persentase_layanan'] = $lay;
            $data['persen_potongan'] = $tek; // selaras dengan kolom lama
        }

        $kategoriKerusakan->update($data);

        return redirect()->route('master.kategori')
            ->with('success', "Label dan persentase kategori kerusakan {$kategoriKerusakan->kode} berhasil diperbarui.");
    }

    /**
     * Kelola Pengaturan Toko
     */
    public function pengaturanIndex(): View
    {
        Gate::authorize('kelola-akun');

        $pengaturan = Pengaturan::firstOrCreate(['id' => 1], [
            'persen_biaya_diagnosa' => 3,
            'diagnosa_bagian_teknisi' => 70,
            'diagnosa_bagian_toko' => 30,
            'jasa_bagian_teknisi' => 70,
            'jasa_bagian_toko' => 30,
            'ketentuan_pengambilan' => 'Unit yang telah selesai diservice wajib diambil oleh pelanggan sesuai kesepakatan.',
        ]);

        return view('master.pengaturan', compact('pengaturan'));
    }

    public function pengaturanUpdate(UpdatePengaturanRequest $request): RedirectResponse
    {
        Gate::authorize('kelola-akun');

        $pengaturan = Pengaturan::first();
        $pengaturan->update($request->validated());

        return redirect()->route('master.pengaturan')
            ->with('success', 'Pengaturan sistem dan pembagian persentase berhasil diperbarui.');
    }

    /**
     * Kelola Persentase Pembagian Jasa (Teknisi / Layanan)
     */
    public function pembagianJasaIndex(): View
    {
        Gate::authorize('kelola-akun');

        $komisi = PersentasePembagianJasa::orderBy('id')->get();
        $persenTeknisi = PersentasePembagianJasa::persenTeknisi();
        $persenLayanan = PersentasePembagianJasa::persenLayanan();

        return view('master.pembagian-jasa', compact('komisi', 'persenTeknisi', 'persenLayanan'));
    }

    public function pembagianJasaUpdate(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-akun');

        $request->validate([
            'persen_teknisi' => ['required', 'integer', 'min:0', 'max:100'],
            'persen_layanan' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        if ((int) $request->persen_teknisi + (int) $request->persen_layanan !== 100) {
            return back()->withErrors(['persen_teknisi' => 'Total persentase teknisi dan layanan harus tepat 100%.'])->withInput();
        }

        PersentasePembagianJasa::where('nama_komisi', 'Teknisi')->update(['persentase' => (int) $request->persen_teknisi]);
        PersentasePembagianJasa::where('nama_komisi', 'Layanan')->update(['persentase' => (int) $request->persen_layanan]);

        return redirect()->route('master.pembagian_jasa')
            ->with('success', 'Persentase pembagian jasa berhasil diperbarui.');
    }
}
