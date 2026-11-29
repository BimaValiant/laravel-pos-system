<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShiftController extends Controller
{
    /**
     * Halaman shift kasir: buka/tutup kas dan riwayat shift.
     */
    public function index(): View
    {
        $user = Auth::user();

        $openShift = Shift::query()
            ->where('user_id', $user->id)
            ->whereNull('closed_at')
            ->latest('opened_at')
            ->first();

        $historyQuery = Shift::query()->with('user')->latest('opened_at');
        if (! $user->isAdmin()) {
            $historyQuery->where('user_id', $user->id);
        }
        $history = $historyQuery->limit(20)->get();

        $summary = $openShift?->cashSummary();

        return view('shift.index', compact('openShift', 'history', 'summary'));
    }

    /**
     * Buka shift kasir baru dengan modal awal.
     */
    public function open(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'opening_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $existing = Shift::query()
            ->where('user_id', $user->id)
            ->whereNull('closed_at')
            ->exists();

        if ($existing) {
            return back()->withErrors(['shift' => 'Anda masih memiliki shift yang belum ditutup.']);
        }

        Shift::create([
            'user_id' => $user->id,
            'opening_cash' => $validated['opening_cash'],
            'opened_at' => now(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('shift.index')->with('status', 'Shift kasir berhasil dibuka.');
    }

    /**
     * Tutup shift dan simpan perhitungan kas fisik.
     */
    public function close(Request $request, Shift $shift): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isAdmin() && (int) $shift->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($shift->closed_at !== null) {
            return back()->withErrors(['shift' => 'Shift ini sudah ditutup.']);
        }

        $validated = $request->validate([
            'closing_cash_actual' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $summary = $shift->cashSummary();
        $expected = $summary['expected_cash'];
        $actual = (float) $validated['closing_cash_actual'];

        $shift->update([
            'expected_cash' => $expected,
            'closing_cash_actual' => $actual,
            'cash_difference' => $actual - $expected,
            'closed_at' => now(),
            'notes' => $validated['notes'] ?? $shift->notes,
        ]);

        return redirect()->route('shift.index')->with('status', 'Shift berhasil ditutup. Selisih kas: Rp' . number_format($actual - $expected, 0, ',', '.'));
    }
}
