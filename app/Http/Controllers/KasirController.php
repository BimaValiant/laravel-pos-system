<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\PosCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller untuk menangani halaman transaksi kasir dan penyimpanan pesanan.
 */
class KasirController extends Controller
{
    /**
     * Menampilkan halaman utama kasir beserta daftar kategori dan menu.
     *
     * @return View
     */
    public function index(): View
    {
        $categories = Category::withCount('products')->get();
        $products = Product::with('category')->where('stock', '>', 0)->get();

        // Ticker "Recent Orders" hanya menampilkan transaksi hari ini (WIB),
        // sama seperti kartu "Transaksi Hari Ini" di dashboard.
        $timezone = config('app.local_timezone', 'Asia/Jakarta');
        $todayStart = now($timezone)->startOfDay()->utc();
        $todayEnd = now($timezone)->endOfDay()->utc();

        $todayOrdersCount = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])->count();
        $recentOrders = Transaction::whereBetween('created_at', [$todayStart, $todayEnd])
            ->latest()
            ->take(6)
            ->get();

        return view('kasir', compact('categories', 'products', 'recentOrders', 'todayOrdersCount'));
    }

    /**
     * Memproses dan menyimpan transaksi kasir ke database.
     *
     * @param Request $request
     * @param PosCalculatorService $calculator
     * @return JsonResponse
     */
    public function store(Request $request, PosCalculatorService $calculator): JsonResponse
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'paid_amount' => 'required|numeric|min:0',
            'order_type' => 'nullable|string|max:50',
            'customer_name' => 'nullable|string|max:100',
            'table_number' => 'nullable|string|max:50',
            'payment_method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $transaction = DB::transaction(function () use ($request, $calculator) {
                $subtotal = 0;
                $orderItems = [];

                foreach ($request->items as $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['id']);

                    if ($product->stock < $item['qty']) {
                        throw new \Exception("Stok {$product->name} tidak mencukupi.");
                    }

                    $itemSubtotal = $product->price * $item['qty'];
                    $subtotal += $itemSubtotal;

                    $orderItems[] = [
                        'product' => $product,
                        'qty' => $item['qty'],
                        'price' => $product->price,
                        'subtotal' => $itemSubtotal,
                    ];
                }

                $calc = $calculator->calculate($subtotal);

                if ($request->paid_amount < $calc['total_amount']) {
                    throw new \Exception('Uang pembayaran kurang dari total tagihan.');
                }

                $trx = Transaction::create([
                    'invoice_number' => 'INV-' . now(config('app.local_timezone', 'Asia/Jakarta'))->format('YmdHis'),
                    'user_id' => Auth::id(),
                    'order_type' => $request->input('order_type', 'Dine In'),
                    'customer_name' => $request->input('customer_name') ?: 'Tamu Restoran',
                    'table_number' => $request->input('table_number') ?: ($request->input('order_type') === 'Take Away' ? 'Take Away' : 'Meja 01'),
                    'payment_method' => $request->input('payment_method', 'Cash'),
                    'status' => 'Completed',
                    'subtotal' => $calc['subtotal'],
                    'discount' => $calc['discount_amount'],
                    'tax' => $calc['tax_amount'],
                    'total_amount' => $calc['total_amount'],
                    'paid_amount' => $request->paid_amount,
                    'change_amount' => $request->paid_amount - $calc['total_amount'],
                    'notes' => $request->input('notes'),
                ]);

                foreach ($orderItems as $order) {
                    TransactionDetail::create([
                        'transaction_id' => $trx->id,
                        'product_id' => $order['product']->id,
                        'qty' => $order['qty'],
                        'price' => $order['price'],
                        'subtotal' => $order['subtotal'],
                    ]);

                    $order['product']->decrement('stock', $order['qty']);
                }

                return $trx;
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil disimpan!',
                'invoice' => $transaction->invoice_number,
                'change' => $transaction->change_amount,
                'transaction' => $transaction->load(['user', 'details.product']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}