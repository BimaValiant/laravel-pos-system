<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Services\PosSettingService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller untuk menampilkan ringkasan statistik operasional restoran.
 */
class DasborController extends Controller
{
    /**
     * Pilihan periode ringkasan yang didukung dashboard.
     *
     * @var array<string, string>
     */
    private const PERIODS = [
        'today' => 'Hari Ini',
        '7days' => '7 Hari Terakhir',
        'month' => 'Bulan Ini',
    ];

    /**
     * Menampilkan halaman dashboard utama.
     *
     * Periode ringkasan dapat dipilih lewat query string `period`
     * (today | 7days | month) dan memengaruhi kartu pendapatan,
     * transaksi, serta daftar transaksi terbaru.
     *
     * @return View
     */
    public function index(Request $request, PosSettingService $posSettings): View
    {
        $settings = $posSettings->all();
        $period = (string) $request->query('period', 'today');

        if (! array_key_exists($period, self::PERIODS)) {
            $period = 'today';
        }

        $localTimezone = config('app.local_timezone', 'Asia/Jakarta');

        $startDate = $this->periodStart($period, $localTimezone);
        $endDate = now($localTimezone)->endOfDay();

        // Timestamp tersimpan dalam UTC, jadi batas hari lokal dikonversi dulu.
        $startUtc = $startDate->copy()->utc();
        $endUtc = $endDate->copy()->utc();

        $periodRevenue = Transaction::whereBetween('created_at', [$startUtc, $endUtc])
            ->sum('total_amount');
        $periodTransactions = Transaction::whereBetween('created_at', [$startUtc, $endUtc])
            ->count();

        $totalProducts = Product::count();
        $lowStockProducts = Product::where('stock', '<=', 10)->get();
        $recentTransactions = Transaction::with(['user', 'details.product'])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->latest()
            ->take(6)
            ->get();
        $totalCategories = \App\Models\Category::count();
        $totalRevenue = Transaction::sum('total_amount');

        $periodLabel = self::PERIODS[$period];

        return view('dasbor', compact(
            'period',
            'periodLabel',
            'startDate',
            'endDate',
            'periodRevenue',
            'periodTransactions',
            'totalProducts',
            'lowStockProducts',
            'recentTransactions',
            'totalCategories',
            'totalRevenue',
            'settings'
        ));
    }

    /**
     * Menentukan tanggal awal periode ringkasan pada zona waktu restoran.
     */
    private function periodStart(string $period, string $timezone): CarbonInterface
    {
        return match ($period) {
            '7days' => now($timezone)->subDays(6)->startOfDay(),
            'month' => now($timezone)->startOfMonth(),
            default => now($timezone)->startOfDay(),
        };
    }
}
