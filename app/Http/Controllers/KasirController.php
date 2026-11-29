<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\PosCheckoutService;
use App\Services\PosSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function index(MidtransService $midtrans, PosSettingService $posSettings): View
    {
        $settings = $posSettings->all();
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

        // Tandai bila QRIS toko masih memakai gambar contoh, agar kasir
        // tidak menerima pembayaran QRIS ke gambar placeholder.
        $qrisPath = public_path('images/qris.png');
        $qrisDummyPath = public_path('images/qris_dummy.png');
        $qrisIsDummy = ! is_file($qrisPath)
            || (is_file($qrisDummyPath) && hash_file('sha256', $qrisPath) === hash_file('sha256', $qrisDummyPath));

        // QRIS/Transfer memakai Midtrans hanya bila kredensial terisi DAN
        // mode pembayaran belum di-switch ke manual. Kasir bisa beralih ke
        // mode manual kapan saja bila Midtrans sedang bermasalah.
        $midtransConfigured = $midtrans->isConfigured();
        $midtransEnabled = $midtrans->isEnabled($posSettings);
        $paymentMode = $posSettings->paymentMode();
        $midtransClientKey = $midtrans->clientKey();
        $midtransSnapScriptUrl = $midtrans->snapScriptUrl();

        return view('kasir', compact(
            'categories',
            'products',
            'recentOrders',
            'todayOrdersCount',
            'qrisIsDummy',
            'midtransConfigured',
            'midtransEnabled',
            'paymentMode',
            'midtransClientKey',
            'midtransSnapScriptUrl',
            'settings'
        ));
    }

    /**
     * Ganti mode pembayaran online/manual langsung dari halaman kasir.
     * Dipanggil via AJAX supaya keranjang yang sedang disusun tidak hilang.
     */
    public function updatePaymentMode(
        Request $request,
        PosSettingService $posSettings,
        MidtransService $midtrans
    ): JsonResponse {
        $validated = $request->validate([
            'mode' => 'required|in:midtrans,manual',
        ]);

        $mode = $validated['mode'];

        if ($mode === PosSettingService::PAYMENT_MODE_MIDTRANS && ! $midtrans->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Mode Midtrans belum bisa dipakai. Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di .env lalu jalankan php artisan config:clear.',
            ], 422);
        }

        $posSettings->setPaymentMode($mode);

        return response()->json([
            'success' => true,
            'mode' => $mode,
            'midtransEnabled' => $midtrans->isEnabled($posSettings),
            'message' => $mode === PosSettingService::PAYMENT_MODE_MANUAL
                ? 'Mode Manual aktif. QRIS memakai QRIS toko dan transfer memakai rekening toko.'
                : 'Mode Midtrans aktif. Pembayaran QRIS/Transfer diverifikasi otomatis.',
        ]);
    }

    /**
     * Memproses dan menyimpan transaksi kasir ke database (alur Tunai/manual).
     *
     * @param Request $request
     * @param PosCheckoutService $checkout
     * @return JsonResponse
     */
    public function store(Request $request, PosCheckoutService $checkout): JsonResponse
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
            'metode_pembayaran' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $metode = $request->input('metode_pembayaran') ?: $request->input('payment_method', 'Tunai');

            $transaction = $checkout->createTransaction(
                items: $request->items,
                userId: (int) Auth::id(),
                metode: $metode,
                paidAmount: (float) $request->paid_amount,
                orderType: $request->input('order_type', 'Dine In'),
                customerName: $request->input('customer_name'),
                tableNumber: $request->input('table_number'),
                notes: $request->input('notes')
            );

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil disimpan!',
                'invoice' => $transaction->invoice_number,
                'change' => $transaction->change_amount,
                'transaction' => $transaction->load(['user', 'details.product']),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Mengunggah gambar QRIS statis toko (disimpan ke public/images/qris.png).
     *
     * @param Request $request
     * @return JsonResponse|RedirectResponse
     */
    public function uploadQris(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'qris_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $destinationPath = public_path('images');
        if (!is_dir($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        // Tulis langsung ke target agar aman saat menimpa file lama.
        // move()/rename() bisa gagal di Windows bila file target masih terbuka.
        $uploadedFile = $request->file('qris_image');
        $content = @file_get_contents($uploadedFile->getRealPath());
        $target = $destinationPath . DIRECTORY_SEPARATOR . 'qris.png';

        if ($content === false || @file_put_contents($target, $content) === false) {
            $message = 'Gagal menyimpan gambar QRIS toko. Silakan coba lagi.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 500);
            }

            return back()->withErrors(['qris_image' => $message]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Gambar QRIS toko berhasil diperbarui!',
                'image_url' => asset('images/qris.png') . '?v=' . time(),
            ]);
        }

        return back()->with('success', 'Gambar QRIS toko berhasil diperbarui!');
    }
}