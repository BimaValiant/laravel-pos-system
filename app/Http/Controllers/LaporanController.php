<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Services\PosSettingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Halaman laporan penjualan dengan filter.
     */
    public function index(Request $request, PosSettingService $posSettings): View
    {
        [$filters, $query] = $this->buildQuery($request);
        $settings = $posSettings->all();

        $transactions = (clone $query)->with(['user', 'details.product'])->latest()->get();

        $summary = [
            'total_transactions' => $transactions->count(),
            'total_revenue' => (float) $transactions->sum('total_amount'),
            'total_cash' => (float) $transactions->where('metode_pembayaran', 'Tunai')->sum('total_amount'),
            'total_non_cash' => (float) $transactions->where('metode_pembayaran', '!=', 'Tunai')->sum('total_amount'),
            'total_discount' => (float) $transactions->sum('discount'),
            'total_tax' => (float) $transactions->sum('tax'),
        ];

        $topProducts = DB::table('transaction_details')
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->join('products', 'products.id', '=', 'transaction_details.product_id')
            ->whereIn('transactions.id', $transactions->pluck('id')->all() ?: [0])
            ->select('products.name', DB::raw('SUM(transaction_details.qty) as qty'), DB::raw('SUM(transaction_details.subtotal) as revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();

        $cashiers = $request->user()->isAdmin()
            ? User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_KASIR])->orderBy('name')->get()
            : collect();

        return view('laporan.index', compact('transactions', 'summary', 'topProducts', 'filters', 'cashiers', 'settings'));
    }

    /**
     * Export laporan detail ke CSV (Excel-friendly: BOM + delimiter ';').
     */
    public function export(Request $request): StreamedResponse
    {
        [$filters, $query] = $this->buildQuery($request);
        $transactions = (clone $query)->with(['user', 'shift', 'details.product'])->latest()->get();

        $filename = 'laporan-detail-' . $filters['start_date'] . '-sd-' . $filters['end_date'] . '.csv';
        $tz = config('app.local_timezone', 'Asia/Jakarta');

        $rupiah = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
        $dateId = function ($date) use ($tz) {
            if (! $date) return '-';
            try { return \Carbon\Carbon::parse($date)->timezone($tz)->format('d/m/Y H:i'); } catch (\Throwable $e) { return '-'; }
        };

        $summary = [
            'total_transactions' => $transactions->count(),
            'gross' => (float) $transactions->sum('total_amount'),
            'discount' => (float) $transactions->sum('discount'),
            'tax' => (float) $transactions->sum('tax'),
            'cash' => (float) $transactions->where('metode_pembayaran', 'Tunai')->sum('total_amount'),
            'qris' => (float) $transactions->where('metode_pembayaran', 'QRIS')->sum('total_amount'),
            'debit' => (float) $transactions->where('metode_pembayaran', 'Debit / Transfer')->sum('total_amount'),
        ];
        $summary['net'] = $summary['gross']; // total_amount sudah net setelah diskon+pajak; tampilkan juga sebagai omzet bersih

        return response()->streamDownload(function () use ($transactions, $filters, $summary, $rupiah, $dateId, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            $delim = ';';

            // Ringkasan Periode
            fputcsv($out, ['LAPORAN PENJUALAN - PAVILLON NOIR'], $delim);
            fputcsv($out, ['Nama Outlet', 'Pavillon Noir'], $delim);
            fputcsv($out, ['Periode', $filters['start_date'] . ' s/d ' . $filters['end_date']], $delim);
            fputcsv($out, ['Total Transaksi', $summary['total_transactions']], $delim);
            fputcsv($out, ['Total Omzet Kotor (Subtotal)', $rupiah($transactions->sum('subtotal'))], $delim);
            fputcsv($out, ['Total Diskon', $rupiah($summary['discount'])], $delim);
            fputcsv($out, ['Total Pajak', $rupiah($summary['tax'])], $delim);
            fputcsv($out, ['Omzet Bersih', $rupiah($summary['net'])], $delim);
            fputcsv($out, ['Total Tunai', $rupiah($summary['cash'])], $delim);
            fputcsv($out, ['Total QRIS', $rupiah($summary['qris'])], $delim);
            fputcsv($out, ['Total Debit/Transfer', $rupiah($summary['debit'])], $delim);
            fputcsv($out, [], $delim);

            // Header detail
            fputcsv($out, [
                'No', 'Invoice', 'Tanggal', 'Waktu', 'Kasir', 'Shift ID', 'Shift Dibuka', 'Shift Ditutup',
                'Tipe Order', 'Pelanggan', 'No Meja', 'Metode Pembayaran', 'Status Transaksi', 'Status Dapur',
                'Nama Item', 'Qty', 'Harga Satuan', 'Subtotal Item',
                'Subtotal Transaksi', 'Diskon %', 'Diskon Nominal', 'Pajak %', 'Pajak Nominal',
                'Total Transaksi', 'Dibayar', 'Kembalian', 'Catatan'
            ], $delim);

            $no = 1;
            foreach ($transactions as $trx) {
                $details = $trx->details->isNotEmpty() ? $trx->details : [null];
                foreach ($details as $detail) {
                    fputcsv($out, [
                        $no++,
                        $trx->invoice_number,
                        $trx->created_at?->timezone($tz)->format('d/m/Y'),
                        $trx->created_at?->timezone($tz)->format('H:i:s'),
                        $trx->user?->name ?? '-',
                        $trx->shift_id ?: '-',
                        $dateId($trx->shift?->opened_at),
                        $dateId($trx->shift?->closed_at),
                        $trx->order_type ?? '-',
                        $trx->customer_name ?: '-',
                        $trx->table_number ?: '-',
                        $trx->metode_pembayaran ?? $trx->payment_method ?? '-',
                        $trx->status ?? '-',
                        $trx->status_dapur ?? '-',
                        $detail?->product?->name ?? '-',
                        $detail?->qty ?? 0,
                        $rupiah($detail?->price ?? 0),
                        $rupiah($detail?->subtotal ?? 0),
                        $rupiah($trx->subtotal),
                        ($trx->discount_percent ?? 0) . '%',
                        $rupiah($trx->discount),
                        ($trx->tax_percent ?? 0) . '%',
                        $rupiah($trx->tax),
                        $rupiah($trx->total_amount),
                        $rupiah($trx->paid_amount),
                        $rupiah($trx->change_amount),
                        $trx->notes ?: '-',
                    ], $delim);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Bangun filter dan query transaksi.
     */
    private function buildQuery(Request $request): array
    {
        $tz = config('app.local_timezone', 'Asia/Jakarta');
        $today = now($tz)->toDateString();

        $filters = [
            'start_date' => $request->query('start_date', $today),
            'end_date' => $request->query('end_date', $today),
            'kasir' => $request->query('kasir', ''),
            'payment_method' => $request->query('payment_method', ''),
        ];

        // Basic date validation fallback
        try {
            $start = Carbon::parse($filters['start_date'], $tz)->startOfDay();
        } catch (\Throwable $e) {
            $start = now($tz)->startOfDay();
            $filters['start_date'] = $start->toDateString();
        }
        try {
            $end = Carbon::parse($filters['end_date'], $tz)->endOfDay();
        } catch (\Throwable $e) {
            $end = now($tz)->endOfDay();
            $filters['end_date'] = $end->toDateString();
        }

        $query = Transaction::query()->whereBetween('created_at', [$start->copy()->utc(), $end->copy()->utc()]);

        if ($filters['kasir'] !== '' && $request->user()->isAdmin()) {
            $query->where('user_id', $filters['kasir']);
        } elseif (! $request->user()->isAdmin()) {
            // kasir hanya lihat miliknya sendiri? Riwayat shows all? let's keep same as riwayat: all for admin/kasir in group.
            // RiwayatController currently shows all transactions - I'll keep same scope.
        }

        if ($filters['payment_method'] !== '') {
            $query->where('metode_pembayaran', $filters['payment_method']);
        }

        return [$filters, $query];
    }
}
