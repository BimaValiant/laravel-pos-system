<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PosSettingService;
use Illuminate\View\View;

/**
 * Controller untuk menampilkan riwayat transaksi dan detail struk pembayaran.
 */
class TransaksiController extends Controller
{
    /**
     * Menampilkan daftar riwayat seluruh transaksi.
     *
     * @return View
     */
    public function index(PosSettingService $posSettings): View
    {
        $settings = $posSettings->all();
        $transactions = Transaction::with(['user', 'details.product'])->latest()->get();

        $timezone = config('app.local_timezone', 'Asia/Jakarta');
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();

        $totalTransactions = $transactions->count();
        $todayTransactions = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])->count();
        $totalRevenue = Transaction::sum('total_amount');
        $todayRevenue = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])->sum('total_amount');
        $completedCount = Transaction::where('status', 'Completed')->count();
        $pendingCount = Transaction::where('status', 'Pending')->count();

        return view('transaksi', compact(
            'transactions',
            'totalTransactions',
            'todayTransactions',
            'totalRevenue',
            'todayRevenue',
            'completedCount',
            'pendingCount',
            'settings'
        ));
    }

    /**
     * Menampilkan rincian struk untuk satu transaksi.
     *
     * @param Transaction $transaction
     * @return View|\Illuminate\Http\JsonResponse
     */
    public function show(Transaction $transaction, PosSettingService $posSettings)
    {
        $transaction->load(['user', 'details.product']);
        $settings = $posSettings->all();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json($transaction);
        }

        return view('struk', compact('transaction', 'settings'));
    }
}