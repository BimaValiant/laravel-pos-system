@extends('layouts.pos', ['title' => 'Struk #' . $transaction->invoice_number])

@section('content')
@php
    $formatPercent = fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',.');
    $taxPercent = $transaction->tax_percent ?? $settings['tax_percent'];
    $discountPercent = $transaction->discount_percent;
@endphp
<div class="max-w-xl mx-auto py-6">
    <div class="mb-4 flex items-center justify-between no-print">
        <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:underline">
            &larr; Kembali ke Riwayat Transaksi
        </a>
        <button onclick="printReceiptElement('receiptPrintArea')" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold hover:bg-blue-700 shadow-sm flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
            <span>Cetak Struk Ini</span>
        </button>
    </div>

    <!-- Thermal Struk Card -->
    <div id="receiptPrintArea" class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-md font-mono text-xs text-slate-800 space-y-4">
        <div class="text-center border-b border-dashed border-slate-300 pb-4">
            <h1 class="text-lg font-extrabold text-slate-900 tracking-wider">Pavillon Noir POS</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ config('pos.store.address') }}</p>
            <p class="text-xs text-slate-500">Telp: {{ config('pos.store.phone') }}</p>
        </div>

        <div class="border-b border-dashed border-slate-300 pb-3 space-y-1.5 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">No. Invoice:</span>
                <span class="font-bold text-slate-900">{{ $transaction->invoice_number }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Waktu:</span>
                <span>{{ $transaction->created_at_local->locale('id')->translatedFormat('l, d M Y') }} • {{ $transaction->created_at_local->format('H:i') }} WIB</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Kasir:</span>
                <span>{{ $transaction->user->name ?? 'Kasir Restoran' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Tipe / Meja:</span>
                <span>{{ $transaction->order_type ?? 'Dine In' }} • {{ $transaction->table_number ?? '-' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Pelanggan:</span>
                <span>{{ $transaction->customer_name ?? 'Tamu Umum' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Metode Bayar:</span>
                <span class="font-bold text-slate-900">{{ $transaction->metode_pembayaran ?? $transaction->payment_method ?? 'Tunai' }}</span>
            </div>
            @if($transaction->notes)
                <div class="pt-1 text-xs">
                    <span class="text-slate-500 block">Catatan Pesanan:</span>
                    <span class="font-bold text-slate-800 break-words leading-relaxed">{{ $transaction->notes }}</span>
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-slate-300 pb-3 space-y-2.5">
            @foreach($transaction->details as $item)
                <div>
                    <div class="flex justify-between font-bold text-slate-900">
                        <span>{{ $item->product->name ?? 'Item Menu' }}</span>
                        <span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="text-slate-500 text-[11px]">
                        {{ $item->qty }} x Rp{{ number_format($item->price, 0, ',', '.') }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-3 text-xs">
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>Rp{{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($transaction->discount > 0)
                <div class="flex justify-between text-emerald-600 font-bold">
                    <span>Diskon{{ $discountPercent !== null ? ' (' . $formatPercent($discountPercent) . '%)' : '' }}</span>
                    <span>- Rp{{ number_format($transaction->discount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between text-slate-600">
                <span>PB1 / Pajak ({{ $formatPercent($taxPercent) }}%)</span>
                <span>Rp{{ number_format($transaction->tax, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1.5 border-t border-slate-200">
                <span>TOTAL</span>
                <span>Rp{{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-600 pt-1">
                <span>Bayar ({{ $transaction->metode_pembayaran ?? $transaction->payment_method ?? 'Tunai' }})</span>
                <span>Rp{{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between font-bold text-slate-800">
                <span>Kembalian</span>
                <span>Rp{{ number_format($transaction->change_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="text-center text-[11px] text-slate-400 space-y-0.5 pt-2">
            <p>Terima Kasih Atas Kunjungan Anda!</p>
            <p>Makanan Halal & Higienis</p>
        </div>
    </div>
</div>
@endsection
