<x-guest-layout>
    <x-slot name="title">Masuk - HubBite</x-slot>

    <div class="space-y-6"
         x-data="{
            email: '',
            password: '',
            loading: false,
            error: '',
            init() {
                if (HubBiteApi.token() && HubBiteApi.user()) {
                    HubBiteApi.redirectByRole(HubBiteApi.user());
                }
            },
            async submit() {
                this.error = '';
                this.loading = true;
                try {
                    const res = await HubBiteApi.post('/auth/login', {
                        email: this.email,
                        password: this.password,
                        device_name: 'web-browser'
                    }, { skipAuthRedirect: true });

                    HubBiteApi.setSession(res.data.token, res.data.user);
                    Alpine.store('toast').success(res.message || 'Login berhasil.');

                    const next = new URLSearchParams(window.location.search).get('next');
                    if (next && next.startsWith('/') && !next.startsWith('//')) {
                        window.location.href = next;
                    } else {
                        HubBiteApi.redirectByRole(res.data.user);
                    }
                } catch (err) {
                    this.error = err.message;
                } finally {
                    this.loading = false;
                }
            }
         }">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Selamat Datang Kembali
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Masuk ke HubBite
            </h2>
            <p class="text-sm text-gray-500">
                Masuk via REST API untuk melihat detail menu, memilih warung, dan memesan makanan favoritmu.
            </p>
        </div>

        <div x-show="error" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-semibold text-red-700" x-text="error"></div>

        <form @submit.prevent="submit()" class="space-y-5">
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email"
                       type="email"
                       x-model="email"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@email.com"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi</label>
                <input id="password"
                       type="password"
                       x-model="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <button type="submit"
                    :disabled="loading"
                    class="w-full bg-brand-500 hover:bg-brand-600 disabled:opacity-60 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition">
                <span x-show="!loading">Masuk Sekarang</span>
                <span x-show="loading" x-cloak>Memproses Login...</span>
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
