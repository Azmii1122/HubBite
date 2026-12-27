<x-seller-layout>
    <x-slot name="title">Pengaturan Toko - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 max-w-4xl space-y-6"
         x-data="{
            tab: 'account',
            loading: true,
            savingAccount: false,
            savingPassword: false,
            savingStore: false,
            accountForm: { username: '', email: '', contact: '' },
            passwordForm: { current_password: '', password: '', password_confirmation: '' },
            storeForm: { store_name: '', description: '', address: '', contact: '', opening_time: '08:00', closing_time: '21:00', banner_image_url: '' },
            bannerPreview: '',
            bannerFile: null,
            async init() {
                try {
                    const [accountRes, settingsRes] = await Promise.all([
                        HubBiteApi.get('/seller/settings/account'),
                        HubBiteApi.get('/seller/settings'),
                    ]);
                    const acc = accountRes.data.account || {};
                    const st = settingsRes.data.store || {};
                    this.accountForm = {
                        username: acc.username || '',
                        email: acc.email || '',
                        contact: accountRes.data.contact || st.contact || '',
                    };
                    this.storeForm = {
                        store_name: st.store_name || '',
                        description: st.description || '',
                        address: st.address || '',
                        contact: st.contact || '',
                        opening_time: st.opening_time || '08:00',
                        closing_time: st.closing_time || '21:00',
                        banner_image_url: '',
                    };
                    this.bannerPreview = st.banner_image || '';
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async saveAccount() {
                this.savingAccount = true;
                try {
                    const res = await HubBiteApi.put('/seller/settings/account', this.accountForm);
                    Alpine.store('toast').success(res.message);
                    if (this.$store.auth.user) {
                        HubBiteApi.updateUser({ ...res.data.account, store: res.data.store });
                    }
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingAccount = false;
                }
            },
            async savePassword() {
                this.savingPassword = true;
                try {
                    const res = await HubBiteApi.patch('/seller/settings/password', this.passwordForm);
                    this.passwordForm = { current_password: '', password: '', password_confirmation: '' };
                    Alpine.store('toast').success(res.message);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingPassword = false;
                }
            },
            async saveStore() {
                this.savingStore = true;
                try {
                    let res;
                    if (this.bannerFile) {
                        const fd = new FormData();
                        Object.entries(this.storeForm).forEach(([k, v]) => {
                            if (v !== '' && v !== null) fd.append(k, v);
                        });
                        fd.append('banner_image', this.bannerFile);
                        res = await HubBiteApi.upload('/seller/settings', fd, 'PUT');
                    } else {
                        const payload = { ...this.storeForm };
                        if (!payload.banner_image_url) delete payload.banner_image_url;
                        res = await HubBiteApi.put('/seller/settings', payload);
                    }
                    this.bannerPreview = res.data.banner_image || this.bannerPreview;
                    window.dispatchEvent(new CustomEvent('hubbite:store-updated', { detail: res.data }));
                    Alpine.store('toast').success(res.message);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingStore = false;
                }
            }
         }">
        <div>
            <h1 class="text-2xl font-bold text-text-primary">Pengaturan Akun &amp; Toko</h1>
            <p class="text-sm text-text-secondary">Kelola profil pemilik warung (Tab 1) dan operasional toko (Tab 2) lewat REST API.</p>
        </div>

        <!-- Tabs -->
        <div class="flex gap-2 border-b border-border pb-3">
            <button type="button" @click="tab = 'account'"
                    :class="tab === 'account' ? 'bg-hubbite text-white' : 'bg-white text-gray-600 border border-border'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Akun &amp; Identitas Pemilik
            </button>
            <button type="button" @click="tab = 'operational'"
                    :class="tab === 'operational' ? 'bg-hubbite text-white' : 'bg-white text-gray-600 border border-border'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition">
                Operasional &amp; Banner Toko
            </button>
        </div>

        <template x-if="loading">
            <div class="bg-white rounded-2xl border border-border p-8 text-center text-sm text-text-secondary">Memuat pengaturan...</div>
        </template>

        <!-- Tab 1: Account & Password -->
        <div x-show="!loading && tab === 'account'" x-cloak class="space-y-6">
            <form @submit.prevent="saveAccount()" class="bg-white rounded-2xl border border-border p-6 space-y-4">
                <h2 class="text-base font-bold text-gray-900">Identitas Pemilik &amp; Kontak Toko</h2>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Pemilik</label>
                    <input type="text" x-model="accountForm.username" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Email Akun</label>
                        <input type="email" x-model="accountForm.email" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kontak / WhatsApp Toko</label>
                        <input type="text" x-model="accountForm.contact" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    </div>
                </div>
                <button type="submit" :disabled="savingAccount" class="bg-hubbite text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                    <span x-show="!savingAccount">Simpan Profil Pemilik</span>
                    <span x-show="savingAccount" x-cloak>Menyimpan...</span>
                </button>
            </form>

            <form @submit.prevent="savePassword()" class="bg-white rounded-2xl border border-border p-6 space-y-4">
                <h2 class="text-base font-bold text-gray-900">Ubah Kata Sandi Akun</h2>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" x-model="passwordForm.current_password" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi Baru</label>
                        <input type="password" x-model="passwordForm.password" required minlength="8" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Konfirmasi Kata Sandi</label>
                        <input type="password" x-model="passwordForm.password_confirmation" required minlength="8" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    </div>
                </div>
                <button type="submit" :disabled="savingPassword" class="bg-gray-900 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                    <span x-show="!savingPassword">Perbarui Kata Sandi</span>
                    <span x-show="savingPassword" x-cloak>Memperbarui...</span>
                </button>
            </form>
        </div>

        <!-- Tab 2: Store Operational -->
        <form x-show="!loading && tab === 'operational'" x-cloak @submit.prevent="saveStore()" class="bg-white rounded-2xl border border-border p-6 space-y-4">
            <h2 class="text-base font-bold text-gray-900">Informasi Operasional &amp; Banner Toko</h2>
            <div x-show="bannerPreview" class="h-44 rounded-2xl overflow-hidden bg-gray-100">
                <img :src="bannerPreview" alt="Banner" class="w-full h-full object-cover">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Toko / Warung</label>
                <input type="text" x-model="storeForm.store_name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Lengkap</label>
                <input type="text" x-model="storeForm.address" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Toko</label>
                <textarea x-model="storeForm.description" rows="3" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm"></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jam Buka</label>
                    <input type="time" x-model="storeForm.opening_time" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jam Tutup</label>
                    <input type="time" x-model="storeForm.closing_time" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Upload Banner Baru</label>
                    <input type="file" accept="image/*" @change="bannerFile = $event.target.files[0]" class="w-full text-xs text-gray-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Atau URL Banner</label>
                    <input type="url" x-model="storeForm.banner_image_url" placeholder="https://..." class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
                </div>
            </div>
            <button type="submit" :disabled="savingStore" class="bg-hubbite text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                <span x-show="!savingStore">Simpan Pengaturan Toko</span>
                <span x-show="savingStore" x-cloak>Menyimpan...</span>
            </button>
        </form>
    </div>
</x-seller-layout>
