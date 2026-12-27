<x-seller-layout>
    <x-slot name="title">Manajemen Pesanan - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            orders: [],
            meta: {},
            stats: {},
            filters: { search: '', status: 'all', time: 'all', page: 1 },
            loading: true,
            async init() {
                await this.loadOrders();
            },
            async loadOrders(page = 1) {
                this.filters.page = page;
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/seller/orders', this.filters);
                    this.orders = res.data || [];
                    this.meta = res.meta || {};
                    this.stats = res.meta?.stats || {};
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async updateStatus(orderId, status) {
                try {
                    const res = await HubBiteApi.patch(`/seller/orders/${orderId}/status`, { status });
                    Alpine.store('toast').success(res.message);
                    await this.loadOrders(this.filters.page);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async declineOrder(orderId) {
                const reason = prompt('Alasan penolakan / pembatalan pesanan:') || '';
                try {
                    const res = await HubBiteApi.del(`/seller/orders/${orderId}`, { decline_reason: reason || null });
                    Alpine.store('toast').success(res.message);
                    await this.loadOrders(this.filters.page);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async exportCsv() {
                try {
                    await HubBiteApi.download('/seller/orders/export', 'seller_orders.csv', {
                        time: this.filters.time,
                        status: this.filters.status,
                    });
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Order History &amp; Queue</h1>
                <p class="text-sm text-text-secondary">Kelola pesanan masuk, proses dapur, dan penolakan pesanan via REST API.</p>
            </div>
            <button type="button" @click="exportCsv()"
                    class="inline-flex items-center justify-center gap-2 bg-gray-900 hover:bg-gray-800 text-white px-5 py-2.5 rounded-xl text-sm font-bold">
                Export CSV
            </button>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Pesanan Selesai</p>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1" x-text="stats.total_completed || 0"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Total Pendapatan</p>
                <p class="text-2xl font-extrabold text-text-primary mt-1" x-text="HubBiteApi.formatRupiah(stats.total_revenue)"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Ditolak / Dibatalkan</p>
                <p class="text-2xl font-extrabold text-red-600 mt-1" x-text="`${stats.total_cancelled || 0} (${stats.cancel_ratio || 0}%)`"></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-2xl border border-border p-4 flex flex-col md:flex-row gap-3">
            <input type="text" x-model="filters.search" @keydown.enter="loadOrders(1)" placeholder="Cari kode pesanan atau nama pelanggan..."
                   class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <select x-model="filters.status" @change="loadOrders(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
                <option value="all">Semua Status</option>
                <option value="new">Baru</option>
                <option value="cooking">Dimasak</option>
                <option value="ready">Siap</option>
                <option value="completed">Selesai</option>
                <option value="cancelled">Ditolak / Batal</option>
            </select>
            <select x-model="filters.time" @change="loadOrders(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
                <option value="all">Semua Waktu</option>
                <option value="today">Hari Ini</option>
                <option value="7days">7 Hari</option>
                <option value="30days">30 Hari</option>
            </select>
            <button type="button" @click="loadOrders(1)" class="bg-hubbite text-white px-5 py-2 rounded-xl text-sm font-bold">Filter</button>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-2xl border border-border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                        <tr>
                            <th class="px-5 py-3 text-left">Order</th>
                            <th class="px-5 py-3 text-left">Pelanggan</th>
                            <th class="px-5 py-3 text-left">Total</th>
                            <th class="px-5 py-3 text-left">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="order in orders" :key="order.id">
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-gray-900" x-text="order.order_number"></p>
                                    <p class="text-xs text-gray-400" x-text="HubBiteApi.formatDate(order.created_at)"></p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-800" x-text="order.customer_name"></p>
                                    <p class="text-xs text-gray-400" x-text="order.delivery_address || '-'"></p>
                                </td>
                                <td class="px-5 py-4 font-bold text-gray-900" x-text="HubBiteApi.formatRupiah(order.total)"></td>
                                <td class="px-5 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border"
                                          :class="HubBiteApi.statusMeta(order.order_status).cls"
                                          x-text="HubBiteApi.statusMeta(order.order_status).label"></span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a :href="`/seller/orders/${order.id}`" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold">Detail</a>
                                        <button type="button" x-show="order.order_status === 'new'" @click="updateStatus(order.id, 'cooking')"
                                                class="px-3 py-1.5 rounded-lg bg-hubbite text-white text-xs font-bold">Masak</button>
                                        <button type="button" x-show="order.order_status === 'cooking'" @click="updateStatus(order.id, 'ready')"
                                                class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold">Siap</button>
                                        <button type="button" x-show="order.order_status === 'ready'" @click="updateStatus(order.id, 'completed')"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold">Selesai</button>
                                        <button type="button" x-show="['new', 'cooking'].includes(order.order_status)" @click="declineOrder(order.id)"
                                                class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Tolak</button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!loading && orders.length === 0">
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400">Tidak ada pesanan ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div x-show="meta.last_page > 1" class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-xs">
                <span x-text="`Halaman ${meta.current_page} dari ${meta.last_page} (Total ${meta.total})`"></span>
                <div class="flex gap-2">
                    <button type="button" :disabled="meta.current_page <= 1" @click="loadOrders(meta.current_page - 1)" class="px-3 py-1.5 rounded-lg bg-gray-100 disabled:opacity-40 font-bold">Prev</button>
                    <button type="button" :disabled="meta.current_page >= meta.last_page" @click="loadOrders(meta.current_page + 1)" class="px-3 py-1.5 rounded-lg bg-gray-100 disabled:opacity-40 font-bold">Next</button>
                </div>
            </div>
        </div>
    </div>
</x-seller-layout>
