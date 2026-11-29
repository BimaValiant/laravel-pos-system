@extends('layouts.pos', ['title' => 'Dashboard Restoran'])

@section('content')
@php
    $formatPercent = fn ($value): string => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',.');
    $periods = [
        'today' => 'Hari Ini',
        '7days' => '7 Hari Terakhir',
        'month' => 'Bulan Ini',
    ];

    $startLabel = $startDate->copy()->locale('id')->translatedFormat('d M');
    $endLabel = $endDate->copy()->locale('id')->translatedFormat('d M Y');
    $rangeLabel = $startDate->isSameDay($endDate) ? $endLabel : $startLabel . ' – ' . $endLabel;
@endphp
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Dashboard</h1>
            <p class="text-sm text-slate-500 mt-0.5">Ringkasan aktivitas operasional, omset, dan inventaris Pavillon Noir.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('pos.index') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-md shadow-blue-600/20 transition-all duration-150">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buka Kasir POS</span>
            </a>
            <a href="{{ route('transactions.index') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-sm font-semibold shadow-sm transition-all duration-150">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>Lihat Semua Pesanan</span>
            </a>
        </div>
    </div>

    <!-- FILTER PERIODE RINGKASAN -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span>Periode: <span class="font-semibold text-slate-700">{{ $rangeLabel }}</span></span>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-200/80 p-1 shadow-sm">
                @foreach($periods as $key => $label)
                    <a href="{{ route('dashboard', ['period' => $key]) }}"
                       @if($period === $key) aria-current="true" @endif
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-150 {{ $period === $key ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <button type="button"
                    onclick="window.location.reload()"
                    title="Muat Ulang"
                    class="p-2.5 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-blue-600 hover:bg-slate-50 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>
    </div>

    <!-- METRIC CARDS ROW (Matching Image 2 Style) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Card 1: Pendapatan Sesuai Periode -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pendapatan {{ $periodLabel }}</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-extrabold text-slate-900 tracking-tight">Rp{{ number_format($periodRevenue, 0, ',', '.') }}</p>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-emerald-600">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                    <span>Penjualan {{ \Illuminate\Support\Str::lower($periodLabel) }}</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Transaksi Sesuai Periode -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Transaksi {{ $periodLabel }}</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $periodTransactions }} <span class="text-base font-normal text-slate-500">Order</span></p>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-blue-600">
                    <span>Total order pada periode ini</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Omset Restoran -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Seluruh Omset</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-extrabold text-slate-900 tracking-tight">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</p>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span>Akumulasi semua transaksi</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Total Menu Aktif -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Menu & Kategori</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $totalProducts }} <span class="text-base font-normal text-slate-500">Menu</span></p>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span>Terbagi dalam {{ $totalCategories }} Kategori</span>
                </div>
            </div>
        </div>
    </div>

    <!-- DUA KOLOM: TRANSAKSI TERBARU & STOK INVENTARIS -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- KOLOM KIRI: TRANSAKSI TERBARU (Image 2 Order Card Style) -->
        <div class="lg:col-span-2 space-y-4">
            <div class="flex items-center justify-between bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Transaksi Terbaru</h2>
                    <p class="text-xs text-slate-500">
                        Pesanan kasir pada periode {{ \Illuminate\Support\Str::lower($periodLabel) }}
                        • {{ $periodTransactions }} transaksi
                        @if($recentTransactions->count() < $periodTransactions)
                            <span class="text-slate-400">(menampilkan {{ $recentTransactions->count() }} terbaru)</span>
                        @endif
                    </p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 hover:underline flex items-center gap-1">
                    <span>Lihat Semua</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <!-- List Card Pesanan (Image 2 style) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($recentTransactions as $trx)
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <!-- Header Card: Icon bag + Invoice + Dine In/Table -->
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-sm">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 text-sm">#{{ $trx->invoice_number }}</p>
                                        <p class="text-xs text-slate-500 font-medium">
                                            {{ $trx->order_type ?? 'Dine In' }} 
                                            @if($trx->table_number && $trx->table_number !== '-')
                                                • {{ $trx->table_number }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                    Billed
                                </span>
                            </div>

                            <!-- Token / Antrean & Jam -->
                            <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span class="font-semibold text-slate-700">Tamu: {{ $trx->customer_name ?? 'Tamu Umum' }}</span>
                                <span class="flex items-center gap-1 font-mono">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ $trx->created_at_local->format('H:i') }} WIB
                                </span>
                            </div>

                            <!-- Daftar Menu Ringkas -->
                            <div class="mt-3 space-y-1.5 text-xs">
                                @foreach($trx->details->take(3) as $detail)
                                    <div class="flex items-center justify-between text-slate-700">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shrink-0"></span>
                                            <span class="truncate">{{ $detail->product->name ?? 'Menu' }}</span>
                                        </div>
                                        <span class="font-semibold text-slate-900 shrink-0">x{{ $detail->qty }}</span>
                                    </div>
                                @endforeach

                                @if($trx->details->count() > 3)
                                    <p class="text-[11px] font-medium text-blue-600 mt-1">
                                        +{{ $trx->details->count() - 3 }} Menu lainnya
                                    </p>
                                @endif

                                @if($trx->notes)
                                    <div class="bg-amber-50/70 border border-amber-200/60 text-slate-700 px-3 py-2 rounded-xl text-[11px] font-medium flex items-start gap-1.5 mt-2.5">
                                        <span class="font-bold text-amber-900 shrink-0">Notes:</span>
                                        <span class="break-words leading-relaxed text-slate-800">{{ $trx->notes }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Footer Card: Total Amount & Action -->
                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-400 block leading-none">Total Tagihan</span>
                                <span class="font-bold text-slate-900 text-sm">Rp{{ number_format($trx->total_amount, 0, ',', '.') }}</span>
                            </div>
                            <a href="{{ route('transactions.index') }}" 
                               class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-600 transition">
                                Rincian Struk
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 bg-white p-8 rounded-2xl border border-slate-200/80 text-center">
                        <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Belum Ada Transaksi</p>
                        <p class="text-xs text-slate-400 mt-1">Tidak ada pesanan pada periode {{ \Illuminate\Support\Str::lower($periodLabel) }}.</p>
                        <a href="{{ route('pos.index') }}" class="inline-block mt-3 px-4 py-2 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700">
                            Buka Kasir Sekarang
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM KANAN: STOK MENIPIS & SHORTCUTS -->
        <div class="space-y-6">
            
            <!-- Peringatan Stok Menipis -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm">Peringatan Stok (&le; 10)</h2>
                        <p class="text-xs text-slate-400">Menu yang harus segera diisi ulang</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                        Kelola
                    </a>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($lowStockProducts as $item)
                        <div class="py-3 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-semibold text-slate-800">{{ $item->name }}</p>
                                <span class="text-[11px] text-slate-400">{{ $item->category->name ?? 'Menu' }} • Rp{{ number_format($item->price, 0, ',', '.') }}</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full font-bold {{ $item->stock <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $item->stock <= 0 ? 'Habis (0)' : 'Sisa ' . $item->stock }}
                            </span>
                        </div>
                    @empty
                        <div class="py-6 text-center">
                            <svg class="w-8 h-8 mx-auto text-emerald-500 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="text-xs font-semibold text-emerald-700">Semua Stok Menu Aman</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada menu dengan stok menipis saat ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Quick Info Box Resto -->
            <div class="bg-gradient-to-br from-blue-600 to-indigo-700 p-5 rounded-2xl text-white shadow-md shadow-blue-500/20">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm">Sistem Diskon Aktif</h3>
                        <p class="text-xs text-blue-100">Otomatis dihitung saat transaksi</p>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-white/20 space-y-2 text-xs text-blue-50">
                    <div class="flex justify-between">
                        <span>Belanja &ge; Rp{{ number_format($settings['discount_tier_1_min'], 0, ',', '.') }}</span>
                        <span class="font-bold text-white bg-white/20 px-2 py-0.5 rounded">Diskon {{ $formatPercent($settings['discount_tier_1_percent']) }}%</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Belanja &ge; Rp{{ number_format($settings['discount_tier_2_min'], 0, ',', '.') }}</span>
                        <span class="font-bold text-white bg-white/20 px-2 py-0.5 rounded">Diskon {{ $formatPercent($settings['discount_tier_2_percent']) }}%</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Pajak Restoran</span>
                        <span class="font-bold text-white bg-white/20 px-2 py-0.5 rounded">PPN {{ $formatPercent($settings['tax_percent']) }}%</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
