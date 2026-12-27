@extends('layouts.admin')

@section('title', 'Manajemen Pesanan')

@section('content')
<div x-data="{
        orders: [],
        stores: [],
        meta: {},
        search: '',
        status: 'semua',
        loading: true,
        createOpen: false,
        createForm: { customer_name: '', store_id: '', item_name: '', total_price: 0, order_status: 'new', delivery_address: '' },
        async init() {
            await Promise.all([this.loadOrders(), this.loadStores()]);
        },
        async loadStores() {
            try {
                const res = await HubBiteApi.get('/admin/stores', { per_page: 50 });
                this.stores = res.data || [];
                if (this.stores.length) this.createForm.store_id = this.stores[0].id;
            } catch {}
        },
        async loadOrders(page = 1) {
            this.loading = true;
            try {
                const res = await HubBiteApi.get('/admin/orders', { search: this.search, status: this.status, page });
                this.orders = res.data || [];
                this.meta = res.meta || {};
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async createOrder() {
            try {
                const res = await HubBiteApi.post('/admin/orders', this.createForm);
                Alpine.store('toast').success(res.message);
                this.createOpen = false;
                this.createForm = { customer_name: '', store_id: this.stores[0]?.id || '', item_name: '', total_price: 0, order_status: 'new', delivery_address: '' };
                await this.loadOrders(1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        },
        async updateOrderStatus(order, newStatus) {
            try {
                const res = await HubBiteApi.put(`/admin/orders/${order.id}`, { order_status: newStatus });
                order.order_status = res.data.order_status;
                Alpine.store('toast').success(res.message);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        },
        async deleteOrder(order) {
            if (!confirm(`Hapus pesanan ${order.order_code}?`)) return;
            try {
                const res = await HubBiteApi.del(`/admin/orders/${order.id}`);
                Alpine.store('toast').success(res.message);
                await this.loadOrders(this.meta.current_page || 1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Semua Pesanan (Admin)</h1>
            <p class="text-sm text-gray-500">Pantau, tambah, ubah status, dan hapus pesanan lintas warung melalui REST API.</p>
        </div>
        <button type="button" @click="createOpen = true" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold">+ Tambah Pesanan Manual</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" x-model="search" @keydown.enter="loadOrders(1)" placeholder="Cari kode pesanan atau nama pelanggan..."
               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
        <select x-model="status" @change="loadOrders(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <option value="semua">Semua Status</option>
            <option value="new">Baru</option>
            <option value="cooking">Dimasak</option>
            <option value="ready">Siap</option>
            <option value="completed">Selesai</option>
            <option value="declined">Ditolak</option>
            <option value="cancelled">Dibatalkan</option>
        </select>
        <button type="button" @click="loadOrders(1)" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Kode</th>
                        <th class="px-6 py-3.5 text-left">Pelanggan &amp; Toko</th>
                        <th class="px-6 py-3.5 text-left">Total</th>
                        <th class="px-6 py-3.5 text-left">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="order in orders" :key="order.id">
                        <tr class="hover:bg-orange-50/30">
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900" x-text="order.order_code"></p>
                                <p class="text-xs text-gray-400" x-text="HubBiteApi.formatDate(order.created_at)"></p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900" x-text="order.customer_name"></p>
                                <p class="text-xs text-gray-400" x-text="order.store?.store_name || '-'"></p>
                            </td>
                            <td class="px-6 py-4 font-bold text-gray-900" x-text="HubBiteApi.formatRupiah(order.total)"></td>
                            <td class="px-6 py-4">
                                <select :value="order.order_status" @change="updateOrderStatus(order, $event.target.value)"
                                        class="rounded-lg border-gray-200 text-xs font-bold py-1.5 px-2.5">
                                    <option value="new">new</option>
                                    <option value="cooking">cooking</option>
                                    <option value="ready">ready</option>
                                    <option value="completed">completed</option>
                                    <option value="declined">declined</option>
                                    <option value="cancelled">cancelled</option>
                                </select>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button type="button" @click="deleteOrder(order)" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!loading && orders.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada pesanan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Pesanan -->
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
        <form @submit.prevent="createOrder()" @click.outside="createOpen = false" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4">
            <h3 class="text-lg font-extrabold text-gray-900">Tambah Pesanan Manual</h3>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Toko</label>
                <select x-model="createForm.store_id" class="w-full rounded-xl border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                    <template x-for="s in stores" :key="s.id"><option :value="s.id" x-text="s.store_name"></option></template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Pelanggan</label>
                <input type="text" x-model="createForm.customer_name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Menu / Item</label>
                <input type="text" x-model="createForm.item_name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Total Harga (Rp)</label>
                <input type="number" x-model="createForm.total_price" min="0" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="createOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-orange-500 text-white text-xs font-bold">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
