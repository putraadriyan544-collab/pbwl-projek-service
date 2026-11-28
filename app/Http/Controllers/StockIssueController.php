<?php

namespace App\Http\Controllers;

use App\Models\PenggunaanSparepartDiluarDiagnosa;
use App\Models\SparepartDiagnosa;
use App\Models\Struk;
use App\Services\StockService;
use Illuminate\Http\Request;

class StockIssueController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Keluarkan sparepart diagnosa untuk perbaikan unit (Bagian 8).
     */
    public function keluarkanDiagnosa(Request $request, Struk $struk, SparepartDiagnosa $sparepartDiagnosa)
    {
        $user = $request->user();
        $isAssigned = $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;

        if (! $isAssigned && ! $user->isAdmin()) {
            abort(403, 'Hanya teknisi yang ditugaskan atau admin yang dapat mengeluarkan sparepart.');
        }

        if ((int) $sparepartDiagnosa->id_struk !== (int) $struk->id) {
            abort(404, 'Sparepart tidak sesuai dengan struk service.');
        }

        $this->stockService->keluarkanStokDiagnosa($sparepartDiagnosa->id, $user->id);

        return redirect()->route('struk.show', $struk)
            ->with('success', "Sparepart {$sparepartDiagnosa->sparepart->nama_sparepart} berhasil dikeluarkan dari stok.");
    }

    /**
     * Kembalikan sparepart diagnosa yang batal digunakan ke stok (Bagian 10B).
     */
    public function kembalikanDiagnosa(Request $request, Struk $struk, SparepartDiagnosa $sparepartDiagnosa)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengonfirmasi pengembalian sparepart ke stok.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $this->stockService->kembalikanKeStok(
            $sparepartDiagnosa->id_sparepart,
            $sparepartDiagnosa->jumlah,
            $validated['alasan'],
            $request->user()->id,
            $struk->id,
            $sparepartDiagnosa->id
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', "Sparepart {$sparepartDiagnosa->sparepart->nama_sparepart} berhasil dikembalikan ke stok.");
    }

    /**
     * Keluarkan sparepart dari laporan kerusakan luar diagnosa (Bagian 8).
     */
    public function keluarkanLuarDiagnosa(Request $request, Struk $struk, PenggunaanSparepartDiluarDiagnosa $penggunaan)
    {
        $user = $request->user();
        $isAssigned = $user->isTeknisi() && (int) $struk->id_teknisi === (int) $user->id;

        if (! $isAssigned && ! $user->isAdmin()) {
            abort(403, 'Hanya teknisi yang ditugaskan atau admin yang dapat mengeluarkan sparepart.');
        }

        $this->stockService->keluarkanStokLuarDiagnosa($penggunaan->id, $user->id);

        return redirect()->route('struk.show', $struk)
            ->with('success', "Sparepart {$penggunaan->sparepart->nama_sparepart} untuk penanganan kerusakan berhasil dikeluarkan.");
    }

    /**
     * Kembalikan sparepart luar diagnosa ke stok (Bagian 10B).
     */
    public function kembalikanLuarDiagnosa(Request $request, Struk $struk, PenggunaanSparepartDiluarDiagnosa $penggunaan)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengonfirmasi pengembalian sparepart ke stok.');
        }

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $this->stockService->kembalikanKeStok(
            $penggunaan->id_sparepart,
            $penggunaan->jumlah,
            $validated['alasan'],
            $request->user()->id,
            $struk->id,
            null,
            $penggunaan->id
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', "Sparepart {$penggunaan->sparepart->nama_sparepart} berhasil dikembalikan ke stok.");
    }
}
