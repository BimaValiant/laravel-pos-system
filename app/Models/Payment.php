<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Payment untuk menyimpan pembayaran online (Midtrans Snap)
 * sebelum transaksi POS final dibuat setelah pembayaran terverifikasi.
 */
class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'transaction_id',
        'order_id',
        'method',
        'amount',
        'status',
        'snap_token',
        'snap_redirect_url',
        'midtrans_transaction_id',
        'midtrans_payment_type',
        'payload',
        'raw_response',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'raw_response' => 'array',
        'paid_at' => 'datetime',
    ];

    /**
     * Gunakan order_id Midtrans sebagai kunci route, bukan id internal.
     */
    public function getRouteKeyName(): string
    {
        return 'order_id';
    }

    /**
     * Transaksi POS yang dibuat setelah pembayaran lunas.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Kasir yang membuat pembayaran.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID && $this->transaction_id !== null;
    }
}
