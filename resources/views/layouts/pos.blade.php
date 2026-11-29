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
<body class="h-full text-slate-800 antialiased overflow-hidden" 
      x-data="{ 
          sidebarOpen: false,
          isHovered: false,
          isPinned: localStorage.getItem('resto_sidebar_pinned') === 'true',
          get isExpanded() {
              return this.isPinned || this.isHovered || this.sidebarOpen;
          },
          togglePin() {
              this.isPinned = !this.isPinned;
              localStorage.setItem('resto_sidebar_pinned', this.isPinned);
          }
      }">
    <div class="h-screen flex overflow-hidden">
        
        <!-- Backdrop mobile -->
        <div x-show="sidebarOpen" 
             x-cloak 
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden transition-opacity">
        </div>

        <!-- Spacer desktop agar konten utama rapi saat sidebar mini (w-[72px]) / pinned (w-64) -->
        <div class="hidden lg:block shrink-0 transition-all duration-300 ease-in-out no-print" 
             :class="isPinned ? 'w-64' : 'w-[72px]'"></div>

        <!-- SIDEBAR (Auto-Expand Mini Sidebar on Hover) -->
        <aside @mouseenter="if (!isPinned) isHovered = true"
               @mouseleave="if (!isPinned) isHovered = false"
               :class="[
                   sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                   isExpanded ? 'w-64 shadow-2xl' : 'w-[72px] shadow-sm',
                   isPinned ? 'lg:shadow-none' : ''
               ]" 
               class="fixed inset-y-0 left-0 z-50 bg-white border-r border-slate-200/90 flex flex-col justify-between transition-all duration-300 ease-in-out no-print overflow-hidden select-none">
            
            <div class="flex flex-col h-full">
                <!-- Brand Header -->
                <div class="h-16 px-2.5 border-b border-slate-100 flex items-center justify-between shrink-0 overflow-hidden">
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 min-w-0">
                        <!-- Logo Box (fixed 52px slot so it centers exactly at 36px) -->
                        <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-blue-500/25"
                                 title="Pavillon Noir POS">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                            </div>
                        </div>

                        <!-- Brand Text -->
                        <div class="overflow-hidden whitespace-nowrap transition-all duration-300 min-w-0"
                             :class="isExpanded ? 'opacity-100 max-w-[140px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                            <span class="text-base font-bold text-slate-900 tracking-tight leading-none block truncate">Pavillon Noir</span>
                            <span class="text-[10px] font-semibold text-blue-600 tracking-wide uppercase">POS & Resto</span>
                        </div>
                    </a>

                    <!-- Tombol Kunci/Pin Sidebar (Desktop) -->
                    <button type="button" 
                            @click="togglePin()" 
                            class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-all duration-200 shrink-0 mr-1"
                            :class="isExpanded ? 'opacity-100 scale-100' : 'opacity-0 scale-75 pointer-events-none hidden'"
                            :title="isPinned ? 'Buka Kunci (Kembali ke Auto-Expand on Hover)' : 'Kunci Sidebar (Tetap Terbuka)'">
                        <svg class="w-4 h-4 transition-transform duration-200" :class="isPinned ? 'text-blue-600 rotate-45' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                    </button>

                    <!-- Tombol Tutup Mobile -->
                    <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 p-1 mr-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Navigation List -->
                <div class="flex-1 px-2.5 py-4 space-y-5 overflow-y-auto overflow-x-hidden">
                    <div>
                        <!-- Label Kategori Menu (MAIN) -->
                        <div class="overflow-hidden transition-all duration-300"
                             :class="isExpanded ? 'opacity-100 max-w-xs mb-2 px-3' : 'opacity-0 max-w-0 mb-0 h-0 px-0'">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 whitespace-nowrap">MAIN</p>
                        </div>

                        <nav class="space-y-1.5">
                            @if(auth()->user()->hasRole('admin','kasir'))
                            <!-- Dashboard -->
                            <a href="{{ route('dashboard') }}" 
                               title="Dashboard"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Dashboard
                                </span>
                            </a>

                            <!-- Kasir (POS) -->
                            <a href="{{ route('pos.index') }}" 
                               title="Kasir (POS)"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('pos.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('pos.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Kasir (POS)
                                </span>
                            </a>

                            <!-- Shift Kasir -->
                            <a href="{{ route('shift.index') }}" 
                               title="Shift Kasir"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('shift.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('shift.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Shift Kasir
                                </span>
                            </a>
                            @endif

                            @if(auth()->user()->hasRole('admin','kasir','dapur'))
                            <!-- Layar Dapur (KDS) -->
                            <a href="{{ route('dapur.index') }}" 
                               title="Layar Dapur (KDS)"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('dapur.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('dapur.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Layar Dapur
                                </span>
                            </a>
                            @endif

                            @if(auth()->user()->isAdmin())
                            <!-- Produk & Kategori -->
                            <a href="{{ route('products.index') }}" 
                               title="Produk & Kategori"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('products.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Produk & Kategori
                                </span>
                            </a>

                            <!-- Manajemen User -->
                            <a href="{{ route('users.index') }}" 
                               title="Manajemen User"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('users.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Manajemen User
                                </span>
                            </a>
                            @endif

                            @if(auth()->user()->hasRole('admin','kasir'))
                            <!-- Riwayat Transaksi -->
                            <a href="{{ route('transactions.index') }}" 
                               title="Riwayat Transaksi"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('transactions.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('transactions.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Riwayat Transaksi
                                </span>
                            </a>

                            <!-- Laporan -->
                            <a href="{{ route('reports.index') }}" 
                               title="Laporan"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('reports.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('reports.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Laporan
                                </span>
                            </a>
                            @endif

                            <!-- Profil -->
                            <a href="{{ route('profile.edit') }}" 
                               title="Profil"
                               class="group relative flex items-center h-11 w-full rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('profile.*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-100/80' }}">
                                <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                                    <svg class="w-5 h-5 {{ request()->routeIs('profile.*') ? 'text-white' : 'text-slate-400 group-hover:text-blue-600 transition-colors' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <span class="overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 pr-3"
                                      :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                    Profil
                                </span>
                            </a>
                        </nav>
                    </div>
                </div>

                <!-- User Profile & Logout Bottom Section -->
                <div class="p-2.5 border-t border-slate-100 bg-slate-50/70 overflow-hidden shrink-0 space-y-2">
                    <!-- User Info Item (klik untuk buka Profil & QRIS) -->
                    <a href="{{ route('profile.edit') }}"
                       title="Buka Profil & QRIS Toko"
                       class="flex items-center w-full h-11 rounded-xl hover:bg-slate-100 transition">
                        <!-- Avatar Box (fixed 52px slot so it centers exactly at 36px) -->
                        <div class="w-[52px] h-11 shrink-0 flex items-center justify-center">
                            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm border-2 border-white shadow-sm"
                                 title="{{ Auth::user()->name ?? 'Kasir' }} (Online)">
                                {{ strtoupper(substr(Auth::user()->name ?? 'K', 0, 1)) }}
                            </div>
                        </div>

                        <!-- Name & Status -->
                        <div class="overflow-hidden whitespace-nowrap transition-all duration-300 min-w-0 pr-2"
                             :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                            <p class="text-sm font-bold text-slate-900 truncate leading-tight">{{ Auth::user()->name ?? 'Kasir' }}</p>
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600 mt-0.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Online
                            </span>
                        </div>
                    </a>

                    <!-- Logout Button -->
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <button type="submit" 
                                title="Keluar Aplikasi"
                                class="group flex items-center h-10 w-full rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition-all duration-200 border border-rose-200/70 bg-white shadow-2xs">
                            <!-- Icon Box (fixed 52px slot so it centers exactly at 36px) -->
                            <div class="w-[52px] h-10 shrink-0 flex items-center justify-center">
                                <svg class="w-4 h-4 text-rose-600 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </div>
                            <!-- Logout Text -->
                            <span class="overflow-hidden whitespace-nowrap font-bold text-xs transition-all duration-300 pr-3"
                                  :class="isExpanded ? 'opacity-100 max-w-[170px] translate-x-0' : 'opacity-0 max-w-0 -translate-x-2 pointer-events-none'">
                                Keluar Aplikasi
                            </span>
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
                        <span>{{ ucfirst(auth()->user()->role ?? 'kasir') }}</span>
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

                    <!-- Profile Pill -->
                    <a href="{{ route('profile.edit') }}"
                       title="Buka Profil"
                       class="flex items-center gap-2 pl-2 pr-1 py-1 border-l border-slate-200 rounded-lg hover:bg-slate-50 transition">
                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs shadow-sm">
                            {{ strtoupper(substr(Auth::user()->name ?? 'K', 0, 1)) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-bold text-slate-800 leading-tight">{{ Auth::user()->name ?? 'User' }}</p>
                            <p class="text-[10px] text-slate-400">{{ ucfirst(auth()->user()->role ?? 'kasir') }}</p>
                        </div>
                    </a>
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
