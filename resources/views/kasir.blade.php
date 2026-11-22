@extends('layouts.pos', ['title' => 'Kasir POS Pavillon Noir'])
@section('content')
<div x-data="posApp()" class="space-y-5 max-w-[1700px] mx-auto">
        <!-- SUBHEADER: RECENT ORDERS TICKER (Matching Image 3) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-2.5">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Recent Orders</h3>
                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-600 text-[10px] font-bold whitespace-nowrap">{{ $todayOrdersCount }} order hari ini</span>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-[11px] font-bold text-blue-600 hover:underline">
                Lihat Semua &rarr;
            </a>
        </div>
        <div class="flex items-center gap-3 overflow-x-auto pb-1">
            @forelse($recentOrders as $ro)
                <div class="min-w-[210px] p-3 rounded-xl bg-slate-50 border border-slate-200/70 shrink-0 hover:bg-blue-50/50 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-slate-900 truncate">#{{ substr($ro->invoice_number, -6) }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700">                            {{ $ro->order_type ?? 'Dine In' }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $ro->customer_name ?? 'Tamu' }}</p>
                    <div class="mt-2 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                        <span class="font-bold text-slate-800">Rp{{ number_format($ro->total_amount, 0, ',', '.') }}</span>
                        <span class="text-slate-400 font-mono">{{ $ro->created_at_local->format('H:i') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 py-1">Belum ada transaksi hari ini.</p>
            @endforelse
            @if($todayOrdersCount > $recentOrders->count())
                <a href="{{ route('transactions.index') }}"
                   class="min-w-[150px] self-stretch flex flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-slate-300 text-[11px] font-bold text-blue-600 hover:bg-blue-50/60 transition shrink-0 px-3">
                    <span>+{{ $todayOrdersCount - $recentOrders->count() }} order lainnya</span>
                    <span class="text-[10px] font-medium text-slate-400">Lihat semua</span>
                </a>
            @endif
        </div>
    </div>
    <!-- MAIN TWO COLUMNS: MENU CATALOG & ORDER BILL (Matching Image 3) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- KOLOM KIRI: MENU CATEGORIES & CATALOG (8 Cols) -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-4">
                        <!-- Category & Search Bar Header (Image 3 Style) -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Menu Categories</h2>
                        <p class="text-xs text-slate-500">Pilih kategori atau gunakan pencarian menu</p>
                    </div>
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-72">
                        <input type="text"                                x-model="search"                                placeholder="Cari menu makanan/minuman..."                                class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <button x-show="search.length > 0" @click="search = ''" class="absolute right-2.5 top-2.5 text-slate-400 hover:text-slate-600 font-bold text-xs">                            &times;
                        </button>
                    </div>
                </div>
                <!-- Category Chips Horizontal (Image 3 Style) -->
                <div class="flex items-center gap-2.5 overflow-x-auto pb-1 text-xs">
                    <button @click="selectedCategory = 'all'"                             :class="selectedCategory === 'all' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100'"                             class="px-4 py-2.5 rounded-xl font-bold transition whitespace-nowrap flex items-center gap-2">
                        <span>All Menus</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="selectedCategory === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'">                            {{ $products->count() }}
                        </span>
                    </button>
                    @foreach($categories as $category)
                        <button @click="selectedCategory = {{ $category->id }}"                                 :class="selectedCategory === {{ $category->id }} ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100'"                                 class="px-4 py-2.5 rounded-xl font-bold transition whitespace-nowrap flex items-center gap-2">
                            <span>{{ $category->name }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="selectedCategory === {{ $category->id }} ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'">                                {{ $category->products_count ?? $category->products()->count() }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
            <!-- PRODUCT CARDS GRID (Image 3 Style) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4">
                <template x-for="product in filteredProducts" :key="product.id">
                    <div @click="addToCart(product)"                          class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-blue-400 cursor-pointer transition overflow-hidden flex flex-col justify-between group">
                                                <div>
                            <!-- Photo / Banner -->
                            <div class="aspect-[4/3] w-full bg-slate-100 relative overflow-hidden">
                                <template x-if="product.image">
                                    <img :src="product.image" :alt="product.name" class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-300">
                                </template>
                                <template x-if="!product.image">
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-blue-50 to-indigo-50 text-blue-300">
                                        <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                </template>
                                <!-- Stock remaining pill -->
                                <div class="absolute bottom-2 right-2">
                                    <span :class="product.stock <= 0 ? 'text-rose-600' : (product.stock <= 10 ? 'text-amber-600' : 'text-slate-700')"                                          class="inline-flex items-center gap-1.5 rounded-full bg-white/90 backdrop-blur px-2.5 py-1 text-[10px] font-bold shadow-sm ring-1 ring-slate-900/5 transition">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        <span x-text="product.stock <= 0 ? 'Stok habis' : 'Stok ' + product.stock"></span>
                                    </span>
                                </div>
                            </div>
                            <!-- Content Details -->
                            <div class="p-3.5 space-y-1">
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-400 font-medium">
                                    <!-- Non-veg/veg square dot -->
                                    <span class="w-3 h-3 rounded border border-emerald-500 flex items-center justify-center shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    </span>
                                    <span class="truncate uppercase text-[10px] tracking-wider" x-text="product.category ? product.category.name : 'Menu'"></span>
                                </div>
                                <h3 class="font-extrabold text-slate-900 text-sm truncate" x-text="product.name"></h3>
                            </div>
                        </div>
                        <!-- Card Price & Add Button -->
                        <div class="p-3.5 pt-0 flex items-center justify-between">
                            <span class="font-extrabold text-blue-600 text-sm" x-text="formatRupiah(product.price)"></span>
                                                        <!-- Add Button / In-cart count -->
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center font-bold text-sm shadow-sm transition">
                                <template x-if="getItemQtyInCart(product.id) === 0">
                                    <span>+</span>
                                </template>
                                <template x-if="getItemQtyInCart(product.id) > 0">
                                    <span x-text="getItemQtyInCart(product.id)"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
            <!-- Empty Products Notice -->
            <template x-if="filteredProducts.length === 0">
                <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center">
                    <p class="text-sm font-semibold text-slate-700">Tidak ada menu yang sesuai</p>
                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan pencarian atau ganti kategori.</p>
                </div>
            </template>
        </div>
        <!-- KOLOM KANAN: ORDER BILL / CART PANEL (4-5 Cols, Matching Image 3) -->
        <div class="lg:col-span-5 xl:col-span-4 sticky top-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-md overflow-hidden flex flex-col">
                                <!-- Cart Header: Order ID + Time -->
                <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div>
                        <span class="text-xs font-extrabold text-slate-900 block" x-text="'Order #' + generatedOrderNo"></span>
                        <span class="text-[11px] text-slate-400" id="cartHeaderTime">{{ now(config('app.local_timezone', 'Asia/Jakarta'))->format('d M, Y • H:i') }}</span>
                    </div>
                    <button @click="clearCart()" x-show="cart.length > 0" class="text-[11px] font-bold text-rose-600 hover:underline">                        Kosongkan
                    </button>
                </div>
               <!-- Order Type Tabs (Dine In, Take Away) --><div class="p-3 border-b border-slate-100 grid grid-cols-2 gap-2 bg-white">
    <button @click="orderType = 'Dine In'"             :class="orderType === 'Dine In' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 font-semibold'"             class="py-2 rounded-xl text-xs transition flex items-center justify-center gap-1">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
        </svg>
        <span>Dine In</span>
    </button>
    <button @click="orderType = 'Take Away'"             :class="orderType === 'Take Away' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 font-semibold'"             class="py-2 rounded-xl text-xs transition flex items-center justify-center gap-1">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        </svg>
        <span>Take Away</span>
    </button>
     </div>
                <!-- Customer & Table Input (Nomor meja HANYA untuk Dine In) -->
                <div class="px-4 py-3 border-b border-slate-100 text-xs bg-slate-50/40">
                    <!-- OPSI 1: DINE IN (Tampilkan Nama Tamu & Nomor Meja) -->
                    <template x-if="orderType === 'Dine In'">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Tamu</label>
                                <input type="text" x-model="customerName" placeholder="Tamu Restoran"                                        class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor Meja *</label>
                                <input type="text" x-model="tableNumber" placeholder="Contoh: Meja 01"                                        class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-blue-500">
                            </div>
                        </div>
                    </template>
                    <!-- OPSI 2: TAKE AWAY (Hanya Nama Pelanggan, TANPA Nomor Meja) -->
                    <template x-if="orderType === 'Take Away'">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold uppercase text-slate-500">Nama Pelanggan</label>
                                <span class="text-[10px] text-blue-600 font-semibold bg-blue-50 px-2 py-0.5 rounded">Bawa Pulang (Take Away)</span>
                            </div>
                            <input type="text" x-model="customerName" placeholder="Masukkan nama pelanggan..."                                    class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-white focus:ring-1 focus:ring-blue-500">
                        </div>
                    </template>
                    <!-- Ordered Menus Section Header (Image 3 Style) -->
                <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span class="font-bold text-slate-800">Ordered Menus</span>
                    <span class="text-[11px]" x-text="'Total Items: ' + totalCartItems"></span>
                </div>
                <!-- Ordered Items List -->
                <div class="p-4 max-h-72 overflow-y-auto divide-y divide-slate-100 space-y-3">
                    <template x-if="cart.length === 0">
                        <div class="py-10 text-center text-slate-400">
                            <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <p class="text-xs font-semibold">Keranjang masih kosong</p>
                            <p class="text-[11px] mt-0.5">Pilih menu di sebelah kiri untuk memesan.</p>
                        </div>
                    </template>
                    <template x-for="(item, index) in cart" :key="item.id">
                        <div class="pt-3 first:pt-0">
                            <div class="flex items-start justify-between gap-3 text-xs">
                                <!-- Info Menu -->
                                <div class="flex-1 min-w-0">
                                    <p class="font-bold text-slate-900 truncate" x-text="item.name"></p>
                                    <p class="text-[11px] text-slate-400" x-text="formatRupiah(item.price)"></p>
                                </div>
                                <!-- Stepper (- Qty +) & Subtotal (Image 3 style) -->
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="flex items-center bg-slate-100 rounded-lg p-0.5 border border-slate-200">
                                        <button @click="updateQty(index, -1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-700 hover:bg-white rounded transition">-</button>
                                        <span class="w-6 text-center font-extrabold text-xs text-slate-900" x-text="item.qty"></span>
                                        <button @click="updateQty(index, 1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-700 hover:bg-white rounded transition">+</button>
                                    </div>
                                    <span class="font-extrabold text-slate-900 text-xs w-16 text-right" x-text="formatRupiah(item.price * item.qty)"></span>
                                    <!-- Delete Item Button -->
                                    <button @click="removeItem(index)" class="text-slate-400 hover:text-rose-600 p-1" title="Hapus">                                        &times;
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
                <!-- Notes Input Field -->
                <div class="px-4 py-2 border-t border-slate-100 bg-slate-50/50">
                    <input type="text" x-model="orderNotes" placeholder="Catatan pesanan (misal: Jangan pedas)..."                            class="w-full px-3 py-1.5 text-[11px] rounded-lg border border-slate-200 bg-white">
                </div>
                <!-- PAYMENT SUMMARY (Image 3 Style) -->
                <div class="p-4 border-t border-slate-200 bg-slate-50 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Sub Total</span>
                        <span class="font-bold text-slate-800" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <!-- Diskon Bertingkat -->
                    <div class="flex justify-between text-emerald-600 font-semibold" x-show="discountPercent > 0">
                        <span class="flex items-center gap-1">
                            <span>Diskon</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-700 font-bold" x-text="discountPercent + '%'"></span>
                        </span>
                        <span x-text="'- ' + formatRupiah(discountAmount)"></span>
                    </div>
                    <!-- Pajak 10% -->
                    <div class="flex justify-between text-slate-600">
                        <span>Pajak Restoran (10%)</span>
                        <span class="font-bold text-slate-800" x-text="formatRupiah(taxAmount)"></span>
                    </div>
                    <!-- Total Tagihan -->
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-baseline">
                        <span class="text-sm font-extrabold text-slate-900">Total Tagihan</span>
                        <span class="text-xl font-extrabold text-blue-600" x-text="formatRupiah(totalAmount)"></span>
                    </div>
                    <!-- Input Nominal Pembayaran -->
                    <div class="pt-3">
                        <div class="flex justify-between items-center mb-1">
                            <label class="text-[11px] font-bold text-slate-700 uppercase">Uang Diterima (Rp)</label>
                            <span class="text-[10px] text-slate-400">Pilih cepat / ketik:</span>
                        </div>
                                                <!-- Quick Cash Pills -->
                        <div class="flex items-center gap-1.5 mb-2 overflow-x-auto pb-1">
                            <button @click="paidAmount = totalAmount" class="px-2 py-1 rounded bg-white border border-slate-200 hover:border-blue-500 text-[10px] font-bold text-slate-700 shrink-0">                                Uang Pas
                            </button>
                            <button @click="paidAmount = 50000" class="px-2 py-1 rounded bg-white border border-slate-200 hover:border-blue-500 text-[10px] font-bold text-slate-700 shrink-0">                                50.000
                            </button>
                            <button @click="paidAmount = 100000" class="px-2 py-1 rounded bg-white border border-slate-200 hover:border-blue-500 text-[10px] font-bold text-slate-700 shrink-0">                                100.000
                            </button>
                            <button @click="paidAmount = 200000" class="px-2 py-1 rounded bg-white border border-slate-200 hover:border-blue-500 text-[10px] font-bold text-slate-700 shrink-0">                                200.000
                            </button>
                        </div>
                        <input type="number"                                x-model.number="paidAmount"                                min="0"                                placeholder="Masukkan nominal bayar..."                                class="w-full px-3 py-2 text-sm font-bold rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-blue-500">
                    </div>
                    <!-- Kembalian Live -->
                    <div class="pt-1 flex justify-between items-center text-xs font-bold">
                        <span class="text-slate-600">Kembalian:</span>
                        <span :class="changeAmount < 0 ? 'text-rose-600' : 'text-slate-900'"                               class="text-sm font-extrabold"                               x-text="changeAmount < 0 ? 'Kurang ' + formatRupiah(Math.abs(changeAmount)) : formatRupiah(changeAmount)"></span>
                    </div>
                    <!-- Primary Action Button (Place an Order) - Exact Match Image 3 -->
                    <button @click="submitOrder()"                             :disabled="cart.length === 0 || paidAmount < totalAmount || loading"                             class="w-full mt-3 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-extrabold text-sm shadow-lg shadow-blue-500/25 transition flex items-center justify-center gap-2">
                        <svg x-show="loading" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span x-text="loading ? 'Memproses Transaksi...' : 'Place an Order (Bayar Sekarang)'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL SUKSES & STRUK INSTAN SETELAH TRANSAKSI -->
    <div x-show="showSuccessModal"          x-cloak          class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
                <div @click.away="closeSuccessModal()"              class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
                        <div class="p-6 text-center border-b border-slate-100 bg-emerald-50/50">
                <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900">Transaksi Berhasil!</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pesanan telah berhasil dicatat ke sistem kasir.</p>
                <div class="mt-3 p-3 rounded-xl bg-white border border-emerald-200 text-xs flex justify-between items-center font-mono">
                    <span class="text-slate-500">Kembalian Pelanggan:</span>
                    <span class="text-base font-extrabold text-emerald-700" x-text="formatRupiah(lastChange)"></span>
                </div>
            </div>
            <!-- Receipt Preview (Printable) -->
            <div id="posReceiptPrintArea" class="p-6 overflow-y-auto space-y-4 text-xs font-mono text-slate-800 bg-white">
                <!-- Struk Header -->
                <div class="text-center border-b border-dashed border-slate-300 pb-3">
                    <h2 class="text-base font-extrabold text-slate-900 tracking-wider">Pavillon Noir POS</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Jl. Bima Valiant No 67, Ngawi Timur</p>
                    <p class="text-[11px] text-slate-500">Telp: 085725917879</p>
                </div>
                <!-- Info Invoice -->
                <div class="border-b border-dashed border-slate-300 pb-3 space-y-1 text-[11px]">
                    <div class="flex justify-between">
                        <span class="text-slate-500">No. Invoice:</span>
                        <span class="font-bold text-slate-900" x-text="lastTransaction ? lastTransaction.invoice_number : lastInvoice"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500 shrink-0">Waktu:</span>
                        <span class="text-right" x-text="lastTransaction ? formatReceiptDate(lastTransaction.created_at) : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kasir:</span>
                        <span x-text="lastTransaction && lastTransaction.user ? lastTransaction.user.name : 'Kasir'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tipe / Meja:</span>
                        <span x-text="lastTransaction ? (lastTransaction.order_type || 'Dine In') + ' • ' + (lastTransaction.table_number || '-') : ''"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pelanggan:</span>
                        <span x-text="lastTransaction ? (lastTransaction.customer_name || 'Tamu Umum') : ''"></span>
                    </div>
                    <template x-if="lastTransaction && lastTransaction.notes">
                        <div class="pt-1 text-[11px]">
                            <span class="text-slate-500 block">Catatan Pesanan:</span>
                            <span class="font-bold text-slate-800 break-words leading-relaxed" x-text="lastTransaction.notes"></span>
                        </div>
                    </template>
                </div>
                <!-- Daftar Item -->
                <div class="border-b border-dashed border-slate-300 pb-3 space-y-2">
                    <template x-if="lastTransaction && lastTransaction.details">
                        <template x-for="item in lastTransaction.details" :key="item.id">
                            <div>
                                <div class="flex justify-between gap-3 font-bold text-slate-900">
                                    <span class="break-words" x-text="item.product ? item.product.name : 'Item Menu'"></span>
                                    <span class="shrink-0" x-text="'Rp' + Number(item.subtotal).toLocaleString('id-ID')"></span>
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
                        <span x-text="'Rp' + Number(lastTransaction ? lastTransaction.subtotal : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 font-semibold" x-show="lastTransaction && Number(lastTransaction.discount) > 0">
                        <span>Diskon</span>
                        <span x-text="'- Rp' + Number(lastTransaction ? lastTransaction.discount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>PB1 / Pajak (10%)</span>
                        <span x-text="'Rp' + Number(lastTransaction ? lastTransaction.tax : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1 border-t border-slate-200">
                        <span>TOTAL</span>
                        <span x-text="'Rp' + Number(lastTransaction ? lastTransaction.total_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between text-slate-600 pt-1">
                        <span>Bayar (<span x-text="lastTransaction ? (lastTransaction.payment_method || 'Tunai') : 'Tunai'"></span>)</span>
                        <span x-text="'Rp' + Number(lastTransaction ? lastTransaction.paid_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                    <div class="flex justify-between font-bold text-slate-800">
                        <span>Kembalian</span>
                        <span x-text="'Rp' + Number(lastTransaction ? lastTransaction.change_amount : 0).toLocaleString('id-ID')"></span>
                    </div>
                </div>
                <!-- Footer Struk -->
                <div class="text-center text-[10px] text-slate-400 space-y-0.5 pt-1">
                    <p>Terima Kasih Atas Kunjungan Anda!</p>
                    <p>Makanan Halal & Higienis</p>
                </div>
            </div>
            <!-- Action Buttons -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center gap-2.5">
                <button @click="closeSuccessModal()" class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-slate-200 hover:bg-slate-300 text-slate-700 transition">                    Pesanan Baru
                </button>
                <button @click="printReceiptWindow()" class="flex-1 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm flex items-center justify-center gap-1.5 transition">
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

function posApp() {
    return {
        products: @json($products),
        categories: @json($categories),
        search: '',
        selectedCategory: 'all',
        orderType: 'Dine In',
        customerName: '',
        tableNumber: 'Meja 01',
        orderNotes: '',
        cart: [],
        paidAmount: 0,
        loading: false,
        showSuccessModal: false,
        lastInvoice: '',
        lastChange: 0,
        lastTransaction: null,
        generatedOrderNo: Math.floor(10000 + Math.random() * 90000),

        get filteredProducts() {
            return this.products.filter(p => {
                const matchCat = this.selectedCategory === 'all' || p.category_id === this.selectedCategory;
                const matchSearch = p.name.toLowerCase().includes(this.search.toLowerCase());
                return matchCat && matchSearch;
            });
        },

        get totalCartItems() {
            return this.cart.reduce((sum, item) => sum + item.qty, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
        },

        get discountPercent() {
            if (this.subtotal >= 100000) return 15;
            if (this.subtotal >= 50000) return 10;
            return 0;
        },

        get discountAmount() {
            return this.subtotal * (this.discountPercent / 100);
        },

        get taxAmount() {
            return (this.subtotal - this.discountAmount) * 0.10;
        },

        get totalAmount() {
            return (this.subtotal - this.discountAmount) + this.taxAmount;
        },

        get changeAmount() {
            return this.paidAmount - this.totalAmount;
        },

        getItemQtyInCart(productId) {
            const item = this.cart.find(i => i.id === productId);
            return item ? item.qty : 0;
        },

        addToCart(product) {
            const existing = this.cart.find(i => i.id === product.id);

            if (existing) {
                if (existing.qty < product.stock) {
                    existing.qty++;
                } else {
                    alert('Jumlah pesanan sudah mencapai batas stok tersedia (' + product.stock + ').');
                }
            } else {
                this.cart.push({
                    id: product.id,
                    name: product.name,
                    price: Number(product.price),
                    qty: 1,
                    stock: product.stock,
                    image: product.image
                });
            }
        },

        updateQty(index, delta) {
            const item = this.cart[index];
            const nextQty = item.qty + delta;

            if (nextQty <= 0) {
                this.cart.splice(index, 1);
            } else if (nextQty <= item.stock) {
                item.qty = nextQty;
            } else {
                alert('Stok maksimal hanya ' + item.stock);
            }
        },

        removeItem(index) {
            this.cart.splice(index, 1);
        },

        clearCart() {
            if (confirm('Kosongkan semua pesanan dalam keranjang?')) {
                this.cart = [];
                this.paidAmount = 0;
            }
        },

        formatRupiah(num) {
            return 'Rp' + Math.round(num).toLocaleString('id-ID');
        },

        async submitOrder() {
            if (this.cart.length === 0) {
                alert('Pilih minimal satu menu terlebih dahulu.');
                return;
            }

            if (this.paidAmount < this.totalAmount) {
                alert('Nominal uang pembayaran kurang dari total tagihan.');
                return;
            }

            this.loading = true;

            try {
                const res = await fetch('{{ route("pos.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        items: this.cart,
                        paid_amount: this.paidAmount,
                        order_type: this.orderType,
                        customer_name: this.customerName || (this.orderType === 'Dine In' ? 'Tamu Restoran' : 'Pelanggan ' + this.orderType),
                        table_number: this.orderType === 'Dine In' ? (this.tableNumber || 'Meja 01') : '-',
                        notes: this.orderNotes
                    })
                });

                const data = await res.json();

                if (data.success) {
                    this.lastInvoice = data.invoice;
                    this.lastChange = data.change;
                    this.lastTransaction = data.transaction;
                    this.showSuccessModal = true;

                    // Reset keranjang
                    this.cart = [];
                    this.paidAmount = 0;
                    this.orderNotes = '';
                    this.customerName = '';
                } else {
                    alert(data.message || 'Gagal menyimpan transaksi.');
                }
            } catch (e) {
                alert('Terjadi kendala jaringan saat memproses transaksi.');
            } finally {
                this.loading = false;
            }
        },

        closeSuccessModal() {
            this.showSuccessModal = false;
            window.location.reload();
        },

        printReceiptWindow() {
            printReceiptElement('posReceiptPrintArea');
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
        }
    }
}
</script>
@endsection
