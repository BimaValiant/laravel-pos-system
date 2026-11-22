<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Pavillon Noir' }} - POS & Kasir Restoran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        [x-cloak] { display: none !important; }
        #print-root { display: none; }
        @media print {
            @page { size: 80mm auto; margin: 3mm; }

            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white !important; }

            /* Hanya area struk yang dicetak (ukuran kertas thermal 80mm). */
            body.receipt-printing { overflow: visible !important; height: auto !important; }
            body.receipt-printing > *:not(#print-root) { display: none !important; }
            body.receipt-printing #print-root {
                display: block !important;
                width: 80mm;
                margin: 0 auto;
                color: #0f172a;
            }
            body.receipt-printing #print-root .receipt-paper {
                width: 100% !important;
                max-height: none !important;
                overflow: visible !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
<body class="h-full text-slate-800 antialiased overflow-hidden" x-data="{ sidebarOpen: false }">
    <div class="h-screen flex overflow-hidden">
        
        <!-- Backdrop mobile -->
        <div x-show="sidebarOpen" 
             x-cloak 
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden transition-opacity">
        </div>

        <!-- SIDEBAR (Modern Clean White SaaS Style) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'" 
               class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/90 flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 shadow-sm lg:shadow-none">
            
            <div class="flex flex-col h-full">
                <!-- Brand Header -->
                <div class="h-16 px-6 border-b border-slate-100 flex items-center justify-between">
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-blue-500/25">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-lg font-bold text-slate-900 tracking-tight leading-none block">Pavillon Noir</span>
                            <span class="text-[11px] font-semibold text-blue-600 tracking-wide uppercase">POS & Resto</span>
                        </div>
                    </a>
                    <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation List -->
                <div class="flex-1 px-4 py-5 space-y-6 overflow-y-auto">
                    <div>
                        <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">MAIN</p>
                        <nav class="space-y-1.5">
                            <!-- Dashboard -->
                            <a href="{{ route('dashboard') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                                <svg class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span>Dashboard</span>
                            </a>

                            <!-- Kasir (POS) -->
                            <a href="{{ route('pos.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('pos.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                                <svg class="w-5 h-5 {{ request()->routeIs('pos.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <span>Kasir (POS)</span>
                            </a>

                            <!-- Produk & Kategori -->
                            <a href="{{ route('products.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                                <svg class="w-5 h-5 {{ request()->routeIs('products.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                                <span>Produk & Kategori</span>
                            </a>

                            <!-- Riwayat Transaksi -->
                            <a href="{{ route('transactions.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('transactions.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                                <svg class="w-5 h-5 {{ request()->routeIs('transactions.*') ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                </svg>
                                <span>Riwayat Transaksi</span>
                            </a>
                        </nav>
                    </div>
                </div>

                <!-- User Profile & Logout Bottom Card -->
                <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm border-2 border-white shadow-sm">
                            {{ strtoupper(substr(Auth::user()->name ?? 'K', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate">{{ Auth::user()->name ?? 'Kasir' }}</p>
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                            </span>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 rounded-lg transition-colors border border-rose-200/60">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar Aplikasi</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- MAIN WRAPPER -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden bg-[#F8FAFC]">
            
            <!-- TOP NAVBAR (Matching Reference Bar) -->
            <header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between shrink-0 z-10 no-print">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <!-- Restaurant Branch Badge -->
                    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100/80 text-slate-700 text-xs font-medium border border-slate-200/60">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="font-bold text-slate-900">Pavillon Noir Outlet Pusat</span>
                        <span class="text-slate-400">|</span>
                        <span>Kasir Aktif</span>
                    </div>

                    <!-- Quick Nav Buttons (Matching Image 2/3 Header) -->
                    <div class="hidden md:flex items-center gap-1.5 ml-3">
                        <a href="{{ route('pos.index') }}" 
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request()->routeIs('pos.*') ? 'bg-blue-50 text-blue-600 border border-blue-200/60' : 'text-slate-600 hover:bg-slate-100' }}">
                            + POS Transaksi
                        </a>
                        <a href="{{ route('transactions.index') }}" 
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors {{ request()->routeIs('transactions.*') ? 'bg-blue-50 text-blue-600 border border-blue-200/60' : 'text-slate-600 hover:bg-slate-100' }}">
                            Riwayat Pesanan
                        </a>
                    </div>
                </div>

                <!-- Right Header Actions -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Live Clock -->
                    <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200/80 text-xs text-slate-600 font-mono" id="liveClockWidget">
                        <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span id="liveTimeText">Memuat waktu...</span>
                    </div>

                    <!-- Kasir Profile Pill -->
                    <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                            {{ strtoupper(substr(Auth::user()->name ?? 'K', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-bold text-slate-800 leading-tight">{{ Auth::user()->name ?? 'Kasir' }}</p>
                            <p class="text-[10px] text-slate-400">Kasir</p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- FLASH ALERTS -->
            @if(session('success'))
                <div class="mx-6 mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-sm shadow-sm" x-data="{ show: true }" x-show="show">
                    <div class="flex items-center gap-2 font-medium">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mx-6 mt-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-sm shadow-sm" x-data="{ show: true }" x-show="show">
                    <div class="flex items-center gap-2 font-medium">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="text-rose-600 hover:text-rose-800 font-bold">&times;</button>
                </div>
            @endif

            <!-- PAGE CONTENT SCROLLER -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-7">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Area khusus cetak struk thermal -->
    <div id="print-root"></div>

    <!-- Live Clock Script -->
    <script>
        function printReceiptElement(elementId) {
            const source = document.getElementById(elementId);
            const root = document.getElementById('print-root');

            if (!source || !root) {
                window.print();
                return;
            }

            const clone = source.cloneNode(true);
            clone.removeAttribute('id');
            clone.classList.add('receipt-paper');

            // Hapus direktif Alpine dari hasil salinan. Tanpa ini Alpine akan
            // mengevaluasi ulang x-text/x-for pada node baru dan mengosongkan
            // isi struk saat proses cetak.
            clone.querySelectorAll('template').forEach((tpl) => tpl.remove());
            [clone, ...clone.querySelectorAll('*')].forEach((el) => {
                Array.from(el.attributes).forEach((attr) => {
                    const name = attr.name;
                    if (name.startsWith('x-') || name.startsWith(':') || name.startsWith('@')) {
                        el.removeAttribute(name);
                    }
                });
            });

            // Buang baris yang memang disembunyikan (mis. diskon Rp0) agar
            // hasil cetak sama persis dengan pratinjau struk.
            clone.querySelectorAll('[style*="display: none"], [style*="display:none"]').forEach((el) => el.remove());

            root.replaceChildren(clone);
            document.body.classList.add('receipt-printing');

            let cleaned = false;
            const cleanup = () => {
                if (cleaned) return;
                cleaned = true;
                document.body.classList.remove('receipt-printing');
                root.replaceChildren();
                window.removeEventListener('afterprint', cleanup);
            };

            window.addEventListener('afterprint', cleanup, { once: true });
            window.print();

            // Cadangan bila event afterprint tidak didukung browser.
            setTimeout(cleanup, 15000);
        }

        function updateLiveClock() {
            const el = document.getElementById('liveTimeText');
            if (!el) return;
            const now = new Date();
            const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const day = days[now.getDay()];
            const date = now.getDate();
            const month = months[now.getMonth()];
            const year = now.getFullYear();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            el.innerText = `${day}, ${date} ${month} ${year} • ${hours}:${minutes}:${seconds} WIB`;
        }
        setInterval(updateLiveClock, 1000);
        updateLiveClock();
    </script>
</body>
</html>
