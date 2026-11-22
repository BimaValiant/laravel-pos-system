<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
            Verifikasi email
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Terima kasih sudah mendaftar. Klik tautan yang kami kirim ke email kamu untuk mengaktifkan akun.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-[12.5px] font-medium text-emerald-700">
            Tautan verifikasi baru sudah dikirim ke email kamu.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-primary-button>
            {{ __('Kirim ulang email verifikasi') }}
        </x-primary-button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-5 text-center">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-[12.5px] font-semibold text-slate-500 transition hover:text-slate-700">
                {{ __('Keluar dari akun') }}
            </button>
        </form>
    </div>
</x-guest-layout>
