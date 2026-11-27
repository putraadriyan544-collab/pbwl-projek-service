<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenyesuaianStokRequest;
use App\Http\Requests\StoreSparepartRequest;
use App\Http\Requests\UpdateSparepartRequest;
use App\Models\Sparepart;
use App\Services\SparepartService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SparepartController extends Controller
{
    public function __construct(
        protected SparepartService $sparepartService,
        protected StockService $stockService
    ) {}

    /**
     * Display a listing of the resource (Modul 3).
     * Admin & Teknisi boleh melihat (Teknisi tanpa harga_beli).
     */
    public function index(Request $request): View
    {
        $query = Sparepart::query();

        // Pencarian dengan grouping kondisi agar tidak bocor
        $query->when($request->filled('q'), function ($q) use ($request) {
            $search = '%'.$request->input('q').'%';
            $q->where('nama_sparepart', 'like', $search);
        });

        // Filter status aktif
        $query->when($request->filled('status'), function ($q) use ($request) {
            $q->where('aktif', $request->input('status') === 'aktif');
        });

        // Filter ketersediaan stok
        $query->when($request->filled('stok_filter'), function ($q) use ($request) {
            if ($request->input('stok_filter') === 'habis') {
                $q->where('stok', '<=', 0);
            } elseif ($request->input('stok_filter') === 'kritis') {
                $q->where('stok', '>', 0)->where('stok', '<=', 2);
            } elseif ($request->input('stok_filter') === 'tersedia') {
                $q->where('stok', '>', 2);
            }
        });

        $spareparts = $query->orderBy('nama_sparepart', 'asc')->paginate(10)->withQueryString();

        return view('sparepart.index', compact('spareparts'));
    }

    /**
     * Show the form for creating a new resource (Admin only).
     */
    public function create(): View
    {
        Gate::authorize('kelola-sparepart');

        return view('sparepart.create');
    }

    /**
     * Store a newly created resource in storage (Admin only).
     */
    public function store(StoreSparepartRequest $request): RedirectResponse
    {
        Gate::authorize('kelola-sparepart');

        $sparepart = $this->sparepartService->createSparepart(
            $request->validated(),
            $request->user()->id
        );

        return redirect()->route('sparepart.show', $sparepart)
            ->with('success', "Sparepart {$sparepart->nama_sparepart} berhasil ditambahkan.");
    }

    /**
     * Display the specified resource.
     */
    public function show(Sparepart $sparepart): View
    {
        // Riwayat mutasi stok dengan eager loading akun pengubah
        $mutasiStok = $sparepart->mutasiStok()
            ->with('akun')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('sparepart.show', compact('sparepart', 'mutasiStok'));
    }

    /**
     * Show the form for editing the specified resource (Admin only).
     */
    public function edit(Sparepart $sparepart): View
    {
        Gate::authorize('kelola-sparepart');

        return view('sparepart.edit', compact('sparepart'));
    }

    /**
     * Update the specified resource in storage (Admin only).
     */
    public function update(UpdateSparepartRequest $request, Sparepart $sparepart): RedirectResponse
    {
        Gate::authorize('kelola-sparepart');

        $this->sparepartService->updateSparepart($sparepart, $request->validated());

        return redirect()->route('sparepart.show', $sparepart)
            ->with('success', "Data sparepart {$sparepart->nama_sparepart} berhasil diperbarui.");
    }

    /**
     * Remove the specified resource from storage (Admin only).
     */
    public function destroy(Request $request, Sparepart $sparepart): RedirectResponse
    {
        Gate::authorize('kelola-sparepart');

        $result = $this->sparepartService->deleteOrDeactivate(
            $request->user(),
            $sparepart,
            $request->input('alasan')
        );

        return redirect()->route('sparepart.index')
            ->with('success', $result['message']);
    }

    /**
     * Penyesuaian stok atau penambahan stok barang masuk (Admin only).
     */
    public function penyesuaianStok(PenyesuaianStokRequest $request, Sparepart $sparepart): RedirectResponse
    {
        Gate::authorize('kelola-sparepart');

        $adminId = $request->user()->id;
        $jenisAksi = $request->input('jenis_aksi');
        $alasan = $request->input('alasan');

        if ($jenisAksi === 'tambah') {
            $jumlah = (int) $request->input('jumlah');
            $this->stockService->tambahStok($sparepart->id, $jumlah, $alasan, $adminId);
            $msg = "Berhasil menambahkan {$jumlah} unit stok untuk {$sparepart->nama_sparepart}.";
        } else {
            $stokTujuan = (int) $request->input('stok_tujuan');
            $this->stockService->penyesuaianStok($sparepart->id, $stokTujuan, $alasan, $adminId);
            $msg = "Berhasil menyesuaikan stok {$sparepart->nama_sparepart} menjadi {$stokTujuan} unit.";
        }

        return redirect()->route('sparepart.show', $sparepart)->with('success', $msg);
    }
}
