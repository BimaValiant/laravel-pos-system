<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Klien tipis untuk Midtrans Snap (sandbox/production) memakai HTTP langsung.
 * Tidak memerlukan paket midtrans/midtrans-php.
 */
class MidtransService
{
    /**
     * Apakah kredensial Midtrans sudah diisi di .env.
     */
    public function isConfigured(): bool
    {
        return filled(config('midtrans.client_key')) && filled(config('midtrans.server_key'));
    }

    /**
     * Apakah pembayaran online benar-benar dipakai saat ini.
     *
     * Kredensial harus terisi DAN mode tidak sedang di-switch ke manual.
     * Mode manual bisa dipilih kapan saja (misal saat Midtrans bermasalah)
     * tanpa menghapus kredensial atau menjalankan config:clear.
     */
    public function isEnabled(PosSettingService $settings): bool
    {
        return $this->isConfigured()
            && $settings->paymentMode() === PosSettingService::PAYMENT_MODE_MIDTRANS;
    }

    public function clientKey(): ?string
    {
        return config('midtrans.client_key');
    }

    /**
     * URL Snap.js yang harus dimuat di halaman kasir.
     */
    public function snapScriptUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Membuat transaksi Snap dan mengembalikan token + redirect_url.
     *
     * @return array{token: string, redirect_url?: string}
     */
    public function createSnapTransaction(Payment $payment): array
    {
        $this->ensureConfigured();

        $grossAmount = (int) round((float) $payment->amount);

        if ($grossAmount < 1) {
            throw new RuntimeException('Nominal pembayaran tidak valid.');
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [[
                'id' => $payment->order_id,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => Str::limit('Pesanan ' . $payment->order_id, 45, ''),
            ]],
            'enabled_payments' => $payment->method === 'QRIS'
                ? ['other_qris']
                : ['bank_transfer'],
            'callbacks' => [
                'finish' => route('pos.index'),
            ],
            'custom_field1' => $payment->method,
        ];

        $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->snapApiUrl(), $payload);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), $response->status()));
        }

        $data = $response->json();

        if (empty($data['token'])) {
            throw new RuntimeException('Midtrans tidak mengembalikan token pembayaran.');
        }

        return $data;
    }

    /**
     * Mengambil status transaksi langsung dari Midtrans (server-side).
     */
    public function getStatus(string $orderId): array
    {
        $this->ensureConfigured();

        $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(20)
            ->get($this->statusApiUrl() . '/' . rawurlencode($orderId) . '/status');

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), $response->status()));
        }

        return (array) $response->json();
    }

    /**
     * Verifikasi signature_key webhook Midtrans.
     * sha512(order_id + status_code + gross_amount + server_key)
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $signature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signature);
    }

    /**
     * Pastikan nominal dari Midtrans sama dengan nominal tagihan kita.
     */
    public function amountMatches(Payment $payment, array $payload): bool
    {
        if (! isset($payload['gross_amount'])) {
            return false;
        }

        return (int) round((float) $payload['gross_amount']) === (int) round((float) $payment->amount);
    }

    /**
     * Terjemahkan transaction_status Midtrans ke status internal Payment.
     */
    public function mapStatus(array $payload): string
    {
        $status = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraud = strtolower((string) ($payload['fraud_status'] ?? ''));

        if ($status === 'capture') {
            return $fraud === 'challenge' ? Payment::STATUS_PENDING : Payment::STATUS_PAID;
        }

        if ($status === 'settlement') {
            return Payment::STATUS_PAID;
        }

        if (in_array($status, ['pending', 'authorize'], true)) {
            return Payment::STATUS_PENDING;
        }

        if ($status === 'expire') {
            return Payment::STATUS_EXPIRED;
        }

        if (in_array($status, ['deny', 'cancel', 'failure', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
            return Payment::STATUS_FAILED;
        }

        return Payment::STATUS_PENDING;
    }

    private function isProduction(): bool
    {
        return (bool) config('midtrans.is_production', false);
    }

    private function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function statusApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial Midtrans belum diatur di .env.');
        }
    }

    private function errorMessage(?array $body, int $status): string
    {
        $message = $body['status_message'] ?? null;

        if (! $message && ! empty($body['error_messages'])) {
            $message = is_array($body['error_messages'])
                ? implode(' ', $body['error_messages'])
                : $body['error_messages'];
        }

        return $message
            ? $message . ' (HTTP ' . $status . ')'
            : 'Midtrans mengembalikan HTTP ' . $status . '.';
    }
}
