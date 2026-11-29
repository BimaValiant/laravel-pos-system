<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller untuk Layar Dapur (Kitchen Display System / KDS).
 * Mengatur antrean pesanan makanan & minuman secara real-time.
 */
class DapurController extends Controller
{
    /**
     * Menampilkan antrean pesanan aktif di dapur untuk hari operasional (WIB).
     * Pesanan diurutkan dari yang paling lama masuk (FIFO / First In First Out).
     *
     * @return View
     */
    public function index(): View
    {
        $timezone = config('app.local_timezone', 'Asia/Jakarta');
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();

        // Pesanan aktif yang perlu diproses dapur: 'menunggu' atau 'dimasak'
        $orders = Transaction::with(['details.product.category', 'user'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->whereIn('status_dapur', ['menunggu', 'dimasak'])
            ->orderBy('created_at', 'asc')
            ->get();

        // Riwayat pesanan yang sudah 'siap_saji' hari ini (10 terakhir)
        $completedOrders = Transaction::with(['details.product', 'user'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'siap_saji')
            ->latest('updated_at')
            ->take(12)
            ->get();

        $menungguCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'menunggu')
            ->count();

        $dimasakCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'dimasak')
            ->count();

        $siapSajiCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'siap_saji')
            ->count();

        return view('dapur', compact('orders', 'completedOrders', 'menungguCount', 'dimasakCount', 'siapSajiCount'));
    }

    /**
     * Endpoint API JSON untuk polling / auto-refresh tiap 5 detik tanpa reload halaman.
     *
     * @return JsonResponse
     */
    public function data(): JsonResponse
    {
        $timezone = config('app.local_timezone', 'Asia/Jakarta');
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();
        $currentTime = now($timezone);

        $orders = Transaction::with(['details.product.category'])
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->whereIn('status_dapur', ['menunggu', 'dimasak'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (Transaction $t) use ($currentTime, $timezone) {
                $localCreated = $t->created_at ? $t->created_at->copy()->timezone($timezone) : $currentTime;
                $elapsedMinutes = (int) $localCreated->diffInMinutes($currentTime);

                return [
                    'id' => $t->id,
                    'invoice_number' => $t->invoice_number,
                    'invoice_short' => substr($t->invoice_number, -6),
                    'order_type' => $t->order_type ?? 'Dine In',
                    'customer_name' => $t->customer_name ?: 'Tamu Restoran',
                    'table_number' => $t->table_number ?: ($t->order_type === 'Take Away' ? 'Take Away' : 'Meja 01'),
                    'status_dapur' => $t->status_dapur ?: 'menunggu',
                    'notes' => $t->notes,
                    'time' => $localCreated->format('H:i'),
                    'elapsed_minutes' => $elapsedMinutes,
                    'is_late' => $elapsedMinutes >= 15,
                    'items_count' => (int) $t->details->sum('qty'),
                    'items' => $t->details->map(function ($d) {
                        return [
                            'name' => $d->product->name ?? 'Menu',
                            'qty' => (int) $d->qty,
                            'category' => $d->product->category->name ?? 'Menu',
                        ];
                    }),
                ];
            });

        $menungguCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'menunggu')
            ->count();

        $dimasakCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'dimasak')
            ->count();

        $siapSajiCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('status_dapur', 'siap_saji')
            ->count();

        return response()->json([
            'success' => true,
            'timestamp' => $currentTime->format('H:i:s'),
            'counts' => [
                'menunggu' => $menungguCount,
                'dimasak' => $dimasakCount,
                'siap_saji' => $siapSajiCount,
                'total_active' => $orders->count(),
            ],
            'orders' => $orders,
        ]);
    }

    /**
     * Memperbarui status dapur suatu transaksi.
     * Alur status: 'menunggu' -> 'dimasak' -> 'siap_saji'.
     *
     * @param Request $request
     * @param Transaction $transaction
     * @return JsonResponse|RedirectResponse
     */
    public function updateStatus(Request $request, Transaction $transaction): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status' => 'nullable|string|in:menunggu,dimasak,siap_saji',
        ]);

        $newStatus = $request->input('status');

        if (!$newStatus) {
            $newStatus = match ($transaction->status_dapur) {
                'menunggu' => 'dimasak',
                'dimasak' => 'siap_saji',
                default => 'siap_saji',
            };
        }

        $transaction->update([
            'status_dapur' => $newStatus,
        ]);

        $statusLabels = [
            'menunggu' => 'Menunggu',
            'dimasak' => 'Sedang Dimasak',
            'siap_saji' => 'Siap Saji',
        ];

        $message = "Status pesanan #{$transaction->invoice_number} berhasil diubah menjadi: " . ($statusLabels[$newStatus] ?? $newStatus);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status_dapur' => $transaction->status_dapur,
                'id' => $transaction->id,
            ]);
        }

        return back()->with('success', $message);
    }
}
