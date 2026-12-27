<x-seller-layout>
    <x-slot name="title">Manajemen Menu - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            menus: [],
            categories: [],
            search: '',
            category: 'semua',
            loading: true,
            async init() {
                await this.loadMenus();
            },
            async loadMenus() {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/seller/menus', {
                        search: this.search,
                        category: this.category,
                    });
                    this.menus = res.data.menus || [];
                    this.categories = res.data.categories || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async toggleMenu(menu) {
                try {
                    const res = await HubBiteApi.patch(`/seller/menus/${menu.id}/toggle`);
                    menu.availability_status = res.data.availability_status;
                    Alpine.store('toast').success(res.message);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async deleteMenu(menu) {
                if (!confirm(`Hapus menu '${menu.name}'?`)) return;
                try {
                    const res = await HubBiteApi.del(`/seller/menus/${menu.id}`);
                    Alpine.store('toast').success(res.message);
                    await this.loadMenus();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Menu Management</h1>
                <p class="text-sm text-text-secondary">Kelola daftar menu, stok, harga, dan ketersediaan warungmu lewat REST API.</p>
            </div>
            <a href="{{ route('seller.menus.create') }}"
               class="inline-flex items-center justify-center gap-2 bg-hubbite hover:bg-hubbite-dark text-white px-5 py-2.5 rounded-xl text-sm font-bold transition">
                + Tambah Menu Baru
            </a>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-2xl border border-border p-4 flex flex-col sm:flex-row gap-3">
            <input type="text" x-model="search" @keydown.enter="loadMenus()" placeholder="Cari nama menu..."
                   class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <select x-model="category" @change="loadMenus()" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
                <option value="semua">Semua Kategori</option>
                <template x-for="cat in categories" :key="cat.id">
                    <option :value="cat.slug" x-text="cat.name"></option>
                </template>
            </select>
            <button type="button" @click="loadMenus()" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
        </div>

        <template x-if="loading">
            <div class="bg-white rounded-2xl border border-border p-8 text-center text-sm text-text-secondary">Memuat daftar menu...</div>
        </template>

        <div x-show="!loading" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
            <template x-for="menu in menus" :key="menu.id">
                <div class="bg-white rounded-2xl border border-border overflow-hidden shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="h-44 bg-gray-100 relative">
                            <img :src="menu.image" :alt="menu.name" class="w-full h-full object-cover">
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-bold"
                                  :class="menu.availability_status ? 'bg-emerald-500 text-white' : 'bg-gray-700 text-white'"
                                  x-text="menu.availability_status ? 'Tersedia' : 'Habis'"></span>
                        </div>
                        <div class="p-4 space-y-1">
                            <span class="text-[11px] font-bold uppercase text-hubbite" x-text="menu.category?.name || 'Menu'"></span>
                            <h3 class="font-bold text-gray-900" x-text="menu.name"></h3>
                            <p class="text-xs text-gray-500 line-clamp-2" x-text="menu.description || '-'"></p>
                            <div class="pt-2 flex items-center justify-between">
                                <span class="text-base font-black text-gray-900" x-text="HubBiteApi.formatRupiah(menu.price)"></span>
                                <span class="text-xs text-gray-500" x-text="'Stok: ' + menu.stock"></span>
                            </div>
                        </div>
                    </div>
                    <div class="p-4 pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                        <button type="button" @click="toggleMenu(menu)"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold border border-gray-200 hover:bg-gray-50"
                                x-text="menu.availability_status ? 'Nonaktifkan' : 'Aktifkan'"></button>
                        <div class="flex items-center gap-2">
                            <a :href="`/seller/menus/${menu.id}/edit`" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit</a>
                            <button type="button" @click="deleteMenu(menu)" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                        </div>
                    </div>
                </div>
            </template>
            <div x-show="menus.length === 0" class="col-span-full bg-white rounded-2xl border border-border p-8 text-center text-sm text-text-secondary">
                Belum ada menu ditemukan.
            </div>
        </div>
    </div>
</x-seller-layout>
