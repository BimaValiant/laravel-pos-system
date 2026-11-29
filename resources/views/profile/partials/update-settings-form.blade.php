<section class="overflow-hidden rounded-2xl border border-blue-200/80 bg-white shadow-md shadow-blue-600/5"
         x-data="{
             taxPercent: {{ (float) old('tax_percent', $settings['tax_percent']) }},
             tier1Min: {{ (float) old('discount_tier_1_min', $settings['discount_tier_1_min']) }},
             tier1Percent: {{ (float) old('discount_tier_1_percent', $settings['discount_tier_1_percent']) }},
             tier2Min: {{ (float) old('discount_tier_2_min', $settings['discount_tier_2_min']) }},
             tier2Percent: {{ (float) old('discount_tier_2_percent', $settings['discount_tier_2_percent']) }},
             previewSubtotal: 100000,
             get activeDiscountPercent() {
                 const subtotal = Number(this.previewSubtotal || 0);
                 if (Number(this.tier2Percent || 0) > 0 && subtotal >= Number(this.tier2Min || 0)) {
                     return Number(this.tier2Percent);
                 }
                 if (Number(this.tier1Percent || 0) > 0 && subtotal >= Number(this.tier1Min || 0)) {
                     return Number(this.tier1Percent);
                 }
                 return 0;
             },
             get previewDiscount() {
                 return Number(this.previewSubtotal || 0) * (this.activeDiscountPercent / 100);
             },
             get previewTax() {
                 return (Number(this.previewSubtotal || 0) - this.previewDiscount) * (Number(this.taxPercent || 0) / 100);
             },
             get previewTotal() {
                 return Number(this.previewSubtotal || 0) - this.previewDiscount + this.previewTax;
             },
             rupiah(value) {
                 return 'Rp' + Number(value || 0).toLocaleString('id-ID');
             }
         }">
    <div class="flex items-start justify-between gap-3 border-b border-blue-100 bg-gradient-to-r from-blue-50 to-indigo-50 px-5 py-4">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Pengaturan Diskon & Pajak</h2>
                <p class="mt-0.5 text-xs text-slate-600">Ubah aturan langsung dari web. Berlaku segera untuk transaksi berikutnya.</p>
            </div>
        </div>
        <span class="hidden shrink-0 rounded-full bg-blue-600 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white sm:inline">Live</span>
    </div>

    <form method="post" action="{{ route('profile.settings.update') }}" class="space-y-5 p-5">
        @csrf
        @method('patch')

        <!-- Pajak -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pajak Restoran (PPN/PB1)</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Dihitung dari subtotal setelah diskon.</p>
                </div>
                <span class="rounded-lg bg-white px-2 py-1 text-[11px] font-bold text-blue-600 shadow-sm">Sekarang: {{ $formatPercent($settings['tax_percent']) }}%</span>
            </div>
            <div class="mt-3 max-w-[220px]">
                <label for="tax_percent" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Persentase pajak (%)</label>
                <div class="relative">
                    <input id="tax_percent" name="tax_percent" type="number" min="0" max="100" step="0.01"
                           x-model.number="taxPercent"
                           value="{{ old('tax_percent', $settings['tax_percent']) }}" required
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 pr-9 text-sm font-bold text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">%</span>
                </div>
                @foreach ($errors->get('tax_percent') as $message)
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @endforeach
            </div>
        </div>

        <!-- Diskon bertingkat -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Diskon Bertingkat Otomatis</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Isi persentase 0 untuk menonaktifkan salah satu tingkat.</p>
                </div>
                <span class="rounded-lg bg-white px-2 py-1 text-[11px] font-bold text-emerald-600 shadow-sm">Tingkat 1 & 2</span>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                    <p class="mb-3 text-xs font-extrabold uppercase tracking-wide text-slate-700">Tingkat 1</p>
                    <div class="space-y-3">
                        <div>
                            <label for="discount_tier_1_min" class="mb-1 block text-[11px] font-bold text-slate-500">Minimal belanja (Rp)</label>
                            <input id="discount_tier_1_min" name="discount_tier_1_min" type="number" min="0" max="1000000000" step="1000"
                                   x-model.number="tier1Min"
                                   value="{{ old('discount_tier_1_min', $settings['discount_tier_1_min']) }}" required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            @foreach ($errors->get('discount_tier_1_min') as $message)
                                <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                        <div>
                            <label for="discount_tier_1_percent" class="mb-1 block text-[11px] font-bold text-slate-500">Diskon (%)</label>
                            <input id="discount_tier_1_percent" name="discount_tier_1_percent" type="number" min="0" max="100" step="0.01"
                                   x-model.number="tier1Percent"
                                   value="{{ old('discount_tier_1_percent', $settings['discount_tier_1_percent']) }}" required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            @foreach ($errors->get('discount_tier_1_percent') as $message)
                                <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                    <p class="mb-3 text-xs font-extrabold uppercase tracking-wide text-slate-700">Tingkat 2</p>
                    <div class="space-y-3">
                        <div>
                            <label for="discount_tier_2_min" class="mb-1 block text-[11px] font-bold text-slate-500">Minimal belanja (Rp)</label>
                            <input id="discount_tier_2_min" name="discount_tier_2_min" type="number" min="0" max="1000000000" step="1000"
                                   x-model.number="tier2Min"
                                   value="{{ old('discount_tier_2_min', $settings['discount_tier_2_min']) }}" required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            @foreach ($errors->get('discount_tier_2_min') as $message)
                                <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                        <div>
                            <label for="discount_tier_2_percent" class="mb-1 block text-[11px] font-bold text-slate-500">Diskon (%)</label>
                            <input id="discount_tier_2_percent" name="discount_tier_2_percent" type="number" min="0" max="100" step="0.01"
                                   x-model.number="tier2Percent"
                                   value="{{ old('discount_tier_2_percent', $settings['discount_tier_2_percent']) }}" required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                            @foreach ($errors->get('discount_tier_2_percent') as $message)
                                <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pratinjau langsung -->
        <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-extrabold uppercase tracking-wide text-blue-800">Pratinjau Perhitungan</p>
                <span class="text-[11px] font-semibold text-blue-700">Berubah mengikuti input di atas</span>
            </div>
            <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                <div>
                    <label for="previewSubtotal" class="mb-1 block text-[11px] font-bold text-blue-800">Subtotal contoh (Rp)</label>
                    <input id="previewSubtotal" type="number" min="0" max="1000000000" step="10000" x-model.number="previewSubtotal"
                           class="w-full rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-bold text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
                </div>
                <span class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white" x-text="'Diskon aktif: ' + activeDiscountPercent + '%'"></span>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center text-[11px]">
                <div class="rounded-lg bg-white p-2.5 shadow-sm">
                    <p class="text-slate-500">Diskon</p>
                    <p class="mt-0.5 font-extrabold text-emerald-600" x-text="rupiah(previewDiscount)"></p>
                </div>
                <div class="rounded-lg bg-white p-2.5 shadow-sm">
                    <p class="text-slate-500">Pajak</p>
                    <p class="mt-0.5 font-extrabold text-slate-800" x-text="rupiah(previewTax)"></p>
                </div>
                <div class="rounded-lg bg-white p-2.5 shadow-sm">
                    <p class="text-slate-500">Total</p>
                    <p class="mt-0.5 font-extrabold text-blue-600" x-text="rupiah(previewTotal)"></p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Simpan Aturan
            </button>
            <p class="text-[11px] text-slate-500">Perubahan langsung dipakai kasir, struk, dan dashboard tanpa perlu edit kode.</p>
        </div>
    </form>

    <form method="post" action="{{ route('profile.settings.reset') }}" class="flex items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/80 px-5 py-3">
        @csrf
        <p class="text-[11px] text-slate-500">Nilai bawaan: diskon 10% / 15%, pajak 10%.</p>
        <button type="submit" class="shrink-0 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-600 transition hover:border-blue-300 hover:text-blue-600">
            Reset ke Default
        </button>
    </form>
</section>
