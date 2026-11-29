@php
    $qrisPath = public_path('images/qris.png');
    $qrisDummyPath = public_path('images/qris_dummy.png');
    $qrisVersion = is_file($qrisPath) ? filemtime($qrisPath) : time();
    $qrisIsDummy = ! is_file($qrisPath)
        || (is_file($qrisDummyPath) && hash_file('sha256', $qrisPath) === hash_file('sha256', $qrisDummyPath));
@endphp

<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
            </svg>
        </div>
        <div>
            <h2 class="text-base font-bold text-slate-900">QRIS Toko</h2>
            <p class="mt-0.5 text-xs text-slate-500">Gambar QRIS statis yang dipakai saat pembayaran manual di kasir.</p>
        </div>
    </div>

    <form method="post" action="{{ route('profile.upload-qris') }}" enctype="multipart/form-data" class="space-y-4 p-5">
        @csrf

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div class="relative shrink-0">
                <img src="{{ asset('images/qris.png') }}?v={{ $qrisVersion }}"
                     alt="QRIS Toko"
                     class="h-40 w-40 rounded-2xl border border-slate-200 bg-white object-contain p-2 shadow-sm"
                     onerror="this.onerror=null;this.src='{{ asset('images/qris_dummy.png') }}'">
                <span class="absolute -bottom-2 -right-2 rounded-full px-2 py-1 text-[10px] font-bold shadow-sm {{ $qrisIsDummy ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $qrisIsDummy ? 'Contoh' : 'Aktif' }}
                </span>
            </div>

            <div class="min-w-0 text-xs text-slate-600">
                <p class="text-sm font-bold text-slate-900">QRIS saat ini</p>
                <p class="mt-1.5">Disimpan di <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">public/images/qris.png</code>.</p>
                <p class="mt-1">Format PNG, JPG, atau WebP maksimal 3MB. Gambar lama akan ditimpa otomatis.</p>
                @if ($qrisIsDummy)
                    <p class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-[11px] font-bold text-amber-800 ring-1 ring-amber-200">
                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        Masih memakai QR contoh — unggah QRIS asli toko.
                    </p>
                @endif
            </div>
        </div>

        <div>
            <label for="qris_image" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Ganti Gambar QRIS</label>
            <input id="qris_image" name="qris_image" type="file" accept="image/png,image/jpeg,image/webp" required
                   class="block w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            @foreach ($errors->get('qris_image') as $message)
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @endforeach
        </div>

        <div class="flex items-center gap-3 border-t border-slate-100 pt-4">
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-indigo-600/20 transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                Unggah QRIS
            </button>
        </div>
    </form>
</section>
