<x-seller-layout>
    <x-slot name="title">Ulasan &amp; Rating - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 space-y-6"
         x-data="{
            reviews: [],
            summary: { average_rating: 0, total_reviews: 0, star_counts: {} },
            meta: {},
            rating: 'all',
            search: '',
            loading: true,
            async init() {
                await this.loadReviews();
            },
            async loadReviews(page = 1) {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/seller/reviews', {
                        rating: this.rating,
                        search: this.search,
                        page,
                    });
                    this.reviews = res.data || [];
                    this.meta = res.meta || {};
                    this.summary = res.meta?.summary || { average_rating: 0, total_reviews: 0 };
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <div>
            <h1 class="text-2xl font-bold text-text-primary">Reviews &amp; Ratings</h1>
            <p class="text-sm text-text-secondary">Lihat feedback pelanggan untuk meningkatkan kualitas menu dan layanan warungmu.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Rating Rata-rata</p>
                <p class="text-3xl font-black text-amber-500 mt-1" x-text="'★ ' + Number(summary.average_rating || 0).toFixed(1)"></p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-border">
                <p class="text-xs font-semibold text-text-secondary">Total Ulasan Masuk</p>
                <p class="text-3xl font-black text-text-primary mt-1" x-text="summary.total_reviews || 0"></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-border p-4 flex flex-col sm:flex-row gap-3">
            <input type="text" x-model="search" @keydown.enter="loadReviews(1)" placeholder="Cari komentar atau nama pembeli..."
                   class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <select x-model="rating" @change="loadReviews(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
                <option value="all">Semua Rating</option>
                <option value="5">★ 5 Bintang</option>
                <option value="4">★ 4 Bintang</option>
                <option value="3">★ 3 Bintang</option>
                <option value="2">★ 2 Bintang</option>
                <option value="1">★ 1 Bintang</option>
            </select>
            <button type="button" @click="loadReviews(1)" class="bg-hubbite text-white px-5 py-2 rounded-xl text-sm font-bold">Filter</button>
        </div>

        <div class="space-y-3">
            <template x-for="rev in reviews" :key="rev.id">
                <div class="bg-white rounded-2xl border border-border p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-bold text-gray-900" x-text="rev.buyer?.username || 'Pelanggan'"></p>
                            <p class="text-xs text-gray-400" x-text="HubBiteApi.formatDate(rev.created_at)"></p>
                        </div>
                        <span class="text-amber-400 font-bold text-sm" x-text="'★'.repeat(rev.rating)"></span>
                    </div>
                    <p class="text-sm text-gray-700" x-text="rev.comment || '(Tanpa komentar)'"></p>
                </div>
            </template>
            <div x-show="!loading && reviews.length === 0" class="bg-white rounded-2xl border border-border p-8 text-center text-sm text-gray-400">
                Belum ada ulasan ditemukan.
            </div>
        </div>
    </div>
</x-seller-layout>
