<?php

namespace App\Http\Controllers;

use App\Models\KategoriKerusakan;
use App\Models\KerusakanDiluarDiagnosa;
use App\Models\Sparepart;
use App\Models\Struk;
use App\Services\DamageReportService;
use Illuminate\Http\Request;

class DamageReportController extends Controller
{
    public function __construct(
        protected DamageReportService $damageReportService
    ) {}

    /**
     * Tampilkan form pembuatan laporan kerusakan di luar diagnosa.
     */
    public function create(Struk $struk)
    {
        $user = auth()->user();
        $isAssigned = $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;

        if (! $isAssigned && ! $user->isAdmin()) {
            abort(403, 'Hanya teknisi yang ditugaskan atau admin yang dapat membuat laporan kerusakan.');
        }

        $kategoris = KategoriKerusakan::orderBy('id')->get();
        $spareparts = Sparepart::where('aktif', true)->orderBy('nama_sparepart')->get();
        $risikoUnits = $struk->risikoUnit;

        return view('laporan_kerusakan.create', compact('struk', 'kategoris', 'spareparts', 'risikoUnits'));
    }

    /**
     * Simpan laporan kerusakan di luar diagnosa.
     */
    public function store(Request $request, Struk $struk)
    {
        $user = $request->user();
        $isAssigned = $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;

        if (! $isAssigned && ! $user->isAdmin()) {
            abort(403, 'Hanya teknisi yang ditugaskan atau admin yang dapat membuat laporan kerusakan.');
        }

        $validated = $request->validate([
            'deskripsi' => ['required', 'string'],
            'id_kategori_kerusakan' => ['required', 'exists:kategori_kerusakan,id'],
            'id_risiko' => ['nullable', 'exists:risiko_unit,id'],
            'persen_potongan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'id_teknisi_penanggung' => ['nullable', 'exists:akun,id'],
            'spareparts' => ['nullable', 'array'],
            'spareparts.*.id_sparepart' => ['nullable', 'exists:sparepart,id'],
            'spareparts.*.jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->damageReportService->buatLaporan($struk, $user, $validated);

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Laporan kerusakan di luar diagnosa berhasil dibuat.');
    }

    /**
     * Tampilkan detail laporan kerusakan.
     * Pencegahan kebocoran data (Bagian 2 & Modul 6):
     * - Pelanggan HANYA boleh melihat laporan kategori KU.
     * - Jika bukan KU, pelanggan ditolak 403.
     */
    public function show(Request $request, Struk $struk, KerusakanDiluarDiagnosa $laporan)
    {
        $user = $request->user();

        if ((int) $laporan->id_struk !== (int) $struk->id) {
            abort(404, 'Laporan kerusakan tidak sesuai dengan struk service.');
        }

        $laporan->load(['kategoriKerusakan', 'teknisi', 'teknisiPenanggung', 'adminPenentu', 'penggunaanSparepart.sparepart']);

        // Proteksi Otorisasi & Pencegahan Kebocoran Data (Modul 6)
        if ($user->isPelanggan()) {
            // Wajib struk miliknya
            if ((int) $struk->id_pelanggan !== (int) $user->id) {
                abort(403, 'Akses ditolak.');
            }

            // HANYA kategori KU yang boleh dilihat oleh pelanggan
            if ($laporan->kategoriKerusakan?->kode !== 'KU' && ! $laporan->kategoriKerusakan?->tampil_pelanggan) {
                abort(403, 'Pelanggan tidak memiliki izin untuk melihat laporan ini.');
            }
        } elseif ($user->isTeknisi()) {
            // Wajib struk yang ditugaskan atau pelapor/penanggung
            if ((int) $struk->id_teknisi !== (int) $user->id && (int) $laporan->id_teknisi !== (int) $user->id) {
                abort(403, 'Akses ditolak.');
            }
        }

        $kategoris = $user->isAdmin() ? KategoriKerusakan::orderBy('id')->get() : collect();

        return view('laporan_kerusakan.show', compact('struk', 'laporan', 'kategoris'));
    }

    /**
     * Admin menetapkan atau merevisi kategori kerusakan.
     */
    public function updateKategori(Request $request, Struk $struk, KerusakanDiluarDiagnosa $laporan)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang dapat menetapkan kategori kerusakan.');
        }

        $validated = $request->validate([
            'id_kategori_kerusakan' => ['required', 'exists:kategori_kerusakan,id'],
            'persen_potongan' => ['nullable', 'integer', 'min:0', 'max:100'],
            'id_teknisi_penanggung' => ['nullable', 'exists:akun,id'],
        ]);

        $this->damageReportService->tentukanKategoriAdmin(
            $laporan,
            $request->user(),
            (int) $validated['id_kategori_kerusakan'],
            isset($validated['persen_potongan']) ? (int) $validated['persen_potongan'] : null,
            ! empty($validated['id_teknisi_penanggung']) ? (int) $validated['id_teknisi_penanggung'] : null
        );

        return redirect()->route('laporan.show', [$struk, $laporan])
            ->with('success', 'Kategori kerusakan dan potongan teknisi berhasil diperbarui oleh admin.');
    }

    /**
     * Hapus laporan kerusakan (Soft Delete, Admin Only).
     */
    public function destroy(Request $request, Struk $struk, KerusakanDiluarDiagnosa $laporan)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang dapat menghapus laporan kerusakan.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $this->damageReportService->hapusLaporan($laporan, $request->user(), $validated['alasan']);

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Laporan kerusakan berhasil dihapus.');
    }
}
