<x-seller-layout>
    <x-slot name="title">Efisiensi Dapur - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            avgPrepTime: 0,
            slowOrdersCount: 0,
            menuEfficiency: [],
            loading: true,
            async init() {
                try {
                    const res = await HubBiteApi.get('/seller/analytics/kitchen');
                    this.avgPrepTime = res.data.avg_prep_time || 0;
                    this.slowOrdersCount = res.data.slow_orders_count || 0;
                    this.menuEfficiency = res.data.menu_efficiency || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Kitchen Efficiency</h1>
                <p class="text-sm text-text-secondary">Pantau waktu persiapan masak per pesanan dan menu.</p>
            </div>
            <a href="{{ route('seller.analytics.index') }}" class="text-sm font-bold text-gray-500">← Overview</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Rata-rata Waktu Masak</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-1" x-text="`${avgPrepTime} menit`"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Pesanan Lambat (&gt; 20 mnt)</p>
                <p class="text-2xl font-extrabold text-red-600 mt-1" x-text="slowOrdersCount"></p>
            </div>
        </div>
    </div>
</x-seller-layout>
