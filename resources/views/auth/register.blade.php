<x-guest-layout>
    <x-slot name="title">Daftar Akun - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Buat Akun Baru
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Daftar di HubBite
            </h2>
            <p class="text-sm text-gray-500">
                Gabung sekarang dan mulai pesan kuliner favorit di sekitar kampusmu.
            </p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <!-- Name -->
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-bold text-gray-700">Nama Lengkap</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Contoh: Budi Santoso"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <!-- Email Address -->
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       placeholder="nama@email.com"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <!-- Password -->
            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <!-- Confirm Password -->
            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-gray-700">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="Ulangi kata sandi"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition mt-2">
                Daftar Sekarang
            </button>
        </form>

        <div class="pt-4 border-t border-gray-100 text-center text-sm text-gray-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-brand-600 hover:text-brand-700">
                Masuk di sini
            </a>
        </div>
    </div>
</x-guest-layout>
