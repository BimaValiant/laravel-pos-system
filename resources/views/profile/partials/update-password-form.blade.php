<section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
    <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>
        <div>
            <h2 class="text-base font-bold text-slate-900">Ubah Password</h2>
            <p class="mt-0.5 text-xs text-slate-500">Gunakan password yang panjang dan unik untuk keamanan akun.</p>
        </div>
    </div>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4 p-5">
        @csrf
        @method('put')

        <div>
            <label for="current_password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Password Saat Ini</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
            @foreach ($errors->updatePassword->get('current_password') as $message)
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @endforeach
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Password Baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
            @foreach ($errors->updatePassword->get('password') as $message)
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @endforeach
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Konfirmasi Password Baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20">
            @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
            @endforeach
        </div>

        <div class="border-t border-slate-100 pt-4">
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-violet-600/20 transition hover:bg-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-500/40">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                Perbarui Password
            </button>
        </div>
    </form>
</section>
