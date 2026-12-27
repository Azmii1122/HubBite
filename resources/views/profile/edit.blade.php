<x-app-layout>
    <x-slot name="title">Profil Akun - HubBite</x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 space-y-6"
         x-data="{
            loading: true,
            savingProfile: false,
            savingPassword: false,
            deleting: false,
            profile: { username: '', email: '', role: '' },
            passwordForm: { current_password: '', password: '', password_confirmation: '' },
            deletePassword: '',
            async init() {
                const user = await HubBiteApi.requireAuth();
                if (!user) return;
                try {
                    const res = await HubBiteApi.get('/profile');
                    this.profile = {
                        username: res.data.username || '',
                        email: res.data.email || '',
                        role: res.data.role || '',
                    };
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async updateProfile() {
                this.savingProfile = true;
                try {
                    const res = await HubBiteApi.patch('/profile', {
                        username: this.profile.username,
                        email: this.profile.email,
                    });
                    HubBiteApi.updateUser(res.data);
                    Alpine.store('toast').success(res.message || 'Profil berhasil diperbarui.');
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingProfile = false;
                }
            },
            async updatePassword() {
                this.savingPassword = true;
                try {
                    const res = await HubBiteApi.put('/auth/password', this.passwordForm);
                    this.passwordForm = { current_password: '', password: '', password_confirmation: '' };
                    Alpine.store('toast').success(res.message || 'Kata sandi berhasil diperbarui.');
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingPassword = false;
                }
            },
            async deleteAccount() {
                if (!confirm('Yakin ingin menghapus akun ini secara permanen?')) return;
                this.deleting = true;
                try {
                    await HubBiteApi.del('/profile', { password: this.deletePassword });
                    HubBiteApi.clearSession();
                    localStorage.removeItem('hubbite_cart');
                    window.location.replace('/login');
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.deleting = false;
                }
            }
         }">
        <div>
            <span class="inline-block bg-brand-50 text-brand-600 px-3 py-1 rounded-full text-xs font-bold mb-2">Pengaturan Akun</span>
            <h1 class="text-2xl font-black text-gray-900">Profil Pengguna</h1>
            <p class="text-sm text-gray-500">Perbarui informasi akun dan kata sandi kamu secara aman melalui REST API.</p>
        </div>

        <template x-if="loading">
            <div class="bg-white rounded-3xl border border-gray-100 p-8 text-center text-sm text-gray-400">Memuat profil...</div>
        </template>

        <div x-show="!loading" x-cloak class="space-y-6">
            <!-- Update Profile -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-gray-900">Informasi Profil</h2>
                <p class="text-xs text-gray-500 mt-1">Ubah nama pengguna dan alamat email akunmu.</p>

                <form @submit.prevent="updateProfile()" class="mt-5 space-y-4 max-w-xl">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Username / Nama</label>
                        <input type="text" x-model="profile.username" required
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Email</label>
                        <input type="email" x-model="profile.email" required
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-700 uppercase" x-text="'Role: ' + profile.role"></span>
                    </div>
                    <button type="submit" :disabled="savingProfile"
                            class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold transition">
                        <span x-show="!savingProfile">Simpan Perubahan</span>
                        <span x-show="savingProfile" x-cloak>Menyimpan...</span>
                    </button>
                </form>
            </div>

            <!-- Update Password -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-gray-900">Ubah Kata Sandi</h2>
                <p class="text-xs text-gray-500 mt-1">Gunakan kata sandi yang kuat minimal 8 karakter.</p>

                <form @submit.prevent="updatePassword()" class="mt-5 space-y-4 max-w-xl">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Kata Sandi Saat Ini</label>
                        <input type="password" x-model="passwordForm.current_password" required
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Kata Sandi Baru</label>
                        <input type="password" x-model="passwordForm.password" required minlength="8"
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" x-model="passwordForm.password_confirmation" required minlength="8"
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <button type="submit" :disabled="savingPassword"
                            class="bg-gray-900 hover:bg-gray-800 text-white px-6 py-2.5 rounded-xl text-sm font-bold transition">
                        <span x-show="!savingPassword">Perbarui Kata Sandi</span>
                        <span x-show="savingPassword" x-cloak>Memperbarui...</span>
                    </button>
                </form>
            </div>

            <!-- Delete Account -->
            <div class="bg-white rounded-3xl border border-red-100 shadow-sm p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-red-600">Hapus Akun</h2>
                <p class="text-xs text-gray-500 mt-1">Masukkan kata sandi kamu untuk menghapus akun secara permanen.</p>

                <form @submit.prevent="deleteAccount()" class="mt-4 flex flex-col sm:flex-row gap-3 max-w-xl">
                    <input type="password" x-model="deletePassword" required placeholder="Konfirmasi kata sandi"
                           class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm focus:bg-white focus:border-red-500 focus:ring-red-500">
                    <button type="submit" :disabled="deleting"
                            class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold transition shrink-0">
                        <span x-show="!deleting">Hapus Akun</span>
                        <span x-show="deleting" x-cloak>Menghapus...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
