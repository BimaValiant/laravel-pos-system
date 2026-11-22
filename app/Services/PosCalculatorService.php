<?php

namespace App\Services;

/**
 * Service untuk menghitung subtotal, diskon bertingkat, dan pajak 10% transaksi POS.
 */
class PosCalculatorService
{
    /**
     * Menghitung rincian pembayaran berdasarkan subtotal belanja.
     * Aturan diskon bertingkat:
     * - Belanja >= Rp100.000 : Diskon 15%
     * - Belanja >= Rp50.000  : Diskon 10%
     * - Belanja < Rp50.000   : Diskon 0%
     * Pajak PPN: 10% dari subtotal setelah diskon.
     *
     * @param float $subtotal
     * @return array{subtotal: float, discount_percent: int, discount_amount: float, tax_amount: float, total_amount: float}
     */
    public function calculate(float $subtotal): array
    {
        $discountPercent = 0;

        if ($subtotal >= 100000) {
            $discountPercent = 15;
        } elseif ($subtotal >= 50000) {
            $discountPercent = 10;
        }

        $discountAmount = $subtotal * ($discountPercent / 100);
        $afterDiscount = $subtotal - $discountAmount;
        $taxAmount = $afterDiscount * 0.10;
        $totalAmount = $afterDiscount + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }
}