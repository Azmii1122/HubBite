@extends('layouts.admin')

@section('title', 'Moderasi Menu')

@section('content')
<div x-data="{
        menus: [],
        meta: {},
        categories: [],
        search: '',
        category: 'semua',
        availability: 'semua',
        loading: true,
        async init() {
            await this.loadMenus();
        },
        async loadMenus(page = 1) {
            this.loading = true;
            try {
                const res = await HubBiteApi.get('/admin/menus', { search: this.search, category: this.category, availability: this.availability, page });
                this.menus = res.data || [];
                this.meta = res.meta || {};
                this.categories = res.meta?.categories || [];
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async toggleMenu(menu) {
            try {
                const res = await HubBiteApi.patch(`/admin/menus/${menu.id}/toggle`);
                menu.availability_status = res.data.availability_status;
                Alpine.store('toast').success(res.message);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        },
        async deleteMenu(menu) {
            if (!confirm(`Hapus menu '${menu.name}'?`)) return;
            try {
                const res = await HubBiteApi.del(`/admin/menus/${menu.id}`);
                Alpine.store('toast').success(res.message);
                await this.loadMenus(this.meta.current_page || 1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Moderasi Menu (Semua Toko)</h1>
            <p class="text-sm text-gray-500">Kelola seluruh menu dari semua warung melalui REST API.</p>
        </div>
        <a href="{{ route('admin.menus.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold">+ Tambah Menu</a>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" x-model="search" @keydown.enter="loadMenus(1)" placeholder="Cari nama menu atau toko..."
               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
        <select x-model="category" @change="loadMenus(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <option value="semua">Semua Kategori</option>
            <template x-for="c in categories" :key="c.id"><option :value="c.slug" x-text="c.name"></option></template>
        </select>
        <select x-model="availability" @change="loadMenus(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <option value="semua">Semua Ketersediaan</option>
            <option value="available">Tersedia</option>
            <option value="unavailable">Habis</option>
        </select>
        <button type="button" @click="loadMenus(1)" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Menu</th>
                        <th class="px-6 py-3.5 text-left">Toko</th>
                        <th class="px-6 py-3.5 text-left">Harga &amp; Stok</th>
                        <th class="px-6 py-3.5 text-left">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="menu in menus" :key="menu.id">
                        <tr class="hover:bg-orange-50/30">
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900" x-text="menu.name"></p>
                                <p class="text-xs text-gray-400" x-text="menu.category?.name || '-'"></p>
                            </td>
                            <td class="px-6 py-4 text-gray-600" x-text="menu.store?.store_name || '-'"></td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-gray-900" x-text="HubBiteApi.formatRupiah(menu.price)"></p>
                                <p class="text-xs text-gray-400" x-text="'Stok: ' + menu.stock"></p>
                            </td>
                            <td class="px-6 py-4">
                                <button type="button" @click="toggleMenu(menu)"
                                        class="px-3 py-1 rounded-full text-xs font-bold"
                                        :class="menu.availability_status ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                        x-text="menu.availability_status ? 'Tersedia' : 'Nonaktif'"></button>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-1.5">
                                    <a :href="`/admin/menus/${menu.id}/edit`" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit</a>
                                    <button type="button" @click="deleteMenu(menu)" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!loading && menus.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada menu ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
