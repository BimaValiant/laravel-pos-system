<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Logika inti penyimpanan transaksi POS.
 *
 * Dipakai bersama oleh alur Tunai (KasirController@store) dan finalisasi
 * pembayaran online (MidtransController). Semua harga, diskon, pajak, dan
 * pengurangan stok tetap dihitung di server memakai PosCalculatorService.
 */
class PosCheckoutService
{
    public function __construct(private PosCalculatorService $calculator)
    {
    }

    /**
     * Hitung total berdasarkan harga database tanpa menyimpan apa pun.
     * Dipakai saat membuat tagihan Midtrans.
     *
     * @param array<int, array{id: int|string, qty: int|string}> $items
     * @return array{items: array<int, array{product: Product, qty: int, price: float, subtotal: float}>, calc: array}
     */
    public function preview(array $items): array
    {
        $subtotal = 0.0;
        $orderItems = [];

        foreach ($items as $item) {
            $product = Product::findOrFail($item['id']);
            $qty = (int) $item['qty'];

            if ($qty < 1) {
                throw new RuntimeException('Jumlah item tidak valid.');
            }

            if ($product->stock < $qty) {
                throw new RuntimeException("Stok {$product->name} tidak mencukupi.");
            }

            $price = (float) $product->price;
            $itemSubtotal = $price * $qty;
            $subtotal += $itemSubtotal;

            $orderItems[] = [
                'product' => $product,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $itemSubtotal,
            ];
        }

        return [
            'items' => $orderItems,
            'calc' => $this->calculator->calculate($subtotal),
        ];
    }

    /**
     * Simpan transaksi POS beserta detail dan pengurangan stok.
     *
     * @param array<int, array{id: int|string, qty: int|string}> $items
     */
    public function createTransaction(
        array $items,
        int $userId,
        string $metode,
        float $paidAmount,
        string $orderType = 'Dine In',
        ?string $customerName = null,
        ?string $tableNumber = null,
        ?string $notes = null,
        ?float $expectedTotal = null
    ): Transaction {
        return DB::transaction(function () use (
            $items,
            $userId,
            $metode,
            $paidAmount,
            $orderType,
            $customerName,
            $tableNumber,
            $notes,
            $expectedTotal
        ) {
            $subtotal = 0.0;
            $orderItems = [];

            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['id']);
                $qty = (int) $item['qty'];

                if ($qty < 1) {
                    throw new RuntimeException('Jumlah item tidak valid.');
                }

                if ($product->stock < $qty) {
                    throw new RuntimeException("Stok {$product->name} tidak mencukupi.");
                }

                $price = (float) $product->price;
                $itemSubtotal = $price * $qty;
                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'price' => $price,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $calc = $this->calculator->calculate($subtotal);

            if ($expectedTotal !== null && abs($calc['total_amount'] - $expectedTotal) > 0.01) {
                throw new RuntimeException('Total pembayaran berubah. Silakan buat ulang pembayaran.');
            }

            if ($paidAmount + 0.001 < $calc['total_amount']) {
                throw new RuntimeException('Uang pembayaran kurang dari total tagihan.');
            }

            $orderType = $orderType ?: 'Dine In';
            $customerName = $customerName ?: 'Tamu Restoran';
            $tableNumber = $tableNumber ?: ($orderType === 'Take Away' ? 'Take Away' : 'Meja 01');

            $activeShiftId = \App\Models\Shift::query()
                ->where('user_id', $userId)
                ->whereNull('closed_at')
                ->latest('opened_at')
                ->value('id');

            $transaction = Transaction::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $userId,
                'shift_id' => $activeShiftId,
                'order_type' => $orderType,
                'customer_name' => $customerName,
                'table_number' => $tableNumber,
                'payment_method' => $metode,
                'metode_pembayaran' => $metode,
                'status' => 'Completed',
                'status_dapur' => 'menunggu',
                'subtotal' => $calc['subtotal'],
                'discount' => $calc['discount_amount'],
                'discount_percent' => $calc['discount_percent'],
                'tax' => $calc['tax_amount'],
                'tax_percent' => $calc['tax_percent'],
                'total_amount' => $calc['total_amount'],
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $calc['total_amount']),
                'notes' => $notes,
            ]);

            foreach ($orderItems as $order) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $order['product']->id,
                    'qty' => $order['qty'],
                    'price' => $order['price'],
                    'subtotal' => $order['subtotal'],
                ]);

                $order['product']->decrement('stock', $order['qty']);
            }

            return $transaction;
        });
    }

    /**
     * Finalisasi pembayaran online yang sudah lunas menjadi transaksi POS.
     * Idempoten: pemanggilan berulang mengembalikan transaksi yang sama.
     */
    public function finalizePayment(Payment $payment, array $midtransStatus): Transaction
    {
        return DB::transaction(function () use ($payment, $midtransStatus) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->transaction_id) {
                return Transaction::findOrFail($locked->transaction_id);
            }

            $payload = $locked->payload ?? [];
            $items = $payload['items'] ?? [];

            if (empty($items)) {
                throw new RuntimeException('Data item pembayaran tidak lengkap.');
            }

            $transaction = $this->createTransaction(
                items: $items,
                userId: (int) $locked->user_id,
                metode: (string) $locked->method,
                paidAmount: (float) $locked->amount,
                orderType: $payload['order_type'] ?? 'Dine In',
                customerName: $payload['customer_name'] ?? null,
                tableNumber: $payload['table_number'] ?? null,
                notes: $payload['notes'] ?? null,
                expectedTotal: (float) $locked->amount
            );

            $locked->forceFill([
                'transaction_id' => $transaction->id,
                'status' => Payment::STATUS_PAID,
                'midtrans_transaction_id' => $midtransStatus['transaction_id'] ?? $locked->midtrans_transaction_id,
                'midtrans_payment_type' => $midtransStatus['payment_type'] ?? $locked->midtrans_payment_type,
                'raw_response' => $midtransStatus,
                'paid_at' => now(),
            ])->save();

            return $transaction;
        });
    }

    /**
     * Nomor invoice unik; tetap memakai format lama, dengan penambah bila
     * ada dua transaksi pada detik yang sama.
     */
    private function generateInvoiceNumber(): string
    {
        $timezone = config('app.local_timezone', 'Asia/Jakarta');
        $base = 'INV-' . now($timezone)->format('YmdHis');

        $invoice = $base;
        $suffix = 1;

        while (Transaction::where('invoice_number', $invoice)->exists()) {
            $invoice = $base . '-' . $suffix;
            $suffix++;
        }

        return $invoice;
    }
}
