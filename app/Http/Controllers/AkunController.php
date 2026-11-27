<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAkunRequest;
use App\Http\Requests\UpdateAkunRequest;
use App\Models\Akun;
use App\Models\Jabatan;
use App\Services\AkunService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function __construct(
        protected AkunService $akunService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Akun::class);

        $query = Akun::with('jabatan');

        // Modul 3: Filter kondisional dengan when() dan pencarian aman
        $query->when($request->filled('q'), function ($q) use ($request) {
            $search = '%'.$request->input('q').'%';
            $q->where(function ($inner) use ($search) {
                $inner->where('nama_pengguna', 'like', $search)
                    ->orWhere('username', 'like', $search)
                    ->orWhere('nomor_telepon', 'like', $search);
            });
        });

        $query->when($request->filled('role'), function ($q) use ($request) {
            $q->where('role', $request->input('role'));
        });

        $query->when($request->filled('status'), function ($q) use ($request) {
            $q->where('aktif', $request->input('status') === 'aktif');
        });

        $akuns = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        return view('akun.index', compact('akuns'));
    }

    public function create(): View
    {
        $this->authorize('create', Akun::class);

        $jabatans = Jabatan::all();

        return view('akun.create', compact('jabatans'));
    }

    public function store(StoreAkunRequest $request): RedirectResponse
    {
        $this->authorize('create', Akun::class);

        // Mass assignment via validated attributes only (Modul 3)
        $validated = $request->validated();
        $validated['wajib_ganti_password'] = true; // Akun baru wajib ganti password

        $akun = $this->akunService->createAkun($validated);

        return redirect()->route('akun.index')
            ->with('success', "Akun {$akun->nama_pengguna} ({$akun->role}) berhasil dibuat.");
    }

    public function show(Akun $akun): RedirectResponse
    {
        return redirect()->route('akun.edit', $akun);
    }

    public function edit(Akun $akun): View
    {
        $this->authorize('update', $akun);

        $jabatans = Jabatan::all();

        return view('akun.edit', compact('akun', 'jabatans'));
    }

    public function update(UpdateAkunRequest $request, Akun $akun): RedirectResponse
    {
        $this->authorize('update', $akun);

        $this->akunService->updateAkun($akun, $request->validated());

        return redirect()->route('akun.index')
            ->with('success', "Data akun {$akun->nama_pengguna} berhasil diperbarui.");
    }

    public function destroy(Request $request, Akun $akun): RedirectResponse
    {
        $this->authorize('delete', $akun);

        $result = $this->akunService->deleteOrDeactivate(
            $request->user(),
            $akun,
            $request->input('alasan')
        );

        return redirect()->route('akun.index')
            ->with('success', $result['message']);
    }
}
