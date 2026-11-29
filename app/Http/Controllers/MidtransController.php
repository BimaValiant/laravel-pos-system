<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Transaction;
use App\Services\MidtransService;
use App\Services\PosCheckoutService;
use App\Services\PosSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menangani pembuatan pembayaran Snap, pengecekan status, dan webhook Midtrans.
 *
 * Prinsip keamanan: transaksi POS hanya dibuat setelah status pembayaran
 * diverifikasi langsung ke API Midtrans (atau lewat webhook bertanda tangan).
 */
class MidtransController extends Controller
{
    public function __construct(
        private MidtransService $midtrans,
        private PosCheckoutService $checkout,
        private PosSettingService $settings
    ) {
    }

    /**
     * Buat tagihan Midtrans (Snap token) untuk QRIS atau transfer/VA.
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'method' => 'required|in:QRIS,Debit/Transfer',
            'order_type' => 'nullable|string|max:50',
            'customer_name' => 'nullable|string|max:100',
            'table_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        if (! $this->midtrans->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran online belum aktif. Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di .env.',
            ], 422);
        }

        if (! $this->midtrans->isEnabled($this->settings)) {
            return response()->json([
                'success' => false,
                'message' => 'Mode Manual sedang aktif. Aktifkan kembali Midtrans dari halaman kasir atau profil untuk pembayaran otomatis.',
            ], 422);
        }

        try {
            $preview = $this->checkout->preview($request->items);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $amount = (float) $preview['calc']['total_amount'];

        $payment = Payment::create([
            'user_id' => Auth::id(),
            'order_id' => $this->generateOrderId(),
            'method' => $request->input('method'),
            'amount' => $amount,
            'status' => Payment::STATUS_PENDING,
            'payload' => [
                'items' => collect($request->items)
                    ->map(fn ($item) => [
                        'id' => (int) $item['id'],
                        'qty' => (int) $item['qty'],
                    ])
                    ->values()
                    ->all(),
                'order_type' => $request->input('order_type', 'Dine In'),
                'customer_name' => $request->input('customer_name'),
                'table_number' => $request->input('table_number'),
                'notes' => $request->input('notes'),
            ],
        ]);

        try {
            $snap = $this->midtrans->createSnapTransaction($payment);
        } catch (Throwable $e) {
            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'raw_response' => ['error' => $e->getMessage()],
            ]);

            Log::error('Midtrans Snap create failed', [
                'order_id' => $payment->order_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pembayaran Midtrans: ' . $e->getMessage(),
            ], 502);
        }

        $payment->update([
            'snap_token' => $snap['token'] ?? null,
            'snap_redirect_url' => $snap['redirect_url'] ?? null,
            'raw_response' => $snap,
        ]);

        return response()->json([
            'success' => true,
            'order_id' => $payment->order_id,
            'snap_token' => $snap['token'] ?? null,
            'redirect_url' => $snap['redirect_url'] ?? null,
            'amount' => $amount,
            'method' => $payment->method,
        ]);
    }

    /**
     * Cek status pembayaran ke Midtrans lalu finalisasi bila sudah lunas.
     */
    public function status(Payment $payment): JsonResponse
    {
        if (! $this->midtrans->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran online belum aktif.',
            ], 422);
        }

        if ($payment->isPaid()) {
            return $this->paidResponse(
                Transaction::with(['user', 'details.product'])->findOrFail($payment->transaction_id)
            );
        }

        try {
            $statusPayload = $this->midtrans->getStatus($payment->order_id);
        } catch (Throwable $e) {
            // Midtrans mengembalikan 404 selama pelanggan belum memilih
            // metode/instruksi pembayaran. Perlakukan sebagai pending.
            if (str_contains($e->getMessage(), 'HTTP 404')) {
                return response()->json([
                    'success' => true,
                    'paid' => false,
                    'status' => Payment::STATUS_PENDING,
                    'order_id' => $payment->order_id,
                    'message' => 'Pembayaran belum dibuat oleh pelanggan. Minta pelanggan menyelesaikan pembayaran.',
                ]);
            }

            Log::warning('Midtrans status check failed', [
                'order_id' => $payment->order_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengecek status pembayaran: ' . $e->getMessage(),
            ], 502);
        }

        if (! $this->midtrans->amountMatches($payment, $statusPayload)) {
            Log::warning('Midtrans amount mismatch on status check', [
                'order_id' => $payment->order_id,
                'expected' => (float) $payment->amount,
                'received' => $statusPayload['gross_amount'] ?? null,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Nominal pembayaran dari Midtrans tidak cocok dengan tagihan.',
            ], 422);
        }

        $status = $this->midtrans->mapStatus($statusPayload);

        if ($status === Payment::STATUS_PAID) {
            try {
                $transaction = $this->checkout->finalizePayment($payment, $statusPayload);
            } catch (Throwable $e) {
                Log::error('Midtrans finalize failed', [
                    'order_id' => $payment->order_id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran diterima, tetapi transaksi gagal disimpan: ' . $e->getMessage(),
                ], 500);
            }

            return $this->paidResponse($transaction->load(['user', 'details.product']));
        }

        $payment->update([
            'status' => $status,
            'midtrans_transaction_id' => $statusPayload['transaction_id'] ?? $payment->midtrans_transaction_id,
            'midtrans_payment_type' => $statusPayload['payment_type'] ?? $payment->midtrans_payment_type,
            'raw_response' => $statusPayload,
        ]);

        return response()->json([
            'success' => true,
            'paid' => false,
            'status' => $status,
            'order_id' => $payment->order_id,
            'message' => match ($status) {
                Payment::STATUS_PENDING => 'Pembayaran belum diterima. Minta pelanggan menyelesaikan pembayaran lalu cek lagi.',
                Payment::STATUS_EXPIRED => 'Pembayaran sudah kedaluwarsa. Silakan buat pembayaran baru.',
                default => 'Pembayaran gagal. Silakan buat pembayaran baru.',
            },
        ]);
    }

    /**
     * Webhook Midtrans. Wajib valid signature dan nominal cocok.
     */
    public function notification(Request $request): JsonResponse
    {
        if (! $this->midtrans->isConfigured()) {
            return response()->json(['status' => 'ignored', 'reason' => 'not configured']);
        }

        $payload = $request->all();

        if (! $this->midtrans->verifySignature($payload)) {
            Log::warning('Midtrans webhook invalid signature', [
                'order_id' => $payload['order_id'] ?? null,
            ]);

            return response()->json(['status' => 'invalid signature'], 403);
        }

        $payment = Payment::where('order_id', (string) ($payload['order_id'] ?? ''))->first();

        if (! $payment) {
            return response()->json(['status' => 'not found'], 404);
        }

        if (! $this->midtrans->amountMatches($payment, $payload)) {
            Log::warning('Midtrans webhook amount mismatch', [
                'order_id' => $payment->order_id,
                'expected' => (float) $payment->amount,
                'received' => $payload['gross_amount'] ?? null,
            ]);

            return response()->json(['status' => 'amount mismatch'], 422);
        }

        $status = $this->midtrans->mapStatus($payload);

        if ($status === Payment::STATUS_PAID) {
            try {
                $this->checkout->finalizePayment($payment, $payload);
            } catch (Throwable $e) {
                Log::error('Midtrans webhook finalize failed', [
                    'order_id' => $payment->order_id,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'status' => 'finalize failed',
                    'message' => $e->getMessage(),
                ], 500);
            }
        } else {
            $payment->update([
                'status' => $status,
                'midtrans_transaction_id' => $payload['transaction_id'] ?? $payment->midtrans_transaction_id,
                'midtrans_payment_type' => $payload['payment_type'] ?? $payment->midtrans_payment_type,
                'raw_response' => $payload,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    private function paidResponse(Transaction $transaction): JsonResponse
    {
        return response()->json([
            'success' => true,
            'paid' => true,
            'status' => Payment::STATUS_PAID,
            'invoice' => $transaction->invoice_number,
            'change' => $transaction->change_amount,
            'transaction' => $transaction,
        ]);
    }

    private function generateOrderId(): string
    {
        do {
            $orderId = 'POS-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(5));
        } while (Payment::where('order_id', $orderId)->exists());

        return $orderId;
    }
}
