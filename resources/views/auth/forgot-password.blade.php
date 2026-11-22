<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
            Lupa kata sandi
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Masukkan email akun kamu, kami kirimkan tautan untuk membuat kata sandi baru.
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@restoran.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="pt-1">
            <x-primary-button>
                {{ __('Kirim tautan reset') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-[12.5px] text-slate-500">
        <a href="{{ route('login') }}" class="font-semibold text-blue-600 transition hover:text-blue-700">
            Kembali ke halaman masuk
        </a>
    </p>
</x-guest-layout>
