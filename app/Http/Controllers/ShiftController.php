<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            ->with(['cashMovements.user'])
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

    /**
     * Catat kas masuk/keluar selama shift aktif.
     */
    public function addMovement(Request $request, Shift $shift): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isAdmin() && (int) $shift->user_id !== (int) $user->id) {
            abort(403);
        }

        if ($shift->closed_at !== null) {
            return back()->withErrors(['shift' => 'Shift sudah ditutup, tidak bisa menambah pergerakan kas.']);
        }

        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string|max:500',
        ]);

        $shift->cashMovements()->create([
            'user_id' => $user->id,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'note' => $validated['note'] ?? null,
        ]);

        $label = $validated['type'] === 'in' ? 'Kas masuk' : 'Kas keluar';

        return redirect()->route('shift.index')->with('status', $label . ' berhasil dicatat.');
    }

    /**
     * Export riwayat shift ke CSV (Excel-friendly).
     */
    public function export(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $tz = config('app.local_timezone', 'Asia/Jakarta');

        $query = Shift::query()->with('user')->latest('opened_at');
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }
        $shifts = $query->get();

        $filename = 'laporan-shift-' . now($tz)->format('Ymd-His') . '.csv';
        $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $fmtDate = function ($date) use ($tz) {
            if (! $date) return '-';
            try { return \Carbon\Carbon::parse($date)->timezone($tz)->format('d/m/Y H:i'); } catch (\Throwable $e) { return '-'; }
        };

        return response()->streamDownload(function () use ($shifts, $rupiah, $fmtDate) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $delim = ';';

            fputcsv($out, ['LAPORAN SHIFT KASIR - PAVILLON NOIR'], $delim);
            fputcsv($out, ['Total Shift', $shifts->count()], $delim);
            fputcsv($out, [], $delim);

            fputcsv($out, [
                'No', 'Shift ID', 'Kasir', 'Dibuka', 'Ditutup', 'Status',
                'Modal Awal', 'Penjualan Tunai', 'Kas Masuk', 'Kas Keluar',
                'Kas Diharapkan', 'Uang Fisik Aktual', 'Selisih',
                'Total Non-Tunai', 'Total Omset', 'Jumlah Transaksi', 'Catatan'
            ], $delim);

            $no = 1;
            foreach ($shifts as $shift) {
                $s = $shift->cashSummary();
                fputcsv($out, [
                    $no++,
                    $shift->id,
                    $shift->user?->name ?? '-',
                    $fmtDate($shift->opened_at),
                    $fmtDate($shift->closed_at),
                    $shift->isOpen() ? 'Aktif' : 'Ditutup',
                    $rupiah($shift->opening_cash),
                    $rupiah($s['cash_sales']),
                    $rupiah($s['cash_in']),
                    $rupiah($s['cash_out']),
                    $rupiah($s['expected_cash']),
                    $shift->closing_cash_actual !== null ? $rupiah($shift->closing_cash_actual) : '-',
                    $shift->cash_difference !== null ? $rupiah($shift->cash_difference) : '-',
                    $rupiah($s['non_cash_sales']),
                    $rupiah($s['total_sales']),
                    $s['transaction_count'],
                    $shift->notes ?: '-',
                ], $delim);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
