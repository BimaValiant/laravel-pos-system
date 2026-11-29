@extends('layouts.pos', ['title' => 'Shift Kasir'])

@section('content')
<div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-blue-600">Kas & Shift</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Shift Kasir</h1>
            <p class="mt-1 text-sm text-slate-500">Buka shift sebelum transaksi, lalu tutup kas dengan perhitungan uang fisik.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('shift.export') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Shift (CSV)
            </a>
            @if($openShift)
                <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Shift Aktif
                </span>
            @else
                <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 ring-1 ring-amber-200">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span> Belum Ada Shift Aktif
                </span>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            @if($openShift)
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Shift Aktif</h2>
                            <p class="text-sm text-slate-500">Dibuka {{ $openShift->opened_at?->timezone(config('app.local_timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }} WIB oleh {{ $openShift->user->name }}</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Modal Awal</p>
                            <p class="mt-1 text-lg font-extrabold text-slate-900">Rp{{ number_format($openShift->opening_cash, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-blue-600">Penjualan Tunai</p>
                            <p class="mt-1 text-lg font-extrabold text-blue-700">Rp{{ number_format($summary['cash_sales'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-violet-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-violet-600">Non-Tunai</p>
                            <p class="mt-1 text-lg font-extrabold text-violet-700">Rp{{ number_format($summary['non_cash_sales'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-teal-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-teal-600">Kas Masuk</p>
                            <p class="mt-1 text-lg font-extrabold text-teal-700">Rp{{ number_format($summary['cash_in'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-orange-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-orange-600">Kas Keluar</p>
                            <p class="mt-1 text-lg font-extrabold text-orange-700">Rp{{ number_format($summary['cash_out'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-emerald-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-600">Kas Diharapkan</p>
                            <p class="mt-1 text-lg font-extrabold text-emerald-700">Rp{{ number_format($summary['expected_cash'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3 text-sm text-slate-600">
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-medium">Total transaksi: <b class="text-slate-900">{{ $summary['transaction_count'] }}</b></span>
                        <span class="rounded-lg bg-slate-100 px-3 py-1.5 font-medium">Total omset: <b class="text-slate-900">Rp{{ number_format($summary['total_sales'], 0, ',', '.') }}</b></span>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900">Kas Masuk / Keluar</h2>
                    <p class="mt-1 text-sm text-slate-500">Catat ambil uang dari brankas atau setor uang ke brankas selama shift.</p>

                    <form method="POST" action="{{ route('shift.movement', $openShift) }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Jenis</label>
                            <select name="type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="in">Kas Masuk (dari brankas)</option>
                                <option value="out">Kas Keluar (setor brankas)</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Nominal (Rp)</label>
                            <input type="number" name="amount" min="1" step="1" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="50000">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Catatan</label>
                            <div class="flex gap-2">
                                <input type="text" name="note" maxlength="500" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: tambah uang kembalian">
                                <button type="submit" class="shrink-0 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">Catat</button>
                            </div>
                        </div>
                    </form>

                    <div class="mt-4 space-y-2">
                        @forelse($openShift->cashMovements->sortByDesc('created_at')->take(10) as $mv)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                <div class="min-w-0">
                                    <p class="font-semibold {{ $mv->type === 'in' ? 'text-teal-700' : 'text-orange-700' }}">
                                        {{ $mv->type === 'in' ? '+ Kas Masuk' : '- Kas Keluar' }}
                                        <span class="text-slate-900">Rp{{ number_format($mv->amount, 0, ',', '.') }}</span>
                                    </p>
                                    <p class="truncate text-xs text-slate-500">{{ $mv->note ?: 'Tanpa catatan' }} · {{ $mv->created_at?->timezone(config('app.local_timezone', 'Asia/Jakarta'))->format('H:i') }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-bold {{ $mv->type === 'in' ? 'bg-teal-50 text-teal-700' : 'bg-orange-50 text-orange-700' }}">{{ $mv->type === 'in' ? 'IN' : 'OUT' }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada pergerakan kas.</p>
                        @endforelse
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ actual: {{ (float) $summary['expected_cash'] }}, expected: {{ (float) $summary['expected_cash'] }} }">
                    <h2 class="text-lg font-bold text-slate-900">Tutup Kas</h2>
                    <p class="mt-1 text-sm text-slate-500">Hitung uang fisik di laci kas, lalu masukkan nominal aktualnya.</p>

                    <form method="POST" action="{{ route('shift.close', $openShift) }}" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Uang Fisik Aktual (Rp)</label>
                            <input type="number" name="closing_cash_actual" min="0" step="100" x-model.number="actual" required
                                   class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <p class="mt-1 text-xs text-slate-500">Kas diharapkan: Rp{{ number_format($summary['expected_cash'], 0, ',', '.') }}</p>
                        </div>

                        <div class="rounded-xl border px-4 py-3" :class="(actual - expected) === 0 ? 'border-emerald-200 bg-emerald-50' : (actual - expected) > 0 ? 'border-blue-200 bg-blue-50' : 'border-rose-200 bg-rose-50'">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Selisih Kas</p>
                            <p class="mt-1 text-xl font-extrabold" :class="(actual - expected) === 0 ? 'text-emerald-700' : (actual - expected) > 0 ? 'text-blue-700' : 'text-rose-700'"
                               x-text="'Rp' + new Intl.NumberFormat('id-ID').format(actual - expected)"></p>
                            <p class="text-xs text-slate-500" x-text="(actual - expected) === 0 ? 'Kas pas.' : (actual - expected) > 0 ? 'Uang fisik lebih dari sistem.' : 'Uang fisik kurang dari sistem.'"></p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan (opsional)</label>
                            <textarea name="notes" rows="3" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: ada uang pecahan ditukar, selisih karena...">{{ old('notes', $openShift->notes) }}</textarea>
                        </div>

                        <button type="submit" class="inline-flex items-center rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-rose-700">
                            Tutup Shift
                        </button>
                    </form>
                </section>
            @else
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900">Buka Shift</h2>
                    <p class="mt-1 text-sm text-slate-500">Masukkan modal awal kas sebelum mulai melayani transaksi.</p>

                    <form method="POST" action="{{ route('shift.open') }}" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Modal Awal (Rp)</label>
                            <input type="number" name="opening_cash" min="0" step="100" value="{{ old('opening_cash', 0) }}" required
                                   class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan (opsional)</label>
                            <textarea name="notes" rows="3" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: modal dari brankas pagi">{{ old('notes') }}</textarea>
                        </div>
                        <button type="submit" class="inline-flex items-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700">
                            Buka Shift
                        </button>
                    </form>
                </section>
            @endif
        </div>

        <div class="lg:col-span-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Riwayat Shift</h2>
                <div class="mt-4 space-y-3">
                    @forelse($history as $shift)
                        @php $s = $shift->cashSummary(); @endphp
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">{{ $shift->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $shift->opened_at?->timezone(config('app.local_timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }}</p>
                                </div>
                                @if($shift->isOpen())
                                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-bold text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-600">Ditutup</span>
                                @endif
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                <div><dt class="text-slate-500">Modal</dt><dd class="font-semibold text-slate-800">Rp{{ number_format($shift->opening_cash, 0, ',', '.') }}</dd></div>
                                <div><dt class="text-slate-500">Tunai</dt><dd class="font-semibold text-slate-800">Rp{{ number_format($s['cash_sales'], 0, ',', '.') }}</dd></div>
                                <div><dt class="text-slate-500">Diharapkan</dt><dd class="font-semibold text-slate-800">Rp{{ number_format($s['expected_cash'], 0, ',', '.') }}</dd></div>
                                <div><dt class="text-slate-500">Aktual</dt><dd class="font-semibold text-slate-800">{{ $shift->closing_cash_actual !== null ? 'Rp'.number_format($shift->closing_cash_actual, 0, ',', '.') : '-' }}</dd></div>
                            </dl>
                            @if($shift->closed_at)
                                <div class="mt-2 text-xs">
                                    <span class="text-slate-500">Selisih:</span>
                                    <span class="font-bold {{ (float)$shift->cash_difference === 0.0 ? 'text-emerald-700' : ((float)$shift->cash_difference > 0 ? 'text-blue-700' : 'text-rose-700') }}">
                                        Rp{{ number_format($shift->cash_difference, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada riwayat shift.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
