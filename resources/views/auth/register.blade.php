<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
            Daftar akun
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Buat akun baru untuk mulai memakai kasir.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Nama -->
        <div>
            <x-input-label for="name" :value="__('Nama')" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nama lengkap" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <!-- Email -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="nama@restoran.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Kata sandi -->
        <div>
            <x-input-label for="password" :value="__('Kata sandi')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Konfirmasi -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Ulangi kata sandi')" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ketik ulang kata sandi" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="pt-1">
            <x-primary-button>
                {{ __('Buat akun') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-[12.5px] text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-blue-600 transition hover:text-blue-700">
            Masuk
        </a>
    </p>
</x-guest-layout>
