<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi - HubBite</x-slot>

    <div class="space-y-6">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Pemulihan Akun
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Lupa Kata Sandi?
            </h2>
            <p class="text-sm text-gray-500">
                Masukkan alamat email akun HubBite kamu, kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>
        </div>

        <x-auth-session-status class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="nama@email.com"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <button type="submit"
                    class="w-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition">
                Kirim Tautan Reset Kata Sandi
            </button>
        </form>

        <div class="pt-4 border-t border-gray-100 text-center text-sm text-gray-500">
            Ingat kata sandimu?
            <a href="{{ route('login') }}" class="font-bold text-brand-600 hover:text-brand-700">
                Kembali ke Masuk
            </a>
        </div>
    </div>
</x-guest-layout>
