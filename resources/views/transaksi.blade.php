@extends('layouts.pos', ['title' => 'Riwayat Transaksi Restoran'])
@section('content')
<div x-data="orderHistory()" class="space-y-6 max-w-7xl mx-auto">
        <!-- TOP HEADER (Title + Actions) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Orders</h1>
            <!-- Refresh Button -->
            <button @click="window.location.reload()"                     title="Muat Ulang"                     class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-blue-600 hover:bg-slate-50 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>
        <div class="flex items-center gap-3">
            <!-- Search Input Bar -->
            <div class="relative w-full sm:w-64">
                <input type="text"                        x-model="searchQuery"                        placeholder="Cari Invoice / Tamu..."                        class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <!-- View Mode Switcher -->
            <div class="flex items-center bg-white border border-slate-200 rounded-xl p-1 shadow-sm shrink-0">
                <button @click="viewMode = 'grid'"                         :class="viewMode === 'grid' ? 'bg-blue-50 text-blue-600' : 'text-slate-400 hover:text-slate-600'"                         class="p-1.5 rounded-lg transition" title="Tampilan Card (Image Style)">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                </button>
                <button @click="viewMode = 'table'"                         :class="viewMode === 'table' ? 'bg-blue-50 text-blue-600' : 'text-slate-400 hover:text-slate-600'"                         class="p-1.5 rounded-lg transition" title="Tampilan Tabel">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                </button>
            </div>
            <a href="{{ route('pos.index') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Kasir Baru</span>
            </a>
        </div>
    </div>
    <!-- 5 METRIC CARDS ROW (Exact Layout Matching Image 2) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <!-- Confirmed / Selesai -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Confirmed</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $completedCount }}</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                </svg>
            </div>
        </div>
        <!-- Pending -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Pending</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $pendingCount }}</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
        <!-- Transaksi Hari Ini -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Hari Ini</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $todayTransactions }}</p>
                <p class="text-[10px] font-medium text-slate-400 mt-0.5">Transaksi hari ini</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
        </div>
        <!-- Total Orders -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Total Orders</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalTransactions }}</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
        </div>
        <!-- Total Revenue -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between col-span-2 sm:col-span-1">
            <div>
                <span class="text-xs font-semibold text-slate-500">Total Omset</span>
                <p class="text-lg font-extrabold text-emerald-600 mt-1 leading-tight">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</p>
                <p class="text-[10px] font-medium text-slate-400 mt-0.5">Hari ini Rp{{ number_format($todayRevenue, 0, ',', '.') }}</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>
    <!-- FILTER TABS (Exact Matching Image 2 Style) -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <button @click="statusFilter = 'all'"                 :class="statusFilter === 'all' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"                 class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">            All Orders ({{ $transactions->count() }})
        </button>
        <button @click="statusFilter = 'Dine In'"                 :class="statusFilter === 'Dine In' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"                 class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">            Dine In ({{ $transactions->where('order_type', 'Dine In')->count() }})
        </button>
        <button @click="statusFilter = 'Take Away'"                 :class="statusFilter === 'Take Away' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"                 class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">            Take Away ({{ $transactions->where('order_type', 'Take Away')->count() }})
        </button>
        <button @click="statusFilter = 'Completed'"                 :class="statusFilter === 'Completed' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"                 class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">            Completed ({{ $completedCount }})
        </button>
    </div>
    <!-- RINGKASAN FILTER (real-time, sinkron dengan kartu metrik di atas) -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 text-xs shadow-sm">
        <div class="flex items-center gap-1.5 text-slate-500">
            <span class="font-semibold text-slate-700">Menampilkan</span>
            <span class="font-extrabold text-slate-900" x-text="filteredTransactions.length"></span>
            <span>dari {{ $totalTransactions }} transaksi</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-slate-500">Total nilai:</span>
            <span class="text-sm font-extrabold text-emerald-600" x-text="'Rp' + filteredRevenue.toLocaleString('id-ID')"></span>
        </div>
    </div>
    <!-- MODE 1: GRID VIEW (Exact Card Replica of Image 2) -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <template x-for="item in filteredTransactions" :key="item.id">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <!-- Header Card: Blue circle bag + Invoice + Dine In/Table + Action -->
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-sm shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-extrabold text-slate-900 text-sm tracking-tight" x-text="'#' + item.invoice_number"></p>
                                <p class="text-xs text-slate-500 font-medium mt-0.5">
                                    <span x-text="item.order_type || 'Dine In'"></span>
                                    <span x-show="item.table_number && item.table_number !== '-'" x-text="' • ' + item.table_number"></span>
                                </p>
                            </div>
                        </div>
                        <!-- 3 dots action -->
                        <button @click="openReceipt(item)" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                            </svg>
                        </button>
                    </div>
                    <!-- Token No & Time (Image 2 style) -->
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                        <span class="font-bold text-slate-800" x-text="'Token No : ' + item.id"></span>
                        <div class="flex items-center gap-1 font-mono text-slate-500">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="formatTime(item.created_at)"></span>
                        </div>
                    </div>
                    <!-- Items List with colored dot indicators (Image 2 style) -->
                    <div class="mt-3.5 space-y-2 text-xs">
                        <template x-for="(detail, idx) in item.details.slice(0, 3)" :key="idx">
                            <div class="flex items-center justify-between text-slate-700">
                                <div class="flex items-center gap-2 truncate">
                                    <!-- Green/Red dot square -->
                                    <span class="w-3.5 h-3.5 rounded border border-emerald-500 flex items-center justify-center shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    </span>
                                    <span class="truncate font-medium" x-text="detail.product ? detail.product.name : 'Item Menu'"></span>
                                </div>
                                <span class="font-bold text-slate-900 shrink-0" x-text="'x' + detail.qty"></span>
                            </div>
                        </template>
                        <!-- Notes Callout (Tampil penuh tanpa terpotong) -->
                        <template x-if="item.notes">
                            <div class="bg-amber-50/70 border border-amber-200/60 text-slate-700 px-3 py-2 rounded-xl text-[11px] font-medium flex items-start gap-1.5 mt-2.5">
                                <span class="font-bold text-amber-900 shrink-0">Notes:</span>
                                <span class="break-words leading-relaxed text-slate-800" x-text="item.notes"></span>
                            </div>
                        </template>
                        <!-- + More Items Link -->
                        <template x-if="item.details.length > 3">
                            <button @click="openReceipt(item)" class="text-[11px] font-bold text-blue-600 hover:underline pt-1 block">
                                <span x-text="'+' + (item.details.length - 3) + ' More Items'"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <!-- Footer Card: Billed Badge + Status Badge (Image 2 style) -->
                <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2.5 py-1 rounded-md text-[11px] font-extrabold bg-emerald-50 text-emerald-600 border border-emerald-200">
                            Billed
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                              :class="{
                                  'bg-emerald-100 text-emerald-800': (item.metode_pembayaran || item.payment_method) === 'Tunai' || (item.metode_pembayaran || item.payment_method) === 'Cash',
                                  'bg-blue-100 text-blue-800': (item.metode_pembayaran || item.payment_method) === 'QRIS',
                                  'bg-purple-100 text-purple-800': (item.metode_pembayaran || item.payment_method) === 'Debit/Transfer' || (item.metode_pembayaran || item.payment_method) === 'Transfer'
                              }"
                              x-text="item.metode_pembayaran || item.payment_method || 'Tunai'">
                        </span>
                    </div>
                    <button @click="openReceipt(item)"                             class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-blue-600 bg-slate-100 hover:bg-blue-50 border border-slate-200 flex items-center gap-1.5 transition">
                        <span x-text="'Rp' + Number(item.total_amount).toLocaleString('id-ID')"></span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </div>
    <!-- MODE 2: TABLE VIEW -->
    <div x-show="viewMode === 'table'" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="p-4">Invoice</th>
                        <th class="p-4">Waktu</th>
                        <th class="p-4">Tamu / Meja</th>
                        <th class="p-4">Tipe Pesanan</th>
                        <th class="p-4">Kasir</th>
                        <th class="p-4">Total Tagihan</th>
                        <th class="p-4">Metode Bayar</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="item in filteredTransactions" :key="item.id">
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-4 font-bold text-slate-900" x-text="item.invoice_number"></td>
                            <td class="p-4 text-slate-500" x-text="formatDate(item.created_at)"></td>
                            <td class="p-4 font-medium text-slate-800">
                                <span x-text="item.customer_name || 'Tamu Restoran'"></span>
                                <span class="text-slate-400 block text-[10px]" x-text="item.table_number || '-'"></span>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700" x-text="item.order_type || 'Dine In'"></span>
                            </td>
                            <td class="p-4 text-slate-600" x-text="item.user ? item.user.name : 'Kasir'"></td>
                            <td class="p-4 font-bold text-slate-900" x-text="'Rp' + Number(item.total_amount).toLocaleString('id-ID')"></td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold"
                                      :class="{
                                          'bg-emerald-50 text-emerald-700 border border-emerald-200': (item.metode_pembayaran || item.payment_method) === 'Tunai' || (item.metode_pembayaran || item.payment_method) === 'Cash',
                                          'bg-blue-50 text-blue-700 border border-blue-200': (item.metode_pembayaran || item.payment_method) === 'QRIS',
                                          'bg-purple-50 text-purple-700 border border-purple-200': (item.metode_pembayaran || item.payment_method) === 'Debit/Transfer' || (item.metode_pembayaran || item.payment_method) === 'Transfer'
                                      }"
                                      x-text="item.metode_pembayaran || item.payment_method || 'Tunai'">
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">                                    Lunas
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <button @click="openReceipt(item)" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white font-semibold transition text-xs">                                    Lihat Struk
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    <!-- EMPTY STATE -->
    <template x-if="filteredTransactions.length === 0">
        <div class="bg-white p-12 rounded-2xl border border-slate-200/80 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-800">Tidak ada transaksi ditemukan</h3>
            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan pencarian atau filter status transaksi.</p>
        </div>
    </template>
    <!-- MODAL STRUK PEMBAYARAN THERMAL (Interactive Receipt Modal) -->
    <div x-show="showReceiptModal"          x-cloak          class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="showReceiptModal = false"              class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
                        <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between no-print">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Struk Bukti Pembayaran</span>
                </h3>
                <button @click="showReceiptModal = false" class="text-slate-400 hover:text-slate-600 text-lg font-bold leading-none">&times;</button>
            </div>
            <!-- Receipt Content (Printable) -->
            <div id="receiptPrintArea" class="p-6 overflow-y-auto space-y-4 text-xs font-mono text-slate-800 bg-white">
                <!-- Struk Header -->
                <div class="text-center border-b border-dashed border-slate-300 pb-3">
                    <h2 class="text-base font-extrabold text-slate-900 tracking-wider">Pavillon Noir POS</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ config('pos.store.address') }}</p>
                    <p class="text-[11px] text-slate-500">Telp: {{ config('pos.store.phone') }}</p>
                </div>
                <!-- Info Invoice -->
                <div class="border-b border-dashed border-slate-300 pb-3 space-y-1 text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-slate-500">No. Invoice:</span>
                        <span class="font-bold text-slate-900" x-text="activeReceipt ? activeReceipt.invoice_number : ''"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Waktu:</span>
                        <span class="text-right" x-text="activeReceipt ? formatReceiptDate(activeReceipt.created_at) : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kasir:</span>
                        <span x-text="activeReceipt && activeReceipt.user ? activeReceipt.user.name : 'Kasir'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tipe / Meja:</span>
                        <span x-text="activeReceipt ? (activeReceipt.order_type || 'Dine In') + ' • ' + (activeReceipt.table_number || '-') : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pelanggan:</span>
                        <span x-text="activeReceipt ? (activeReceipt.customer_name || 'Tamu Umum') : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Metode Bayar:</span>
                        <span class="font-bold text-slate-800" x-text="activeReceipt ? (activeReceipt.metode_pembayaran || activeReceipt.payment_method || 'Tunai') : 'Tunai'"></span>
                    </div>
                    <template x-if="activeReceipt && activeReceipt.notes">
                        <div class="pt-1 text-[11px]">
                            <span class="text-slate-500 block">Catatan Pesanan:</span>
                            <span class="font-bold text-slate-800 break-words leading-relaxed" x-text="activeReceipt.notes"></span>
                        </div>
                    </template>
                </div>
                <!-- Daftar Item -->
                <div class="border-b border-dashed border-slate-300 pb-3 space-y-2">
                    <template x-if="activeReceipt && activeReceipt.details">
                        <template x-for="item in activeReceipt.details" :key="item.id">
                            <div>
                                <div class="flex justify-between font-bold text-slate-900">
                                    <span x-text="item.product ? item.product.name : 'Item'"></span>
                                    <span x-text="'Rp' + Number(item.subtotal).toLocaleString('id-ID')"></span>
                                </div>
                                <div class="flex justify-between text-[11px] text-slate-500">
                                    <span x-text="item.qty + ' x Rp' + Number(item.price).toLocaleString('id-ID')"></span>
                                </div>
                            </div>
                        </template>
                    </template>
                </div>
                <!-- Kalkulasi Pembayaran -->
                <div class="space-y-1.5 text-[11px] border-b border-dashed border-slate-300 pb-3">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span x-text="'Rp' + Number(activeReceipt ? activeReceipt.subtotal : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-semibold" x-show="activeReceipt && activeReceipt.discount > 0">
                        <span>Diskon</span>
                        <span x-text="'- Rp' + Number(activeReceipt ? activeReceipt.discount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span x-text="'PB1 / Pajak (' + formatPercent(activeReceipt && activeReceipt.tax_percent !== null ? activeReceipt.tax_percent : settings.tax_percent) + '%)'"></span>
                        <span x-text="'Rp' + Number(activeReceipt ? activeReceipt.tax : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1 border-t border-slate-200">
                        <span>TOTAL</span>
                        <span x-text="'Rp' + Number(activeReceipt ? activeReceipt.total_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-slate-600 pt-1">
                        <span>Bayar (<span x-text="activeReceipt ? (activeReceipt.metode_pembayaran || activeReceipt.payment_method || 'Tunai') : 'Tunai'"></span>)</span>
                        <span x-text="'Rp' + Number(activeReceipt ? activeReceipt.paid_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between font-bold text-slate-800">
                        <span>Kembalian</span>
                        <span x-text="'Rp' + Number(activeReceipt ? activeReceipt.change_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <!-- Footer Struk -->
                <div class="text-center text-[10px] text-slate-400 space-y-0.5 pt-1">
                    <p>Terima Kasih Atas Kunjungan Anda!</p>
                    <p>Makanan Halal & Higienis</p>
                </div>
            </div>
            <!-- Modal Action Buttons -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5 no-print">
                <button @click="showReceiptModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200/80 transition">                    Tutup
                </button>
                <button @click="printReceipt()" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 flex items-center gap-1.5 shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Struk</span>
                </button>
            </div>
        </div>
    </div></div>

