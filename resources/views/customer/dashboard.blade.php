<x-app-layout>
    <x-slot name="title">Beranda Pembeli - HubBite</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 space-y-10"
         x-data="{
            search: new URLSearchParams(window.location.search).get('q') || '',
            merchants: [],
            bestSellers: [],
            loading: true,
            async init() {
                if (window.location.pathname.startsWith('/customer/dashboard')) {
                    const user = await HubBiteApi.requireAuth('buyer');
                    if (!user) return;
                }
                await this.fetchCatalog();
            },
            async fetchCatalog() {
                this.loading = true;
                try {
                    const endpoint = this.$store.auth.isBuyer ? '/customer/dashboard' : '/public/catalog';
                    const res = await HubBiteApi.get(endpoint, { q: this.search });
                    this.merchants = res.data.merchants || [];
                    this.bestSellers = res.data.best_sellers || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <!-- Hero & Search -->
        <div class="rounded-3xl bg-gradient-to-r from-orange-500 via-brand-500 to-amber-500 p-6 sm:p-10 text-white shadow-xl">
            <div class="max-w-2xl space-y-3">
                <span class="inline-block bg-white/20 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">
                    Kuliner Kampus Terdekat
                </span>
                <h1 class="text-3xl sm:text-4xl font-black tracking-tight"
                    x-text="$store.auth.isAuthenticated ? `Mau makan apa hari ini, ${$store.auth.user?.username}?` : 'Mau makan apa hari ini di kampus?'">
                </h1>
                <p class="text-sm text-orange-50">
                    Pesan makanan favorit dari kantin dan warung sekitar kampus dengan cepat.
                </p>

                <form @submit.prevent="fetchCatalog()" class="pt-3 flex items-center gap-2">
                    <input type="text"
                           x-model="search"
                           placeholder="Cari nasi goreng, ayam geprek, kopi, atau nama warung..."
                           class="w-full rounded-2xl px-4 py-3 text-sm text-gray-900 border-0 focus:ring-2 focus:ring-white">
                    <button type="submit" class="bg-gray-900 hover:bg-gray-800 text-white px-6 py-3 rounded-2xl text-sm font-bold shrink-0">
                        Cari
                    </button>
                </form>

                <div x-show="!$store.auth.isAuthenticated" x-cloak class="pt-2 flex flex-wrap items-center gap-3 text-xs text-orange-50">
                    <span>Masuk untuk melihat detail menu, memilih warung, dan mulai memesan.</span>
                    <a href="{{ route('login') }}" class="underline font-bold text-white hover:text-orange-100">
                        Masuk Sekarang →
                    </a>
                </div>
            </div>
        </div>

        <!-- Pilihan Warung / Gerai -->
        <section id="warung-section" class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900">Warung &amp; Gerai Pilihan</h2>
                    <p class="text-xs text-gray-500"
                       x-text="$store.auth.isAuthenticated ? 'Klik gerai untuk melihat seluruh daftar menunya' : 'Login terlebih dahulu untuk membuka detail gerai dan memesan menu'"></p>
                </div>
            </div>

            <template x-if="loading">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <template x-for="i in 4" :key="i">
                        <div class="bg-white rounded-3xl h-64 border border-gray-100 animate-pulse"></div>
                    </template>
                </div>
            </template>

            <div x-show="!loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <template x-for="warung in merchants" :key="warung.id">
                    <a :href="$store.auth.isAuthenticated ? `/customer/warung/${warung.slug}` : '/login'"
                       class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-lg transition-all group flex flex-col justify-between">
                        <div class="relative h-36 bg-gray-100 overflow-hidden">
                            <img :src="warung.image" :alt="warung.store_name" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-bold text-white"
                                  :class="warung.store_status === 'open' ? 'bg-emerald-500' : 'bg-gray-600'"
                                  x-text="warung.store_status === 'open' ? 'Buka' : 'Tutup'"></span>
                            <span class="absolute bottom-2.5 right-2.5 bg-white/95 px-2.5 py-1 rounded-xl text-xs font-bold text-gray-800 shadow-sm"
                                  x-text="'★ ' + (warung.rating ?? '0.0')"></span>
                        </div>
                        <div class="p-4">
                            <h3 class="font-extrabold text-gray-900 group-hover:text-brand-600 truncate" x-text="warung.store_name"></h3>
                            <p class="text-xs text-gray-400 mt-0.5 truncate" x-text="warung.category || 'Kuliner Kampus'"></p>
                            <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                                <span x-text="warung.distance || '-'"></span>
                                <span x-text="warung.delivery_time || '15-20 mnt'"></span>
                            </div>
                        </div>
                    </a>
                </template>
                <div x-show="merchants.length === 0" class="col-span-full bg-white rounded-2xl p-8 text-center text-sm text-gray-400 border border-gray-100">
                    Belum ada warung yang tersedia.
                </div>
            </div>
        </section>

        <!-- Menu Andalan / Best Seller -->
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900">Menu Terlaris Kampus</h2>
                    <p class="text-xs text-gray-500"
                       x-text="$store.auth.isAuthenticated ? 'Langsung tambahkan ke keranjang dan checkout' : 'Klik menu untuk login dan melihat detail lengkapnya'"></p>
                </div>
                <a :href="$store.auth.isAuthenticated ? '{{ route('customer.checkout.index') }}' : '{{ route('login') }}'"
                   class="text-xs font-bold text-brand-600 hover:text-brand-700">
                    <span x-show="$store.auth.isAuthenticated">Buka Keranjang (<span x-text="totalItems"></span>) →</span>
                    <span x-show="!$store.auth.isAuthenticated">Masuk untuk Memesan →</span>
                </a>
            </div>

            <div x-show="!loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="menu in bestSellers" :key="menu.id">
                    <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <span class="text-[10px] font-bold uppercase text-brand-600" x-text="menu.store?.store_name || 'Warung HubBite'"></span>
                                <h3 class="font-bold text-gray-900 text-base truncate" x-text="menu.name"></h3>
                                <p class="text-xs text-gray-400 mt-1 line-clamp-2" x-text="menu.description || 'Menu favorit mahasiswa'"></p>
                                <p class="text-base font-black text-gray-900 mt-3" x-text="menu.formatted_price || formatRupiah(menu.price)"></p>
                            </div>
                            <div class="w-24 h-24 rounded-2xl overflow-hidden bg-gray-100 shrink-0 cursor-pointer"
                                 @click="$store.auth.isAuthenticated ? openProductDetail(menu) : (window.location.href = '/login')">
                                <img :src="menu.image" :alt="menu.name" class="w-full h-full object-cover">
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-50 flex items-center justify-between">
                            <span class="text-[11px] text-gray-400" x-text="'Stok: ' + menu.stock"></span>
                            <button type="button"
                                    @click="$store.auth.isAuthenticated ? addToCart(menu) : (window.location.href = '/login')"
                                    class="border border-brand-500 text-brand-600 hover:bg-brand-500 hover:text-white px-5 py-1.5 rounded-xl text-xs font-bold transition"
                                    x-text="$store.auth.isAuthenticated ? '+ TAMBAH' : 'Lihat & Pesan'">
                            </button>
                        </div>
                    </div>
                </template>
                <div x-show="bestSellers.length === 0" class="col-span-full bg-white rounded-2xl p-8 text-center text-sm text-gray-400 border border-gray-100">
                    Menu tidak ditemukan.
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
