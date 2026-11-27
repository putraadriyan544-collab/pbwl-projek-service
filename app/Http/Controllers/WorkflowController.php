<?php

namespace App\Http\Controllers;

use App\Models\Struk;
use App\Services\DiagnosaService;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function __construct(
        protected WorkflowService $workflowService,
        protected DiagnosaService $diagnosaService
    ) {}

    /**
     * Ubah tahapan pengerjaan struk.
     */
    public function ubahTahapan(Request $request, Struk $struk)
    {
        $validated = $request->validate([
            'target_tahapan' => ['required', 'string'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->workflowService->transisiTahapan(
            $struk,
            $validated['target_tahapan'],
            $request->user(),
            $validated['alasan'] ?? null
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', "Tahapan berhasil diubah menjadi ".ucfirst(str_replace('_', ' ', $validated['target_tahapan'])).".");
    }

    /**
     * Ubah status pengerjaan struk.
     */
    public function ubahStatus(Request $request, Struk $struk)
    {
        $validated = $request->validate([
            'status_pengerjaan' => ['required', 'in:diproses,ditunda,menunggu_sparepart,selesai'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->workflowService->ubahStatusPengerjaan(
            $struk,
            $validated['status_pengerjaan'],
            $request->user(),
            $validated['alasan'] ?? null
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', "Status pengerjaan berhasil diubah menjadi ".ucfirst(str_replace('_', ' ', $validated['status_pengerjaan'])).".");
    }

    /**
     * Admin menetapkan kerumitan definitif (Bagian 9).
     */
    public function tetapkanKerumitan(Request $request, Struk $struk)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang berhak menetapkan tingkat kerumitan definitif.');
        }

        $validated = $request->validate([
            'id_kerumitan' => ['required', 'exists:tingkat_kerumitan,id'],
        ]);

        $this->diagnosaService->tetapkanKerumitanDefinitif(
            $struk,
            $request->user(),
            (int) $validated['id_kerumitan']
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Tingkat kerumitan definitif berhasil ditetapkan.');
    }
}
