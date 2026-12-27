<x-seller-layout>
    <x-slot name="title">Dashboard Seller - HubBite</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            loading: true,
            greeting: 'Selamat Datang',
            summary: {},
            queues: { new: [], cooking: [], ready: [], recent_completed: [] },
            bestSelling: [],
            async init() {
                await this.load();
            },
            async load() {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/seller/dashboard');
                    this.greeting = res.data.greeting || 'Selamat Datang';
                    this.summary = res.data.summary || {};
                    this.queues = res.data.queues || { new: [], cooking: [], ready: [], recent_completed: [] };
                    this.bestSelling = res.data.best_selling || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async updateOrderStatus(orderId, status) {
                try {
                    const res = await HubBiteApi.patch(`/seller/orders/${orderId}/status`, { status });
                    Alpine.store('toast').success(res.message);
                    await this.load();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async declineOrder(orderId) {
                const reason = prompt('Alasan penolakan / pembatalan pesanan (opsional):') || '';
                try {
                    const res = await HubBiteApi.del(`/seller/orders/${orderId}`, { decline_reason: reason || null });
                    Alpine.store('toast').success(res.message);
                    await this.load();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <x-seller.header-controls subtitle="Pantau omzet harian, antrean dapur, dan status warung secara real-time." />

        <template x-if="loading">
            <div class="bg-white rounded-2xl border border-border p-10 text-center text-sm text-text-secondary">Memuat data dashboard seller...</div>
        </template>

        <div x-show="!loading" x-cloak class="space-y-6">
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-5 border border-border shadow-sm">
                    <p class="text-xs font-semibold text-text-secondary">Pendapatan Hari Ini</p>
                    <p class="text-2xl font-extrabold text-text-primary mt-2" x-text="HubBiteApi.formatRupiah(summary.today_revenue)"></p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-border shadow-sm">
                    <p class="text-xs font-semibold text-text-secondary">Pesanan Hari Ini</p>
                    <p class="text-2xl font-extrabold text-hubbite mt-2" x-text="summary.today_orders_count || 0"></p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-border shadow-sm">
                    <p class="text-xs font-semibold text-text-secondary">Sedang Diproses</p>
                    <p class="text-2xl font-extrabold text-blue-600 mt-2" x-text="summary.in_progress_count || 0"></p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-border shadow-sm">
                    <p class="text-xs font-semibold text-text-secondary">Diterima Hari Ini</p>
                    <p class="text-2xl font-extrabold text-emerald-600 mt-2" x-text="summary.summary_accepted_today || 0"></p>
                </div>
            </div>

            <!-- Kitchen Queues -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Pesanan Baru -->
                <div class="bg-white rounded-2xl border border-border p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-text-primary">Pesanan Baru</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800" x-text="queues.new.length"></span>
                    </div>
                    <div class="space-y-3">
                        <template x-for="order in queues.new" :key="order.id">
                            <div class="p-4 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-extrabold text-gray-900" x-text="order.order_number"></span>
                                    <span class="text-xs font-bold text-hubbite" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                                </div>
                                <p class="text-xs text-gray-600" x-text="order.customer_name"></p>
                                <div class="flex gap-2 pt-1">
                                    <button type="button" @click="updateOrderStatus(order.id, 'cooking')"
                                            class="flex-1 py-1.5 rounded-lg bg-hubbite text-white text-xs font-bold hover:bg-hubbite-dark">
                                        Terima &amp; Masak
                                    </button>
                                    <button type="button" @click="declineOrder(order.id)"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100">
                                        Tolak
                                    </button>
                                </div>
                            </div>
                        </template>
                        <p x-show="queues.new.length === 0" class="text-xs text-text-secondary text-center py-4">Tidak ada pesanan baru.</p>
                    </div>
                </div>

                <!-- Sedang Dimasak -->
                <div class="bg-white rounded-2xl border border-border p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-text-primary">Sedang Dimasak</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800" x-text="queues.cooking.length"></span>
                    </div>
                    <div class="space-y-3">
                        <template x-for="order in queues.cooking" :key="order.id">
                            <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-200/70 space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-extrabold text-gray-900" x-text="order.order_number"></span>
                                    <span class="text-xs font-bold text-blue-700" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                                </div>
                                <p class="text-xs text-gray-600" x-text="order.customer_name"></p>
                                <button type="button" @click="updateOrderStatus(order.id, 'ready')"
                                        class="w-full py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">
                                    Tandai Siap
                                </button>
                            </div>
                        </template>
                        <p x-show="queues.cooking.length === 0" class="text-xs text-text-secondary text-center py-4">Tidak ada yang sedang dimasak.</p>
                    </div>
                </div>

                <!-- Siap Disajikan -->
                <div class="bg-white rounded-2xl border border-border p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-text-primary">Siap Disajikan</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800" x-text="queues.ready.length"></span>
                    </div>
                    <div class="space-y-3">
                        <template x-for="order in queues.ready" :key="order.id">
                            <div class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/70 space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-extrabold text-gray-900" x-text="order.order_number"></span>
                                    <span class="text-xs font-bold text-emerald-700" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                                </div>
                                <p class="text-xs text-gray-600" x-text="order.customer_name"></p>
                                <button type="button" @click="updateOrderStatus(order.id, 'completed')"
                                        class="w-full py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">
                                    Selesaikan Pesanan
                                </button>
                            </div>
                        </template>
                        <p x-show="queues.ready.length === 0" class="text-xs text-text-secondary text-center py-4">Belum ada pesanan siap.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-seller-layout>
