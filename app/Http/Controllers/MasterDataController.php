<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePengaturanRequest;
use App\Models\KategoriKerusakan;
use App\Models\Pengaturan;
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

        // Kode dan persen_potongan dikunci sesuai SOP (Bagian 10B)
        $request->validate([
            'label' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
        ]);

        $kategoriKerusakan->update([
            'label' => $request->input('label'),
            'deskripsi' => $request->input('deskripsi'),
        ]);

        return redirect()->route('master.kategori')
            ->with('success', "Label dan deskripsi kategori kerusakan {$kategoriKerusakan->kode} berhasil diperbarui.");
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
}
