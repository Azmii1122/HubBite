<x-app-layout>
    <x-slot name="title">Detail Warung - HubBite</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-28 space-y-8"
         x-data="{
            slug: @js($slug),
            warung: null,
            menus: [],
            otherWarungs: [],
            loading: true,
            async init() {
                const user = await HubBiteApi.requireAuth('buyer');
                if (!user) return;
                try {
                    const res = await HubBiteApi.get(`/customer/warung/${this.slug}`);
                    this.warung = res.data.warung;
                    this.menus = res.data.menus || [];
                    this.otherWarungs = res.data.other_warungs || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <a href="{{ route('customer.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-brand-600">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
        </a>

        <template x-if="loading">
            <div class="bg-white rounded-3xl h-72 border border-gray-100 animate-pulse"></div>
        </template>

        <template x-if="!loading && warung">
            <div class="space-y-8">
                <!-- Banner Warung -->
                <div class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm">
                    <div class="h-56 sm:h-64 bg-gray-200 relative">
                        <img :src="warung.banner_image || warung.image" :alt="warung.store_name" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                        <div class="absolute bottom-5 left-6 right-6 text-white flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                                          :class="warung.store_status === 'open' ? 'bg-emerald-500' : 'bg-gray-600'"
                                          x-text="warung.store_status === 'open' ? 'Buka' : 'Tutup'"></span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/20 backdrop-blur"
                                          x-text="`${warung.opening_time || '08:00'} - ${warung.closing_time || '21:00'} WIB`"></span>
                                </div>
                                <h1 class="text-2xl sm:text-3xl font-black" x-text="warung.store_name"></h1>
                                <p class="text-xs text-gray-200 mt-1" x-text="warung.description || warung.address"></p>
                            </div>
                            <div class="bg-white/95 text-gray-900 rounded-2xl px-4 py-2.5 text-center shrink-0">
                                <p class="text-lg font-black text-amber-500" x-text="'★ ' + (warung.rating ?? '0.0')"></p>
                                <p class="text-[11px] text-gray-500" x-text="(warung.rating_count || 0) + ' ulasan'"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daftar Menu -->
                <section class="space-y-4">
                    <h2 class="text-xl font-extrabold text-gray-900">Daftar Menu</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <template x-for="menu in menus" :key="menu.id">
                            <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        <span class="text-[10px] font-bold uppercase text-brand-600" x-text="menu.category?.name || 'Menu'"></span>
                                        <h3 class="font-bold text-gray-900 text-base truncate" x-text="menu.name"></h3>
                                        <p class="text-xs text-gray-400 mt-1 line-clamp-2" x-text="menu.description || 'Menu pilihan warung'"></p>
                                        <p class="text-base font-black text-gray-900 mt-3" x-text="menu.formatted_price || formatRupiah(menu.price)"></p>
                                    </div>
                                    <div class="w-24 h-24 rounded-2xl overflow-hidden bg-gray-100 shrink-0 cursor-pointer"
                                         @click="openProductDetail({ ...menu, store: warung })">
                                        <img :src="menu.image" :alt="menu.name" class="w-full h-full object-cover">
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between">
                                    <span class="text-[11px] text-gray-400" x-text="'Stok: ' + menu.stock"></span>
                                    <button type="button"
                                            @click="addToCart({ ...menu, store_id: warung.id, store: warung })"
                                            class="border border-brand-500 text-brand-600 hover:bg-brand-500 hover:text-white px-5 py-1.5 rounded-xl text-xs font-bold transition">
                                        + TAMBAH
                                    </button>
                                </div>
                            </div>
                        </template>
                        <div x-show="menus.length === 0" class="col-span-full bg-white rounded-2xl p-8 text-center text-sm text-gray-400 border border-gray-100">
                            Warung ini belum memiliki menu aktif.
                        </div>
                    </div>
                </section>

                <!-- Rekomendasi Warung Lain -->
                <section x-show="otherWarungs.length > 0" class="space-y-4">
                    <h2 class="text-lg font-extrabold text-gray-900">Warung Lainnya</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <template x-for="other in otherWarungs" :key="other.id">
                            <a :href="`/customer/warung/${other.slug}`"
                               class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition flex items-center gap-3">
                                <img :src="other.image" :alt="other.store_name" class="w-14 h-14 rounded-xl object-cover shrink-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-gray-900 truncate" x-text="other.store_name"></p>
                                    <p class="text-xs text-amber-500 font-bold" x-text="'★ ' + (other.rating ?? '0.0')"></p>
                                </div>
                            </a>
                        </template>
                    </div>
                </section>
            </div>
        </template>
    </div>
</x-app-layout>
