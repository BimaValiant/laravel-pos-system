<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
            Konfirmasi kata sandi
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
            Area ini dilindungi. Masukkan kata sandi kamu untuk melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Kata sandi')" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="pt-1">
            <x-primary-button>
                {{ __('Lanjutkan') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
