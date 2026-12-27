<x-guest-layout>
    <x-slot name="title">Konfirmasi Kata Sandi - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Verifikasi Keamanan
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Konfirmasi Kata Sandi
            </h2>
            <p class="text-sm text-gray-500">
                Area ini memerlukan konfirmasi kata sandi terlebih dahulu sebelum kamu dapat melanjutkan.
            </p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi kamu"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition">
                Konfirmasi
            </button>
        </form>
    </div>
</x-guest-layout>
