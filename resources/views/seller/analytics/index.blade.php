<x-seller-layout>
    <x-slot name="title">Analitik Penjualan - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            period: '30days',
            metrics: {},
            chart: { labels: [], revenue_data: [] },
            loading: true,
            async init() {
                await this.load();
            },
            async load() {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/seller/analytics', { period: this.period });
                    this.metrics = res.data.metrics || {};
                    this.chart = res.data.chart || { labels: [], revenue_data: [] };
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async exportCsv() {
                try {
                    await HubBiteApi.download('/seller/analytics/export', 'seller_analytics.csv', { period: this.period });
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Analytics Overview</h1>
                <p class="text-sm text-text-secondary">Ringkasan performa penjualan, pengunjung, dan konversi toko.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('seller.analytics.kitchen') }}" class="px-4 py-2 rounded-xl bg-white border border-border text-xs font-bold">Kitchen</a>
                <a href="{{ route('seller.analytics.optimization') }}" class="px-4 py-2 rounded-xl bg-white border border-border text-xs font-bold">Optimization</a>
                <select x-model="period" @change="load()" class="rounded-xl border-gray-200 bg-white px-3 py-2 text-xs font-bold">
                    <option value="today">Hari Ini</option>
                    <option value="7days">7 Hari</option>
                    <option value="30days">30 Hari</option>
                </select>
                <button type="button" @click="exportCsv()" class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold">Export CSV</button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Total Penjualan</p>
                <p class="text-2xl font-extrabold text-gray-900 mt-2" x-text="HubBiteApi.formatRupiah(metrics.total_sales)"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Pengunjung Unik</p>
                <p class="text-2xl font-extrabold text-hubbite mt-2" x-text="metrics.unique_visitors || 0"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Conversion Rate</p>
                <p class="text-2xl font-extrabold text-emerald-600 mt-2" x-text="(metrics.conversion_rate || 0) + '%'"></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-border p-6">
            <h2 class="text-base font-bold text-gray-900 mb-4">Tren Pendapatan Harian</h2>
            <div class="space-y-2">
                <template x-for="(label, idx) in chart.labels" :key="idx">
                    <div class="flex items-center justify-between text-xs py-1.5 border-b border-gray-50">
                        <span class="font-semibold text-gray-600" x-text="label"></span>
                        <span class="font-bold text-gray-900" x-text="HubBiteApi.formatRupiah(chart.revenue_data[idx] || 0)"></span>
                    </div>
                </template>
                <p x-show="!loading && chart.labels.length === 0" class="text-xs text-gray-400 text-center py-4">Belum ada data grafik.</p>
            </div>
        </div>
    </div>
</x-seller-layout>
