<?php

namespace App\Http\Controllers;

use App\Models\Sparepart;
use App\Models\Struk;
use App\Models\TingkatKerumitan;
use App\Services\DiagnosaService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DiagnosaController extends Controller
{
    public function __construct(
        protected DiagnosaService $diagnosaService,
        protected WorkflowService $workflowService
    ) {}

    /**
     * Tampilkan form pengisian diagnosa primer bagi teknisi.
     */
    public function create(Struk $struk)
    {
        Gate::authorize('diagnosa', $struk);

        // Jika masih di tahap penerimaan, otomatis pindahkan ke diagnosa
        if ($struk->tahapan === 'penerimaan') {
            $this->workflowService->transisiTahapan($struk, 'diagnosa', auth()->user(), 'Mulai proses diagnosa unit.');
            $struk->refresh();
        }

        $struk->load(['pelanggan', 'diagnosa', 'sparepartDiagnosa.sparepart', 'risikoUnit']);
        $spareparts = Sparepart::where('aktif', true)->orderBy('nama_sparepart')->get();
        $kerumitans = TingkatKerumitan::orderBy('id')->get();

        return view('diagnosa.create', compact('struk', 'spareparts', 'kerumitans'));
    }

    /**
     * Simpan diagnosa primer teknisi.
     */
    public function store(Request $request, Struk $struk)
    {
        Gate::authorize('diagnosa', $struk);

        $validated = $request->validate([
            'hasil_diagnosa' => ['required', 'string'],
            'catatan_kondisi' => ['nullable', 'string'],
            'id_kerumitan_usulan' => ['nullable', 'exists:tingkat_kerumitan,id'],
            'spareparts' => ['nullable', 'array'],
            'spareparts.*.id_sparepart' => ['nullable', 'exists:sparepart,id'],
            'spareparts.*.jumlah' => ['nullable', 'integer', 'min:1'],
            'risiko_unit' => ['nullable', 'array'],
            'risiko_unit.*.bagian' => ['nullable', 'string', 'max:255'],
            'risiko_unit.*.keterangan_risiko' => ['nullable', 'string'],
            'risiko_unit.*.id_sparepart' => ['nullable', 'exists:sparepart,id'],
            'risiko_unit.*.jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->diagnosaService->simpanDiagnosaPrimer($struk, $request->user(), $validated);

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Diagnosa primer berhasil disimpan dan diajukan untuk persetujuan.');
    }

    /**
     * Form diagnosa tambahan saat perbaikan atau QC (Bagian 6 & Test C).
     */
    public function tambahanCreate(Struk $struk)
    {
        Gate::authorize('diagnosa', $struk);

        if (! in_array($struk->tahapan, ['perbaikan', 'quality_control'], true)) {
            return redirect()->route('struk.show', $struk)
                ->with('error', 'Diagnosa tambahan hanya dapat diajukan pada tahap perbaikan atau quality control.');
        }

        $struk->load(['pelanggan', 'diagnosa']);
        $spareparts = Sparepart::where('aktif', true)->orderBy('nama_sparepart')->get();
        $kerumitans = TingkatKerumitan::orderBy('id')->get();

        return view('diagnosa.tambahan', compact('struk', 'spareparts', 'kerumitans'));
    }

    /**
     * Simpan diagnosa tambahan teknisi.
     */
    public function tambahanStore(Request $request, Struk $struk)
    {
        Gate::authorize('diagnosa', $struk);

        $validated = $request->validate([
            'temuan' => ['required', 'string'],
            'id_kerumitan_usulan' => ['nullable', 'exists:tingkat_kerumitan,id'],
            'spareparts' => ['nullable', 'array'],
            'spareparts.*.id_sparepart' => ['nullable', 'exists:sparepart,id'],
            'spareparts.*.jumlah' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->diagnosaService->simpanDiagnosaTambahan($struk, $request->user(), $validated);

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Diagnosa tambahan berhasil disimpan. Tahap perbaikan dikembalikan ke menunggu persetujuan.');
    }
}
