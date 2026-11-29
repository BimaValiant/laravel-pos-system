<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Pengaturan hitung transaksi yang bisa diubah dari halaman profil.
 *
 * Nilai default dipakai bila sebuah key belum pernah disimpan, sehingga
 * aplikasi tetap berjalan normal sebelum tabel settings diisi/dimigrasi.
 */
class PosSettingService
{
    /** @var array<string, float> */
    public const DEFAULTS = [
        'tax_percent' => 10,
        'discount_tier_1_min' => 50000,
        'discount_tier_1_percent' => 10,
        'discount_tier_2_min' => 100000,
        'discount_tier_2_percent' => 15,
    ];

    public const PAYMENT_MODE_MIDTRANS = 'midtrans';
    public const PAYMENT_MODE_MANUAL = 'manual';

    private const PAYMENT_MODE_KEY = 'payment_mode';

    /**
     * Ambil semua pengaturan dalam bentuk angka.
     *
     * @return array<string, float>
     */
    public function all(): array
    {
        $stored = Setting::query()
            ->whereIn('key', array_keys(self::DEFAULTS))
            ->pluck('value', 'key');

        $settings = [];

        foreach (self::DEFAULTS as $key => $default) {
            $value = $stored->get($key);
            $settings[$key] = is_numeric($value) ? (float) $value : (float) $default;
        }

        return $settings;
    }

    /**
     * Simpan pengaturan dari form profil. Hanya key yang dikenal yang dipakai.
     *
     * @param array<string, mixed> $values
     */
    public function save(array $values): void
    {
        foreach (self::DEFAULTS as $key => $default) {
            if (! array_key_exists($key, $values) || ! is_numeric($values[$key])) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) (float) $values[$key]]
            );
        }
    }

    /**
     * Mode pembayaran online saat ini: midtrans atau manual.
     * Mode manual memakai QRIS statis toko & rekening bank (tanpa Midtrans).
     */
    public function paymentMode(): string
    {
        $value = Setting::query()
            ->where('key', self::PAYMENT_MODE_KEY)
            ->value('value');

        return $value === self::PAYMENT_MODE_MANUAL
            ? self::PAYMENT_MODE_MANUAL
            : self::PAYMENT_MODE_MIDTRANS;
    }

    /**
     * Simpan mode pembayaran yang dipilih kasir/profil.
     */
    public function setPaymentMode(string $mode): void
    {
        Setting::updateOrCreate(
            ['key' => self::PAYMENT_MODE_KEY],
            ['value' => $mode === self::PAYMENT_MODE_MANUAL
                ? self::PAYMENT_MODE_MANUAL
                : self::PAYMENT_MODE_MIDTRANS]
        );
    }

    /**
     * Kembalikan semua pengaturan angka ke nilai bawaan.
     * Mode pembayaran sengaja tidak di-reset di sini agar tidak mengubah
     * pilihan fallback yang sedang dipakai kasir.
     */
    public function reset(): void
    {
        Setting::query()
            ->whereIn('key', array_keys(self::DEFAULTS))
            ->delete();
    }
}
