<x-guest-layout>
    <x-slot name="title">Masuk - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Selamat Datang Kembali
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Masuk ke HubBite
            </h2>
            <p class="text-sm text-gray-500">
                Masuk untuk melihat detail menu, memilih warung, dan memesan makanan favoritmu.
            </p>
        </div>

        <!-- Session Status -->
        <x-auth-session-status class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <!-- Email Address -->
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@email.com"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <!-- Password -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi</label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700">
                            Lupa kata sandi?
                        </a>
                    @endif
                </div>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="remember_me"
                           type="checkbox"
                           name="remember"
                           class="rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    <span class="text-sm text-gray-600">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition">
                Masuk Sekarang
            </button>
        </form>

        <div class="pt-4 border-t border-gray-100 text-center text-sm text-gray-500">
            Belum punya akun HubBite?
            <a href="{{ route('register') }}" class="font-bold text-brand-600 hover:text-brand-700">
                Daftar di sini
            </a>
        </div>
    </div>
</x-guest-layout>
