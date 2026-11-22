<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#2563EB">

        @php
            $pageTitle = match (true) {
                request()->routeIs('login') => 'Masuk',
                request()->routeIs('register') => 'Daftar Akun',
                request()->routeIs('password.request') => 'Lupa Kata Sandi',
                request()->routeIs('password.reset') => 'Atur Ulang Kata Sandi',
                default => 'Autentikasi',
            };
        @endphp

        <title>{{ $pageTitle }} &middot; Pavillon Noir</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
            }

            /* Satu definisi input untuk login, daftar, dan lupa sandi. */
            .field {
                display: block;
                width: 100%;
                height: 48px;
                padding: 0 14px;
                border: 1px solid #E2E8F0;
                border-radius: 12px;
                background-color: #ffffff;
                color: #0F172A;
                font-size: 14px;
                line-height: 1.2;
                transition: border-color .15s ease, box-shadow .15s ease;
            }

            .field::placeholder { color: #94A3B8; }
            .field:hover { border-color: #CBD5E1; }

            .field:focus {
                outline: none;
                border-color: #3B82F6;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, .16);
            }

            .field:disabled {
                background-color: #F8FAFC;
                color: #94A3B8;
            }

            [x-cloak] { display: none !important; }
        </style>
    </head>
    <body class="h-full bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white">
        <div class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:py-14">
            <div class="w-full max-w-[420px]">

                <!-- Merek, sama seperti sidebar POS -->
                <a href="{{ url('/') }}" class="mb-7 flex flex-col items-center gap-3 text-center">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/25">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-lg font-bold leading-none tracking-tight text-slate-900">Pavillon Noir</p>
                        <p class="mt-1.5 text-[10.5px] font-semibold uppercase tracking-[0.2em] text-blue-600">POS &amp; Resto</p>
                    </div>
                </a>

                <!-- Kartu formulir -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-[11.5px] leading-relaxed text-slate-400">
                    &copy; {{ date('Y') }} Pavillon Noir &middot;
                    <a href="mailto:admin@pavillonnoir.id" class="text-slate-400 underline decoration-slate-200 underline-offset-[3px] transition hover:text-slate-600 hover:decoration-slate-400">
                        Butuh bantuan?
                    </a>
                </p>
            </div>
        </div>
    </body>
</html>
