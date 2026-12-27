@extends('layouts.admin')

@section('title', 'Moderasi Seller / Toko')

@section('content')
<div x-data="{
        stores: [],
        meta: {},
        statusCounts: {},
        search: '',
        status: 'semua',
        loading: true,
        async init() {
            await this.loadStores();
        },
        async loadStores(page = 1) {
            this.loading = true;
            try {
                const res = await HubBiteApi.get('/admin/stores', { search: this.search, status: this.status, page });
                this.stores = res.data || [];
                this.meta = res.meta || {};
                this.statusCounts = res.meta?.status_counts || {};
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async deleteStore(store) {
            if (!confirm(`Hapus toko '${store.store_name}'?`)) return;
            try {
                const res = await HubBiteApi.del(`/admin/stores/${store.id}`);
                Alpine.store('toast').success(res.message);
                await this.loadStores(this.meta.current_page || 1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Moderasi Toko / Seller</h1>
            <p class="text-sm text-gray-500">Kelola seluruh warung dan gerai terdaftar melalui REST API.</p>
        </div>
        <a href="{{ route('admin.stores.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold">+ Tambah Toko</a>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" x-model="search" @keydown.enter="loadStores(1)" placeholder="Cari nama toko atau alamat..."
               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
        <select x-model="status" @change="loadStores(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <option value="semua">Semua Status</option>
            <option value="open">Open</option>
            <option value="closed">Closed</option>
            <option value="live">Go Live</option>
            <option value="verified">Verified</option>
        </select>
        <button type="button" @click="loadStores(1)" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Toko</th>
                        <th class="px-6 py-3.5 text-left">Pemilik</th>
                        <th class="px-6 py-3.5 text-left">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="store in stores" :key="store.id">
                        <tr class="hover:bg-orange-50/30">
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900" x-text="store.store_name"></p>
                                <p class="text-xs text-gray-400" x-text="store.address || '-'"></p>
                            </td>
                            <td class="px-6 py-4 text-gray-600" x-text="store.owner?.username || '-'"></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase"
                                      :class="store.store_status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                      x-text="store.store_status"></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-1.5">
                                    <a :href="`/admin/stores/${store.id}`" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold">Detail</a>
                                    <a :href="`/admin/stores/${store.id}/edit`" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit</a>
                                    <button type="button" @click="deleteStore(store)" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!loading && stores.length === 0">
                        <td colspan="4" class="px-6 py-8 text-center text-gray-400">Belum ada toko ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
