<section class="overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Hapus Akun</h2>
                <p class="mt-0.5 max-w-2xl text-xs text-slate-500">Akun dan seluruh data terkait akan dihapus permanen. Pastikan riwayat transaksi penting sudah dicatat sebelum melanjutkan.</p>
            </div>
        </div>

        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="shrink-0 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-500/30">
            Hapus Akun
        </button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-slate-900">Hapus akun ini?</h2>
            <p class="mt-1 text-sm text-slate-600">Tindakan ini tidak bisa dibatalkan. Masukkan password akun untuk mengonfirmasi.</p>

            <div class="mt-5">
                <label for="delete_password" class="sr-only">Password</label>
                <input id="delete_password" name="password" type="password" placeholder="Password akun"
                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20">
                @foreach ($errors->userDeletion->get('password') as $message)
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @endforeach
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-rose-600/20 transition hover:bg-rose-700">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
