<x-guest-layout>
    <div x-data="{
            show: false,
            submitting: false,
            isiDemo() {
                this.$refs.email.value = 'kasir@pavillonnoir.com';
                this.$refs.password.value = 'password';
                this.$refs.email.focus();
            }
         }">

        <div class="mb-6">
            <h1 class="text-[22px] font-bold tracking-tight text-slate-900">
                Masuk
            </h1>
            <p class="mt-1.5 text-[13px] leading-relaxed text-slate-500">
                Buka shift kasir dan mulai catat transaksi hari ini.
            </p>
        </div>

        <x-auth-session-status class="mb-5" :status="session('status')" />

        <form method="POST"
              action="{{ route('login') }}"
              class="space-y-4"
              x-on:submit="submitting = true">
            @csrf

            <!-- Email -->
            <div>
                <label for="email" class="mb-1.5 block text-[12.5px] font-semibold text-slate-600">
                    Email
                </label>
                <input id="email"
                       x-ref="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@restoran.com"
                       class="field">
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <!-- Kata sandi -->
            <div>
                <label for="password" class="mb-1.5 block text-[12.5px] font-semibold text-slate-600">
                    Kata sandi
                </label>

                <div class="relative">
                    <input id="password"
                           x-ref="password"
                           name="password"
                           :type="show ? 'text' : 'password'"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="field pr-16">

                    <button type="button"
                            x-on:click="show = !show"
                            class="absolute inset-y-0 right-2 my-auto h-8 rounded-lg px-2 text-[11px] font-semibold text-slate-400 transition hover:text-blue-600 focus:outline-none focus-visible:text-blue-600"
                            x-bind:aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                        <span x-text="show ? 'Sembunyikan' : 'Lihat'">Lihat</span>
                    </button>
                </div>

                <x-input-error :messages="$errors->get('password')" />
            </div>

            <!-- Ingat saya / lupa sandi -->
            <div class="flex items-center justify-between pt-0.5">
                <label for="remember_me" class="flex cursor-pointer items-center gap-2 text-[12.5px] text-slate-600">
                    <input id="remember_me"
                           type="checkbox"
                           name="remember"
                           class="h-4 w-4 rounded border-slate-300 text-blue-600 transition focus:ring-0 focus:ring-offset-0">
                    <span>Ingat saya</span>
                </label>

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}"
                       class="text-[12.5px] font-medium text-blue-600 transition hover:text-blue-700">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <!-- Tombol -->
            <button type="submit"
                    x-bind:disabled="submitting"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 text-[13.5px] font-semibold text-white shadow-sm shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 active:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-70">
                <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" class="opacity-30" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>

                <span x-text="submitting ? 'Memeriksa...' : 'Masuk'">Masuk</span>
            </button>
        </form>

        @if (Route::has('register'))
            <p class="mt-6 border-t border-slate-100 pt-5 text-center text-[12.5px] text-slate-500">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-blue-600 transition hover:text-blue-700">
                    Daftar
                </a>
            </p>
        @endif

        @if (app()->environment('local'))
            <div class="mt-5 flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5">
                <p class="font-mono text-[10.5px] text-slate-500">
                    kasir@pavillonnoir.com
                    <span class="mx-0.5 text-slate-300">/</span>
                    password
                </p>

                <button type="button"
                        x-on:click="isiDemo()"
                        class="shrink-0 text-[10.5px] font-semibold text-blue-600 transition hover:text-blue-700">
                    Isi otomatis
                </button>
            </div>
        @endif
    </div>
</x-guest-layout>
