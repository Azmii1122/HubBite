<x-seller-layout>
    <x-slot name="title">Optimasi Toko - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            inactiveMenus: [],
            slowMovingMenus: [],
            loading: true,
            async init() {
                try {
                    const res = await HubBiteApi.get('/seller/analytics/optimization');
                    this.inactiveMenus = res.data.inactive_menus || [];
                    this.slowMovingMenus = res.data.slow_moving_menus || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Store Optimization</h1>
                <p class="text-sm text-text-secondary">Rekomendasi menu nonaktif dan menu yang perlu ditingkatkan promosinya.</p>
            </div>
            <a href="{{ route('seller.analytics.index') }}" class="text-sm font-bold text-gray-500">← Overview</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-border p-5 space-y-3">
                <h2 class="font-bold text-gray-900">Menu Nonaktif / Habis</h2>
                <template x-for="m in inactiveMenus" :key="m.id">
                    <div class="flex justify-between items-center text-sm py-2 border-b border-gray-100">
                        <span class="font-semibold" x-text="m.name"></span>
                        <a :href="`/seller/menus/${m.id}/edit`" class="text-xs font-bold text-hubbite">Perbarui</a>
                    </div>
                </template>
                <p x-show="!loading && inactiveMenus.length === 0" class="text-xs text-gray-400">Semua menu aktif.</p>
            </div>

            <div class="bg-white rounded-2xl border border-border p-5 space-y-3">
                <h2 class="font-bold text-gray-900">Menu Slow-Moving</h2>
                <template x-for="m in slowMovingMenus" :key="m.id">
                    <div class="flex justify-between items-center text-sm py-2 border-b border-gray-100">
                        <span class="font-semibold" x-text="m.name"></span>
                        <span class="text-xs text-gray-500" x-text="HubBiteApi.formatRupiah(m.price)"></span>
                    </div>
                </template>
                <p x-show="!loading && slowMovingMenus.length === 0" class="text-xs text-gray-400">Tidak ada menu slow-moving.</p>
            </div>
        </div>
    </div>
</x-seller-layout>