<script>
const RESTO_TIMEZONE = @json(config('app.local_timezone', 'Asia/Jakarta'));

function orderHistory() {
    return {
        transactions: @json($transactions),
        settings: @json($settings),
        viewMode: 'grid',
        statusFilter: 'all',
        searchQuery: '',
        showReceiptModal: false,
        activeReceipt: null,

        get filteredTransactions() {
            return this.transactions.filter(item => {
                // Filter status / order type
                const matchStatus = this.statusFilter === 'all'
                    || (this.statusFilter === 'Completed' && item.status === 'Completed')
                    || (item.order_type === this.statusFilter);

                // Filter search
                const query = this.searchQuery.toLowerCase();
                const matchInvoice = item.invoice_number.toLowerCase().includes(query);
                const matchCustomer = item.customer_name ? item.customer_name.toLowerCase().includes(query) : false;

                return matchStatus && (matchInvoice || matchCustomer);
            });
        },

        get filteredRevenue() {
            return this.filteredTransactions.reduce((sum, item) => sum + Number(item.total_amount), 0);
        },

        openReceipt(item) {
            this.activeReceipt = item;
            this.showReceiptModal = true;
        },

        printReceipt() {
            printReceiptElement('receiptPrintArea');
        },

        formatPercent(value) {
            return String(Number(Number(value ?? 0).toFixed(2)));
        },

        formatReceiptDate(dateStr) {
            if (!dateStr) return '';

            const d = new Date(dateStr);
            const date = d.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                timeZone: RESTO_TIMEZONE
            });
            const time = d.toLocaleTimeString('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: RESTO_TIMEZONE
            });

            return date + ' • ' + time + ' WIB';
        },

        formatDate(dateStr) {
            if (!dateStr) return '';

            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                timeZone: RESTO_TIMEZONE
            });
        },

        formatTime(dateStr) {
            if (!dateStr) return '';

            const d = new Date(dateStr);
            return d.toLocaleTimeString('en-GB', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: RESTO_TIMEZONE
            });
        }
    }
}
</script>
@endsection
