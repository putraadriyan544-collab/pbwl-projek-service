<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteStrukRequest;
use App\Http\Requests\StoreStrukRequest;
use App\Models\Akun;
use App\Models\Pengaturan;
use App\Models\Struk;
use App\Services\ReceiptService;
use App\Services\ServiceCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StrukController extends Controller
{
    public function __construct(
        protected ReceiptService $receiptService,
        protected ServiceCalculator $calculator
    ) {}

    /**
     * Tampilkan daftar struk service sesuai hak akses dan filter.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Struk::class);
        $user = $request->user();

        $query = Struk::query()->with(['pelanggan', 'teknisi', 'kerumitan']);

        // Scoping hak akses (Bagian 2)
        if ($user->isTeknisi()) {
            $query->where('id_teknisi', $user->id);
        } elseif ($user->isPelanggan()) {
            $query->where('id_pelanggan', $user->id);
        }

        // Filter pencarian
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('kode_service', 'like', "%{$search}%")
                    ->orWhere('merek_tipe', 'like', "%{$search}%")
                    ->orWhere('keluhan', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', function ($sub) use ($search) {
                        $sub->where('nama_pengguna', 'like', "%{$search}%")
                            ->orWhere('nomor_telepon', 'like', "%{$search}%");
                    });
            });
        }

        // Filter tahapan
        if ($request->filled('tahapan')) {
            $query->where('tahapan', $request->input('tahapan'));
        }

        // Filter status pengerjaan
        if ($request->filled('status')) {
            $query->where('status_pengerjaan', $request->input('status'));
        }

        // Filter jenis service
        if ($request->filled('jenis')) {
            $query->where('jenis_service', $request->input('jenis'));
        }

        $struks = $query->latest('id')->paginate(10)->withQueryString();

        return view('struk.index', compact('struks'));
    }

    /**
     * Tampilkan form pembuatan struk penerimaan baru (Hanya Admin).
     */
    public function create()
    {
        Gate::authorize('create', Struk::class);

        $pelanggans = Akun::where('role', 'pelanggan')
            ->where('aktif', true)
            ->orderBy('nama_pengguna')
            ->get();

        $teknisis = Akun::where('role', 'teknisi')
            ->where('aktif', true)
            ->with('jabatan')
            ->orderBy('id_jabatan', 'desc')
            ->orderBy('nama_pengguna')
            ->get();

        $pengaturan = Pengaturan::firstOrCreate(['id' => 1], [
            'persen_biaya_diagnosa' => 3,
            'ketentuan_pengambilan' => 'Unit yang telah selesai diservice wajib diambil oleh pelanggan sesuai kesepakatan.',
        ]);

        return view('struk.create', compact('pelanggans', 'teknisis', 'pengaturan'));
    }

    /**
     * Simpan struk penerimaan baru ke database.
     */
    public function store(StoreStrukRequest $request)
    {
        Gate::authorize('create', Struk::class);

        $result = $this->receiptService->createReceipt($request->validated(), $request->user()->id);

        $message = "Struk penerimaan unit {$result['struk']->kode_service} berhasil dibuat.";
        if ($result['is_new_customer']) {
            session()->flash('temp_password', $result['temp_password']);
            session()->flash('new_username', $result['struk']->pelanggan->username);
            $message .= " Akun baru pelanggan berhasil dibuat dengan password sementara.";
        }

        return redirect()->route('struk.cetak', $result['struk']->id)
            ->with('success', $message);
    }

    /**
     * Tampilkan detail struk.
     */
    public function show(Struk $struk)
    {
        Gate::authorize('view', $struk);

        $struk->load([
            'pelanggan',
            'teknisi.jabatan',
            'admin',
            'kerumitan',
            'diagnosa',
            'persetujuan',
            'pembayaran',
            'penugasanTeknisi.teknisi',
            'riwayatAktivitas.akun',
            'sparepartDiagnosa.sparepart',
            'risikoUnit',
            'hasilKeuangan',
            'pembagianTeknisi.teknisi',
            'kepastianSparepart.sparepart',
            'kepastianSparepart.admin',
            'penyesuaianTagihan',
            'kerusakanDiluarDiagnosa.kategoriKerusakan',
        ]);

        $kalkulasi = $this->calculator->calculateCompletion($struk);

        return view('struk.show', compact('struk', 'kalkulasi'));
    }

    /**
     * Tampilkan struk yang siap dicetak (Bagian 3).
     */
    public function cetak(Struk $struk)
    {
        Gate::authorize('view', $struk);

        $struk->load(['pelanggan', 'teknisi', 'admin']);

        return view('struk.cetak', compact('struk'));
    }

    /**
     * Hapus struk penerimaan yang salah input (Hanya Admin, syarat ketat Bagian 10 & Test K).
     */
    public function destroy(DeleteStrukRequest $request, Struk $struk)
    {
        Gate::authorize('delete', $struk);

        $this->receiptService->deleteReceipt(
            $request->user(),
            $struk,
            $request->validated('alasan')
        );

        return redirect()->route('struk.index')
            ->with('success', "Struk {$struk->kode_service} berhasil dihapus (soft delete) dengan alasan: {$request->validated('alasan')}");
    }

    /**
     * Tampilkan daftar struk yang telah dihapus (Hanya Admin).
     */
    public function terhapus(Request $request)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang dapat melihat riwayat struk terhapus.');
        }

        $struks = Struk::onlyTrashed()
            ->with(['pelanggan', 'teknisi', 'adminPenghapus'])
            ->latest('deleted_at')
            ->paginate(15);

        return view('struk.terhapus', compact('struks'));
    }
}
