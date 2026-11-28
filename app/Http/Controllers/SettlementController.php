<?php

namespace App\Http\Controllers;

use App\Models\Struk;
use App\Models\PenyesuaianTagihan;
use App\Services\ServiceCalculator;
use App\Services\SettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function __construct(
        protected ServiceCalculator $calculator,
        protected SettlementService $settlementService
    ) {}

    /**
     * Tampilkan halaman pelunasan dan penyerahan unit (Hanya Admin).
     */
    public function showPelunasan(Struk $struk): View
    {
        $this->authorize('update', $struk);

        $struk->load([
            'pelanggan',
            'teknisi',
            'persetujuanAktif',
            'sparepartDiagnosa.sparepart',
            'kerusakanDiluarDiagnosa.kategoriKerusakan',
            'kerusakanDiluarDiagnosa.penggunaanSparepart.sparepart',
            'pembayaran',
            'penyesuaianTagihan',
            'penugasanTeknisi.teknisi',
        ]);

        $calc = $this->calculator->calculateCompletion($struk);

        // Ambil riwayat penugasan teknisi jika ada lebih dari 1
        $teknisiList = $struk->penugasanTeknisi()->with('teknisi')->get();

        return view('struk.pelunasan', compact('struk', 'calc', 'teknisiList'));
    }

    /**
     * Catat pembayaran pelunasan.
     */
    public function bayarPelunasan(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'jumlah' => 'required|integer|min:1',
            'metode' => 'required|string|max:50',
            'catatan' => 'nullable|string|max:255',
        ]);

        try {
            $this->settlementService->bayarPelunasan(
                $struk,
                $request->user(),
                $validated['jumlah'],
                $validated['metode'],
                $validated['catatan'] ?? null
            );

            return redirect()->route('struk.pelunasan', $struk)
                ->with('success', 'Pembayaran pelunasan berhasil dicatat.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Catat pengembalian kelebihan bayar.
     */
    public function kembalikanKelebihan(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'jumlah' => 'required|integer|min:1',
            'metode' => 'required|string|max:50',
            'catatan' => 'nullable|string|max:255',
        ]);

        try {
            $this->settlementService->kembalikanKelebihan(
                $struk,
                $request->user(),
                $validated['jumlah'],
                $validated['metode'],
                $validated['catatan'] ?? null
            );

            return redirect()->route('struk.pelunasan', $struk)
                ->with('success', 'Pengembalian dana kelebihan bayar berhasil dicatat.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Tambah penyesuaian tagihan (potongan harga).
     */
    public function tambahPotongan(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'nominal' => 'required|integer|min:1',
            'alasan' => 'required|string|max:255',
            'bukti_persetujuan' => 'nullable|string|max:255',
        ]);

        try {
            $this->settlementService->tambahPenyesuaianTagihan(
                $struk,
                $request->user(),
                $validated['nominal'],
                $validated['alasan'],
                $validated['bukti_persetujuan']
            );

            return redirect()->route('struk.pelunasan', $struk)
                ->with('success', 'Potongan tagihan berhasil ditambahkan.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Batalkan potongan tagihan.
     */
    public function batalkanPotongan(Request $request, Struk $struk, PenyesuaianTagihan $penyesuaian): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'alasan_pembatalan' => 'required|string|max:255',
        ]);

        try {
            $this->settlementService->batalkanPenyesuaianTagihan(
                $penyesuaian,
                $request->user(),
                $validated['alasan_pembatalan']
            );

            return redirect()->route('struk.pelunasan', $struk)
                ->with('success', 'Potongan tagihan berhasil dibatalkan.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Tutup struk sebagai SELESAI.
     */
    public function tutupSelesai(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $pembagianTeknisi = $request->input('pembagian_teknisi', []);

        try {
            $this->settlementService->tutupSelesai(
                $struk,
                $request->user(),
                $pembagianTeknisi
            );

            return redirect()->route('struk.show', $struk)
                ->with('success', 'Struk berhasil ditutup selesai. Masa garansi unit telah aktif.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Tampilkan formulir Penutupan Manual.
     */
    public function showTutupManual(Struk $struk): View
    {
        $this->authorize('update', $struk);

        $struk->load([
            'pelanggan',
            'teknisi',
            'sparepartDiagnosa' => fn ($q) => $q->whereNotNull('waktu_dikeluarkan'),
            'sparepartDiagnosa.sparepart',
            'kerusakanDiluarDiagnosa.penggunaanSparepart.sparepart',
            'pembayaran',
            'penugasanTeknisi.teknisi',
        ]);

        $dpDibayar = (int) $struk->pembayaran()->where('jenis', 'dp')->sum('jumlah');

        return view('struk.tutup_manual', compact('struk', 'dpDibayar'));
    }

    /**
     * Eksekusi Penutupan Manual.
     */
    public function tutupManual(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'target_tahapan' => 'required|in:dibatalkan,tidak_dapat_diperbaiki',
            'nominal' => 'required|integer|min:0',
            'alasan' => 'required|string|max:500',
            'bagian_teknisi' => 'required',
            'bagian_toko' => 'required|integer|min:0',
            'sparepart_diagnosa' => 'nullable|array',
            'sparepart_kerusakan' => 'nullable|array',
        ]);

        try {
            $sparepartActions = [
                'diagnosa' => $validated['sparepart_diagnosa'] ?? [],
                'luar_diagnosa' => $validated['sparepart_kerusakan'] ?? [],
            ];

            $this->settlementService->tutupManual(
                $struk,
                $request->user(),
                $validated['target_tahapan'],
                $validated['nominal'],
                $validated['alasan'],
                $validated['bagian_teknisi'],
                $validated['bagian_toko'],
                $sparepartActions
            );

            return redirect()->route('struk.show', $struk)
                ->with('success', "Penutupan manual ({$validated['target_tahapan']}) berhasil diproses.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Eksekusi Koreksi Keuangan pada struk tertutup (Hanya Admin).
     */
    public function koreksiKeuangan(Request $request, Struk $struk): RedirectResponse
    {
        $this->authorize('update', $struk);

        $validated = $request->validate([
            'selisih_total_tagihan' => 'required|integer',
            'selisih_teknisi' => 'required|integer',
            'selisih_toko' => 'required|integer',
            'alasan' => 'required|string|max:500',
            'id_teknisi' => 'nullable|integer',
        ]);

        try {
            $this->settlementService->tambahKoreksiKeuangan(
                $struk,
                $request->user(),
                $validated['selisih_total_tagihan'],
                $validated['selisih_teknisi'],
                $validated['selisih_toko'],
                $validated['alasan'],
                $validated['id_teknisi'] ?? null
            );

            return redirect()->route('struk.show', $struk)
                ->with('success', 'Catatan koreksi keuangan berhasil disimpan.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
