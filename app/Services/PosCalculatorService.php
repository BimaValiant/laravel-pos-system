<?php

namespace App\Services;

/**
 * Service untuk menghitung subtotal, diskon bertingkat, dan pajak transaksi POS.
 *
 * Aturan dan persentase tidak lagi hard-coded: keduanya dibaca dari tabel
 * settings yang bisa diubah lewat halaman Profil & Pengaturan Toko. Nilai
 * bawaan tetap mempertahankan aturan lama (diskon 10%/15% dan PPN 10%).
 */
class PosCalculatorService
{
    public function __construct(private PosSettingService $settings)
    {
    }

    /**
     * Hitung rincian pembayaran berdasarkan subtotal belanja.
     *
     * @param float $subtotal
     * @return array{subtotal: float, discount_percent: float, discount_amount: float, tax_amount: float, total_amount: float, tax_percent: float}
     */
    public function calculate(float $subtotal): array
    {
        $config = $this->settings->all();

        $tier1Min = (float) $config['discount_tier_1_min'];
        $tier1Percent = (float) $config['discount_tier_1_percent'];
        $tier2Min = (float) $config['discount_tier_2_min'];
        $tier2Percent = (float) $config['discount_tier_2_percent'];
        $taxPercent = (float) $config['tax_percent'];

        $discountPercent = 0.0;

        if ($tier2Percent > 0 && $subtotal >= $tier2Min) {
            $discountPercent = $tier2Percent;
        } elseif ($tier1Percent > 0 && $subtotal >= $tier1Min) {
            $discountPercent = $tier1Percent;
        }

        $discountAmount = $subtotal * ($discountPercent / 100);
        $afterDiscount = $subtotal - $discountAmount;
        $taxAmount = $afterDiscount * ($taxPercent / 100);
        $totalAmount = $afterDiscount + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }
}
