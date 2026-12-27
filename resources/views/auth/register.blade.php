<x-guest-layout>
    <x-slot name="title">Daftar Akun - HubBite</x-slot>

    <div class="space-y-6"
         x-data="{
            username: '',
            email: '',
            password: '',
            password_confirmation: '',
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
                    const res = await HubBiteApi.post('/auth/register', {
                        username: this.username,
                        email: this.email,
                        password: this.password,
                        password_confirmation: this.password_confirmation,
                    }, { skipAuthRedirect: true });

                    HubBiteApi.setSession(res.data.token, res.data.user);
                    Alpine.store('toast').success(res.message || 'Registrasi berhasil.');
                    HubBiteApi.redirectByRole(res.data.user);
                } catch (err) {
                    this.error = err.message;
                } finally {
                    this.loading = false;
                }
            }
         }">
        <div class="space-y-1.5">
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold">
                Buat Akun Baru
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-gray-900 tracking-tight">
                Daftar di HubBite
            </h2>
            <p class="text-sm text-gray-500">
                Mulai pesan makanan favorit sekitar kampus tanpa antre.
            </p>
        </div>

        <div x-show="error" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-semibold text-red-700" x-text="error"></div>

        <form @submit.prevent="submit()" class="space-y-4">
            <div class="space-y-1.5">
                <label for="username" class="block text-sm font-bold text-gray-700">Nama Lengkap</label>
                <input id="username" type="text" x-model="username" required autofocus placeholder="Nama lengkap kamu"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-gray-700">Email</label>
                <input id="email" type="email" x-model="email" required placeholder="nama@email.com"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-gray-700">Kata Sandi</label>
                <input id="password" type="password" x-model="password" required minlength="8" placeholder="Minimal 8 karakter"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-gray-700">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" x-model="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi"
                       class="block w-full rounded-xl border-gray-200 bg-gray-50/60 px-4 py-3 text-sm text-gray-900 focus:bg-white focus:border-brand-500 focus:ring-brand-500 transition">
            </div>

            <button type="submit" :disabled="loading"
                    class="w-full bg-brand-500 hover:bg-brand-600 disabled:opacity-60 text-white font-extrabold text-sm py-3.5 px-6 rounded-xl transition">
                <span x-show="!loading">Daftar Sekarang</span>
                <span x-show="loading" x-cloak>Mendaftarkan Akun...</span>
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
