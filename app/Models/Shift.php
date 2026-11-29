<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'opening_cash',
        'expected_cash',
        'closing_cash_actual',
        'cash_difference',
        'opened_at',
        'closed_at',
        'notes',
    ];

    protected $casts = [
        'opening_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'closing_cash_actual' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(ShiftCashMovement::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /**
     * Ringkasan kas untuk shift ini.
     * Uang tunai sistem = modal awal + penjualan tunai + kas masuk - kas keluar.
     */
    public function cashSummary(): array
    {
        $cashSales = (float) $this->transactions()
            ->where('metode_pembayaran', 'Tunai')
            ->sum('total_amount');

        $nonCashSales = (float) $this->transactions()
            ->where('metode_pembayaran', '!=', 'Tunai')
            ->sum('total_amount');

        $cashIn = (float) $this->cashMovements()->where('type', 'in')->sum('amount');
        $cashOut = (float) $this->cashMovements()->where('type', 'out')->sum('amount');

        $totalSales = $cashSales + $nonCashSales;
        $expectedCash = (float) $this->opening_cash + $cashSales + $cashIn - $cashOut;

        return [
            'cash_sales' => $cashSales,
            'non_cash_sales' => $nonCashSales,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'total_sales' => $totalSales,
            'transaction_count' => $this->transactions()->count(),
            'expected_cash' => $expectedCash,
        ];
    }
}
