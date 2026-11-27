<?php

namespace App\Http\Controllers;

use App\Models\Struk;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Catat pembayaran DP oleh Admin (Bagian 8).
     */
    public function storeDp(Request $request, Struk $struk)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya admin yang berhak mencatat pembayaran DP.');
        }

        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->paymentService->catatDp(
            $struk,
            $request->user(),
            (int) $validated['jumlah'],
            $validated['metode'],
            $validated['catatan'] ?? null
        );

        return redirect()->route('struk.show', $struk)
            ->with('success', 'Pembayaran DP berhasil dicatat.');
    }
}
