@extends('layouts.pos', ['title' => 'Laporan Penjualan'])

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Laporan Penjualan</h1>
            <p class="mt-0.5 text-sm text-slate-500">Rekap transaksi, omset, tunai/non-tunai, dan produk terlaris.</p>
        </div>
        <a href="{{ route('reports.export', request()->query()) }}"
           class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-500/20 hover:bg-emerald-700">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export Detail Excel (CSV)
        </a>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-600">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-600">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            @if(auth()->user()->isAdmin())
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-600">Kasir</label>
                <select name="kasir" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Kasir</option>
                    @foreach($cashiers as $c)
                        <option value="{{ $c->id }}" @selected((string)$filters['kasir'] === (string)$c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label class="mb-1.5 block text-xs font-bold text-slate-600">Metode</label>
                <select name="payment_method" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Metode</option>
                    @foreach(['Tunai','QRIS','Debit / Transfer'] as $m)
                        <option value="{{ $m }}" @selected($filters['payment_method'] === $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700">Terapkan</button>
                <a href="{{ route('reports.index') }}" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-xs font-bold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Transaksi</p><p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $summary['total_transactions'] }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Omset</p><p class="mt-1 text-xl font-extrabold text-blue-600">Rp{{ number_format($summary['total_revenue'], 0, ',', '.') }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Tunai</p><p class="mt-1 text-xl font-extrabold text-emerald-600">Rp{{ number_format($summary['total_cash'], 0, ',', '.') }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Non-Tunai</p><p class="mt-1 text-xl font-extrabold text-violet-600">Rp{{ number_format($summary['total_non_cash'], 0, ',', '.') }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Diskon</p><p class="mt-1 text-xl font-extrabold text-amber-600">Rp{{ number_format($summary['total_discount'], 0, ',', '.') }}</p></div>
        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Pajak</p><p class="mt-1 text-xl font-extrabold text-slate-700">Rp{{ number_format($summary['total_tax'], 0, ',', '.') }}</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-1">
            <h2 class="text-base font-bold text-slate-900">Produk Terlaris</h2>
            <div class="mt-4 space-y-3">
                @forelse($topProducts as $i => $p)
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800"><span class="mr-1 text-slate-400">#{{ $i+1 }}</span>{{ $p->name }}</p>
                            <p class="text-xs text-slate-500">{{ (int)$p->qty }} terjual</p>
                        </div>
                        <span class="shrink-0 text-xs font-bold text-blue-600">Rp{{ number_format($p->revenue, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada data.</p>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Detail Transaksi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Invoice</th>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Kasir</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($transactions as $trx)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $trx->invoice_number }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $trx->created_at?->timezone(config('app.local_timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $trx->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-700">{{ $trx->metode_pembayaran ?? $trx->payment_method }}</span></td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">Rp{{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">Tidak ada transaksi pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
