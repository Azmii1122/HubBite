<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Keamanan Akun
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Atur Ulang Kata Sandi
            </h2>
            <p class="text-sm text-gray-500">
                Buat kata sandi baru untuk mengamankan akun HubBite kamu.
            </p>
        </div>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email', $request->email) }}"
                       required
                       autofocus
                       autocomplete="username"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi Baru</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-gray-700">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition mt-2">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
</x-guest-layout>
