<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
            Atur ulang kata sandi
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Buat kata sandi baru untuk akun kamu.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <!-- Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Kata sandi baru -->
        <div>
            <x-input-label for="password" :value="__('Kata sandi baru')" />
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
                {{ __('Simpan kata sandi') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
