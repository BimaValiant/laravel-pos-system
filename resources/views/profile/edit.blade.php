@extends('layouts.pos', ['title' => 'Profil & Pengaturan Toko'])

@section('content')
@php
    $formatPercent = function ($value): string {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',.');
    };

    $initials = strtoupper(substr((string) ($user->name ?? 'K'), 0, 1));
    $qrisPath = public_path('images/qris.png');
    $qrisDummyPath = public_path('images/qris_dummy.png');
    $qrisIsDummy = ! is_file($qrisPath)
        || (is_file($qrisDummyPath) && hash_file('sha256', $qrisPath) === hash_file('sha256', $qrisDummyPath));
@endphp

<div class="space-y-5 max-w-[1500px] mx-auto pb-6">
    <!-- Notifikasi aksi -->
    @if (in_array(session('status'), ['profile-updated', 'password-updated'], true))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-sm"
             x-data="{ show: true }" x-show="show" x-transition>
            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span class="flex-1">{{ session('status') === 'password-updated' ? 'Password berhasil diperbarui.' : 'Data profil berhasil disimpan.' }}</span>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 text-lg leading-none">&times;</button>
        </div>
    @endif

    @if (session('settings_status'))
        <div class="flex items-center gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-800 shadow-sm"
             x-data="{ show: true }" x-show="show" x-transition>
            <svg class="h-5 w-5 shrink-0 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd" />
            </svg>
            <span class="flex-1">{{ session('settings_status') }}</span>
            <button type="button" @click="show = false" class="text-blue-700 hover:text-blue-900 text-lg leading-none">&times;</button>
        </div>
    @endif

    @if (session('payment_mode_status'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-sm"
             x-data="{ show: true }" x-show="show" x-transition>
            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span class="flex-1">{{ session('payment_mode_status') }}</span>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 text-lg leading-none">&times;</button>
        </div>
    @endif

    @if ($errors->has('payment_mode'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 shadow-sm">
            {{ $errors->first('payment_mode') }}
        </div>
    @endif

    @if (session('qris_status'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-sm"
             x-data="{ show: true }" x-show="show" x-transition>
            <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span class="flex-1">{{ session('qris_status') }}</span>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900 text-lg leading-none">&times;</button>
        </div>
    @endif

    <!-- Header profil -->
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 p-6 text-white shadow-lg shadow-blue-600/20">
        <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-indigo-300/20 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border-2 border-white/60 bg-white/20 text-2xl font-extrabold shadow-lg backdrop-blur-sm">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-blue-100">Profil & Pengaturan Toko</p>
                    <h1 class="mt-0.5 truncate text-2xl font-extrabold tracking-tight">{{ $user->name }}</h1>
                    <p class="truncate text-sm text-blue-100">{{ $user->email }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap lg:justify-end">
                <div class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-100">Diskon</p>
                    <p class="text-sm font-extrabold">{{ $formatPercent($settings['discount_tier_1_percent']) }}% / {{ $formatPercent($settings['discount_tier_2_percent']) }}%</p>
                </div>
                <div class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-100">Pajak</p>
                    <p class="text-sm font-extrabold">PPN {{ $formatPercent($settings['tax_percent']) }}%</p>
                </div>
                <div class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-100">QRIS Toko</p>
                    <p class="text-sm font-extrabold">{{ $qrisIsDummy ? 'Belum diunggah' : 'Sudah aktif' }}</p>
                </div>
                <div class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 backdrop-blur-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-blue-100">Midtrans</p>
                    <p class="text-sm font-extrabold">{{ $midtransEnabled ? 'Aktif' : ($midtransConfigured ? 'Manual' : 'Belum diisi') }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12 items-start">
        <div class="space-y-5 xl:col-span-5">
            @include('profile.partials.update-profile-information-form', ['formatPercent' => $formatPercent])
            @include('profile.partials.update-password-form')
        </div>

        <div class="space-y-5 xl:col-span-7">
            @if(auth()->user()->isAdmin())
            @include('profile.partials.update-settings-form', ['settings' => $settings, 'formatPercent' => $formatPercent])
            @include('profile.partials.update-qris-form')

            <!-- Status pembayaran online -->
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $midtransEnabled ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pembayaran Online</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Status integrasi Midtrans Snap untuk QRIS & transfer/VA.</p>
                    </div>
                </div>
                <div class="space-y-3 p-5 text-sm text-slate-600">
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                        <span>Status kredensial</span>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $midtransConfigured ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $midtransConfigured ? 'Terhubung' : 'Belum diisi' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                        <span>Mode aktif</span>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $midtransEnabled ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $midtransEnabled ? 'Midtrans (Otomatis)' : 'Manual (QRIS/Rekening)' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                        <span>Environment</span>
                        <span class="font-bold text-slate-800">{{ $midtransMode }}</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-3">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Pilih Mode Pembayaran</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <form method="post" action="{{ route('profile.paymentMode.update') }}">
                                @csrf
                                @method('patch')
                                <input type="hidden" name="mode" value="midtrans">
                                <button type="submit"
                                        @disabled(! $midtransConfigured)
                                        class="w-full rounded-xl border px-3 py-2.5 text-left transition {{ $midtransEnabled ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-500/20' : 'border-slate-200 bg-white hover:border-blue-300' }} disabled:cursor-not-allowed disabled:opacity-50">
                                    <span class="block text-xs font-extrabold {{ $midtransEnabled ? 'text-blue-700' : 'text-slate-700' }}">Midtrans Otomatis</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500">QRIS & VA diverifikasi otomatis</span>
                                </button>
                            </form>

                            <form method="post" action="{{ route('profile.paymentMode.update') }}">
                                @csrf
                                @method('patch')
                                <input type="hidden" name="mode" value="manual">
                                <button type="submit"
                                        class="w-full rounded-xl border px-3 py-2.5 text-left transition {{ ! $midtransEnabled ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-500/20' : 'border-slate-200 bg-white hover:border-amber-300' }}">
                                    <span class="block text-xs font-extrabold {{ ! $midtransEnabled ? 'text-amber-700' : 'text-slate-700' }}">Manual (Fallback)</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500">Pakai QRIS & rekening toko</span>
                                </button>
                            </form>
                        </div>
                        @if (! $midtransConfigured)
                            <p class="mt-2 text-[11px] text-amber-700">
                                Mode Midtrans terkunci sampai <code class="rounded bg-slate-100 px-1 py-0.5">MIDTRANS_CLIENT_KEY</code> dan <code class="rounded bg-slate-100 px-1 py-0.5">MIDTRANS_SERVER_KEY</code> diisi, lalu <code class="rounded bg-slate-100 px-1 py-0.5">php artisan config:clear</code>.
                            </p>
                        @endif
                    </div>

                    <p class="text-xs leading-relaxed text-slate-500">
                        @if ($midtransEnabled)
                            QRIS dan Debit/Transfer di kasir memakai tagihan dinamis Midtrans dan diverifikasi otomatis.
                        @else
                            Kasir memakai QRIS statis toko dan rekening toko secara manual. Bila Midtrans sedang eror, tetap pilih mode ini — transaksi tetap tercatat tanpa bergantung pada Midtrans.
                        @endif
                        Mode ini juga bisa diganti cepat dari panel <span class="font-bold text-slate-700">Metode Pembayaran</span> di halaman kasir tanpa mengosongkan keranjang.
                    </p>
                    <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:text-blue-800 hover:underline">
                        Buka halaman kasir
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </section>
            @else
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm text-sm text-slate-600">
                <h2 class="text-base font-bold text-slate-900">Akses Terbatas</h2>
                <p class="mt-2">Pengaturan pajak, diskon, QRIS, dan mode pembayaran hanya dapat diubah oleh admin. Hubungi admin bila ada perubahan aturan toko.</p>
            </section>
            @endif
        </div>
    </div>

    @include('profile.partials.delete-user-form')
</div>
@endsection
