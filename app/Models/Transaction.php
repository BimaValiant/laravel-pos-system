<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Model Transaction untuk menyimpan data induk transaksi kasir.
 */
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'user_id',
        'shift_id',
        'order_type',
        'customer_name',
        'table_number',
        'payment_method',
        'metode_pembayaran',
        'status',
        'status_dapur',
        'subtotal',
        'discount',
        'discount_percent',
        'tax',
        'tax_percent',
        'total_amount',
        'paid_amount',
        'change_amount',
        'notes',
    ];

    /**
     * Relasi satu transaksi memiliki banyak item detail transaksi.
     *
     * @return HasMany
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    /**
     * Relasi transaksi dicatat oleh satu kasir/pengguna.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Waktu transaksi dalam zona waktu operasional restoran (WIB).
     *
     * Timestamp tetap disimpan sebagai UTC, lalu dikonversi saat ditampilkan
     * agar jam pesanan sama dengan jam dinding kasir.
     */
    public function getCreatedAtLocalAttribute(): ?Carbon
    {
        return $this->created_at?->copy()->timezone(config('app.local_timezone', 'Asia/Jakarta'));
    }
}