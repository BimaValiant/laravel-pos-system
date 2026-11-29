@extends('layouts.pos', ['title' => 'Layar Dapur (KDS)'])

@section('content')
<div x-data="kdsApp()" x-init="initKds()" class="space-y-6 max-w-[1700px] mx-auto pb-10">
    
    <!-- PAGE TITLE & CONTROLS -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Layar Dapur (Orders)</h1>
            <button type="button" 
                    @click="fetchOrders(true)"
                    :class="isRefreshing ? 'animate-spin text-blue-600' : 'text-slate-400 hover:text-slate-700'"
                    title="Segarkan pesanan"
                    class="p-1 rounded-lg hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>

        <div class="flex items-center gap-2">
            <!-- Audio Chime Toggle -->
            <button type="button" 
                    @click="soundEnabled = !soundEnabled"
                    :class="soundEnabled ? 'text-blue-600 bg-blue-50 border-blue-200' : 'text-slate-400 bg-white border-slate-200'"
                    class="px-3 py-1.5 rounded-lg border text-xs font-semibold flex items-center gap-1.5 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                </svg>
                <span x-text="soundEnabled ? 'Suara Aktif' : 'Senyap'"></span>
            </button>
            <span class="text-xs text-slate-400 font-mono hidden sm:inline" x-text="'Sync: ' + lastSyncTime"></span>
        </div>
    </div>

    <!-- METRICS CARDS (Matching Streak House / Reference Style) -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <!-- Confirmed / Menunggu -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-[0_1px_3px_rgba(0,0,0,0.04)] flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Menunggu</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1" x-text="counts.menunggu"></h3>
            </div>
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                </svg>
            </div>
        </div>

        <!-- Processing / Dimasak -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-[0_1px_3px_rgba(0,0,0,0.04)] flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Sedang Dimasak</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1" x-text="counts.dimasak"></h3>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
        </div>

        <!-- Siap Saji Hari Ini -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-[0_1px_3px_rgba(0,0,0,0.04)] flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Siap Saji Hari Ini</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1" x-text="counts.siap_saji"></h3>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>

        <!-- Total Pesanan Aktif -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-[0_1px_3px_rgba(0,0,0,0.04)] flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500">Total Antrean Aktif</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1" x-text="counts.total_active"></h3>
            </div>
            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- FILTER TABS (All Orders, Pending, In Progress, Completed) -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <button type="button"
                @click="filter = 'all'"
                :class="filter === 'all' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-white text-slate-700 font-medium border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-lg transition whitespace-nowrap">
            All Orders (<span x-text="counts.total_active"></span>)
        </button>

        <button type="button"
                @click="filter = 'menunggu'"
                :class="filter === 'menunggu' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-white text-slate-700 font-medium border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-lg transition whitespace-nowrap">
            Pending (<span x-text="counts.menunggu"></span>)
        </button>

        <button type="button"
                @click="filter = 'dimasak'"
                :class="filter === 'dimasak' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-white text-slate-700 font-medium border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-lg transition whitespace-nowrap">
            In Progress (<span x-text="counts.dimasak"></span>)
        </button>

        <button type="button"
                @click="filter = 'siap_saji'"
                :class="filter === 'siap_saji' ? 'bg-blue-600 text-white font-bold shadow-sm' : 'bg-white text-slate-700 font-medium border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-lg transition whitespace-nowrap">
            Completed (<span x-text="counts.siap_saji"></span>)
        </button>
    </div>

    <!-- TOAST NOTIFICATION -->
    <div x-show="toast.show" 
         x-transition
         class="fixed bottom-6 right-6 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg flex items-center gap-2"
         style="display: none;">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="toast.message"></span>
    </div>

    <!-- ACTIVE ORDERS GRID -->
    <div x-show="filter !== 'siap_saji'">
        <!-- Empty State -->
        <div x-show="displayedOrders.length === 0" class="bg-white rounded-xl border border-slate-200 p-12 text-center shadow-xs">
            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <p class="text-sm font-bold text-slate-800">Tidak ada antrean pesanan</p>
            <p class="text-xs text-slate-400 mt-0.5">Semua pesanan dapur saat ini telah selesai dimasak.</p>
        </div>

        <!-- Order Cards (Exact Layout of Image 1 / Streak House) -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" x-show="displayedOrders.length > 0">
            <template x-for="order in displayedOrders" :key="order.id">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-4 flex flex-col justify-between hover:border-slate-300 transition">
                    
                    <div>
                        <!-- Top Header: Blue Icon + Order # + Dine In / Table + Menu Dots -->
                        <div class="flex items-start justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <!-- Blue Circle Bag Icon (Matching Image 1) -->
                                <div class="w-11 h-11 rounded-full bg-blue-600 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900" x-text="'#' + order.invoice_short"></h4>
                                    <p class="text-xs text-slate-500 font-medium">
                                        <span x-text="order.order_type"></span>
                                        <template x-if="order.order_type === 'Dine In'">
                                            <span> &nbsp;Table No : <strong class="text-slate-700" x-text="order.table_number.replace('Meja ', '')"></strong></span>
                                        </template>
                                    </p>
                                </div>
                            </div>

                            <!-- Customer Name -->
                            <div class="text-right">
                                <span class="text-xs text-slate-400 font-medium" x-text="order.customer_name"></span>
                            </div>
                        </div>

                        <!-- Sub Header: Token No & Time (Matching Image 1) -->
                        <div class="flex items-center justify-between py-2 text-xs font-semibold text-slate-700">
                            <div>
                                <span>Token No : </span>
                                <strong class="text-slate-900" x-text="order.id"></strong>
                            </div>
                            <div class="flex items-center gap-1 font-mono text-slate-500">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span x-text="order.time"></span>
                            </div>
                        </div>

                        <!-- Items List (Matching Image 1 Item Dots) -->
                        <div class="space-y-2 py-2">
                            <template x-for="(item, idx) in order.items" :key="idx">
                                <div class="flex items-center justify-between text-xs py-0.5">
                                    <div class="flex items-center gap-2 min-w-0 pr-2">
                                        <!-- Square veg/nonveg bullet like reference -->
                                        <span class="w-3 h-3 rounded-xs border border-emerald-500 flex items-center justify-center shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        </span>
                                        <span class="font-medium text-slate-800 truncate" x-text="item.name"></span>
                                    </div>
                                    <span class="font-bold text-slate-600 font-mono text-xs" x-text="'×' + item.qty"></span>
                                </div>
                            </template>
                        </div>

                        <!-- Notes Block (Matching Image 1: Gray box with (i) Notes: Extra Spicy) -->
                        <template x-if="order.notes && order.notes.trim().length > 0">
                            <div class="my-2 bg-slate-50 border border-slate-200/70 rounded-lg px-3 py-1.5 flex items-center gap-2 text-xs text-slate-700">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="truncate">
                                    <strong>Notes :</strong> <span x-text="order.notes"></span>
                                </span>
                            </div>
                        </template>
                    </div>

                    <!-- Card Footer (Matching Image 1: Billed on left, Status Dropdown on right) -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between mt-3">
                        <!-- Billed Tag -->
                        <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Billed
                        </span>

                        <!-- Action Button / Status Dropdown Pill -->
                        <div>
                            <!-- Jika Menunggu: Tombol Pending / Mulai Masak -->
                            <template x-if="order.status_dapur === 'menunggu'">
                                <button type="button" 
                                        @click="updateStatus(order.id, 'dimasak')"
                                        :disabled="isUpdating === order.id"
                                        title="Klik untuk mulai masak (In Progress)"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center gap-1.5 transition">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <span>Pending</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            </template>

                            <!-- Jika Dimasak: Tombol In Progress / Selesaikan -->
                            <template x-if="order.status_dapur === 'dimasak'">
                                <button type="button" 
                                        @click="updateStatus(order.id, 'siap_saji')"
                                        :disabled="isUpdating === order.id"
                                        title="Klik untuk menyelesaikan (Siap Saji)"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center gap-1.5 transition shadow-xs">
                                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                                    <span>In Progress</span>
                                    <svg class="w-3.5 h-3.5 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- TAB COMPLETED ORDERS -->
    <div x-show="filter === 'siap_saji'">
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-slate-900">Completed Orders (Siap Saji Hari Ini)</h3>
                    <p class="text-xs text-slate-400">Daftar pesanan yang telah selesai diproses oleh dapur hari ini</p>
                </div>
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span x-text="counts.siap_saji"></span> Pesanan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Invoice</th>
                            <th class="py-3 px-4">Tipe & Meja</th>
                            <th class="py-3 px-4">Tamu</th>
                            <th class="py-3 px-4">Daftar Menu</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($completedOrders as $co)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 font-bold text-slate-900">#{{ substr($co->invoice_number, -6) }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-medium text-slate-700">{{ $co->order_type }}</span>
                                    <span class="text-slate-400">({{ $co->table_number }})</span>
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-800">{{ $co->customer_name }}</td>
                                <td class="py-3 px-4">
                                    <div class="space-y-0.5">
                                        @foreach($co->details as $d)
                                            <div>
                                                <span>{{ $d->product->name ?? 'Menu' }}</span>
                                                <span class="text-slate-400 font-mono font-bold">×{{ $d->qty }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-slate-400 italic">
                                    {{ $co->notes ?: '-' }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Completed
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" 
                                            @click="updateStatus({{ $co->id }}, 'dimasak')"
                                            class="text-xs font-semibold text-blue-600 hover:underline">
                                        Kembalikan ke Antrean
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">
                                    Belum ada pesanan yang selesai dimasak hari ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function kdsApp() {
    return {
        filter: 'all',
        soundEnabled: true,
        isRefreshing: false,
        isUpdating: null,
        pollingTimer: null,
        lastSyncTime: 'Baru saja',
        toast: {
            show: false,
            message: '',
            timer: null
        },
        counts: {
            menunggu: {{ $menungguCount }},
            dimasak: {{ $dimasakCount }},
            siap_saji: {{ $siapSajiCount }},
            total_active: {{ $orders->count() }}
        },
        orders: [
            @foreach($orders as $o)
            {
                id: {{ $o->id }},
                invoice_number: '{{ $o->invoice_number }}',
                invoice_short: '{{ substr($o->invoice_number, -6) }}',
                order_type: '{{ $o->order_type ?? "Dine In" }}',
                customer_name: '{{ addslashes($o->customer_name ?: "Tamu Restoran") }}',
                table_number: '{{ addslashes($o->table_number ?: ($o->order_type === "Take Away" ? "Take Away" : "Meja 01")) }}',
                status_dapur: '{{ $o->status_dapur ?: "menunggu" }}',
                notes: '{{ addslashes(str_replace(["\r", "\n"], " ", $o->notes ?? "")) }}',
                time: '{{ $o->created_at_local ? $o->created_at_local->format("h:i A") : "" }}',
                items: [
                    @foreach($o->details as $d)
                    {
                        name: '{{ addslashes($d->product->name ?? "Menu") }}',
                        qty: {{ $d->qty }}
                    },
                    @endforeach
                ]
            },
            @endforeach
        ],

        initKds() {
            this.pollingTimer = setInterval(() => {
                this.fetchOrders(false);
            }, 5000);
        },

        get displayedOrders() {
            if (this.filter === 'menunggu') {
                return this.orders.filter(o => o.status_dapur === 'menunggu');
            }
            if (this.filter === 'dimasak') {
                return this.orders.filter(o => o.status_dapur === 'dimasak');
            }
            return this.orders;
        },

        async fetchOrders(manual = false) {
            if (manual) this.isRefreshing = true;

            try {
                const response = await fetch('{{ route("dapur.data") }}', {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) return;

                const data = await response.json();
                if (data.success) {
                    if (data.orders.length > this.orders.length && this.soundEnabled) {
                        this.playNotificationChime();
                    }

                    this.orders = data.orders.map(o => ({
                        ...o,
                        time: o.time
                    }));
                    this.counts = data.counts;
                    this.lastSyncTime = data.timestamp;

                    if (manual) {
                        this.showToast('Data antrean dapur berhasil disinkronkan');
                    }
                }
            } catch (err) {
                console.error('Error fetching KDS data:', err);
            } finally {
                if (manual) this.isRefreshing = false;
            }
        },

        async updateStatus(orderId, targetStatus) {
            this.isUpdating = orderId;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch(`/dapur/${orderId}/status`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ status: targetStatus })
                });

                const result = await response.json();

                if (result.success) {
                    if (targetStatus === 'siap_saji') {
                        this.orders = this.orders.filter(o => o.id !== orderId);
                        this.counts.siap_saji++;
                        if (this.counts.dimasak > 0) this.counts.dimasak--;
                        this.counts.total_active = this.orders.length;
                        this.showToast('Pesanan selesai & siap saji');
                    } else {
                        const target = this.orders.find(o => o.id === orderId);
                        if (target) {
                            target.status_dapur = targetStatus;
                        }
                        if (targetStatus === 'dimasak') {
                            this.counts.menunggu = Math.max(0, this.counts.menunggu - 1);
                            this.counts.dimasak++;
                            this.showToast('Pesanan diproses masak');
                        } else if (targetStatus === 'menunggu') {
                            this.counts.dimasak = Math.max(0, this.counts.dimasak - 1);
                            this.counts.menunggu++;
                            this.showToast('Pesanan kembali ke antrean');
                        }
                    }

                    setTimeout(() => this.fetchOrders(false), 500);
                }
            } catch (err) {
                console.error('Gagal update status:', err);
            } finally {
                this.isUpdating = null;
            }
        },

        showToast(msg) {
            this.toast.message = msg;
            this.toast.show = true;
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast.timer = setTimeout(() => {
                this.toast.show = false;
            }, 2500);
        },

        playNotificationChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15);
                gain.gain.setValueAtTime(0.12, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (e) {}
        }
    };
}
</script>
@endsection
