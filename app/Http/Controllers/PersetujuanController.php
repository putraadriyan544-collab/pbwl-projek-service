<?php

namespace App\Http\Controllers;

use App\Models\Struk;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PersetujuanController extends Controller
{
    public function __construct(
        protected ApprovalService $approvalService
    ) {}

    /**
     * Tampilkan detail persetujuan biaya & diagnosa.
     */
    public function show(Struk $struk)
    {
        Gate::authorize('persetujuan', $struk);

        $struk->load([
            'pelanggan',
            'teknisi',
            'kerumitan',
            'persetujuan.sparepartDiagnosa.sparepart',
            'persetujuan.risikoUnit.sparepart',
        ]);

        $persetujuanAktif = $struk->persetujuan()
            ->where('status_pengajuan', 'aktif')
            ->latest('versi')
            ->firstOrFail();

        return view('persetujuan.show', compact('struk', 'persetujuanAktif'));
    }

    /**
     * Eksekusi persetujuan oleh Pelanggan atau Admin (mewakili).
     */
    public function store(Request $request, Struk $struk)
    {
        Gate::authorize('persetujuan', $struk);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'cara' => ['nullable', 'in:pelanggan,diwakili_admin'],
            'saluran_komunikasi' => ['nullable', 'in:telepon,whatsapp,langsung'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'setuju_ku' => ['nullable', 'boolean'],
        ]);

        $cara = $request->user()->isAdmin() ? 'diwakili_admin' : 'pelanggan';
        $setujuKu = $request->boolean('setuju_ku', true);
        $saluran = $request->input('saluran_komunikasi');

        $this->approvalService->prosesPersetujuan(
            $struk,
            $request->user(),
            $validated['keputusan'],
            $cara,
            $validated['catatan'] ?? null,
            $setujuKu,
            $saluran
        );

        $statusMsg = $validated['keputusan'] === 'setuju' ? 'disetujui' : 'dibatalkan / ditolak';

        return redirect()->route('struk.show', $struk)
            ->with('success', "Keputusan persetujuan berhasil disimpan ({$statusMsg}).");
    }
}
