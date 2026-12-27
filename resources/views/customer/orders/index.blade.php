<x-app-layout>
    <x-slot name="title">Riwayat Pesanan - HubBite</x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 space-y-6"
         x-data="{
            orders: [],
            loading: true,
            reviewModalOpen: false,
            reviewForm: { order_id: null, review_id: null, rating: 5, comment: '' },
            savingReview: false,
            async init() {
                const user = await HubBiteApi.requireAuth('buyer');
                if (!user) return;
                await this.loadOrders();
            },
            async loadOrders() {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get('/customer/orders');
                    this.orders = res.data || [];
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            openReviewModal(order) {
                this.reviewForm = {
                    order_id: order.id,
                    review_id: order.review?.id || null,
                    rating: order.review?.rating || 5,
                    comment: order.review?.comment || '',
                };
                this.reviewModalOpen = true;
            },
            async submitReview() {
                this.savingReview = true;
                try {
                    if (this.reviewForm.review_id) {
                        const res = await HubBiteApi.put(`/customer/reviews/${this.reviewForm.review_id}`, {
                            rating: this.reviewForm.rating,
                            comment: this.reviewForm.comment,
                        });
                        Alpine.store('toast').success(res.message);
                    } else {
                        const res = await HubBiteApi.post(`/customer/orders/${this.reviewForm.order_id}/review`, {
                            rating: this.reviewForm.rating,
                            comment: this.reviewForm.comment,
                        });
                        Alpine.store('toast').success(res.message);
                    }
                    this.reviewModalOpen = false;
                    await this.loadOrders();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.savingReview = false;
                }
            },
            async deleteReview(reviewId) {
                if (!confirm('Hapus ulasan ini?')) return;
                try {
                    const res = await HubBiteApi.del(`/customer/reviews/${reviewId}`);
                    Alpine.store('toast').success(res.message);
                    await this.loadOrders();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async cancelOrder(orderCode) {
                if (!confirm('Batalkan pesanan ini?')) return;
                try {
                    const res = await HubBiteApi.del(`/customer/checkout/${orderCode}`);
                    Alpine.store('toast').success(res.message);
                    await this.loadOrders();
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <div>
            <h1 class="text-2xl font-black text-gray-900">Riwayat Pesanan</h1>
            <p class="text-sm text-gray-500">Pantau status pesananmu dan berikan ulasan setelah pesanan selesai.</p>
        </div>

        <template x-if="loading">
            <div class="bg-white rounded-3xl p-8 text-center text-sm text-gray-400">Memuat riwayat pesanan...</div>
        </template>

        <div x-show="!loading" class="space-y-4">
            <template x-for="order in orders" :key="order.id">
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-gray-400" x-text="`${order.order_code} • ${HubBiteApi.formatDate(order.created_at)}`"></p>
                            <h3 class="text-lg font-extrabold text-gray-900" x-text="order.store?.store_name || 'Warung HubBite'"></h3>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold border"
                              :class="HubBiteApi.statusMeta(order.order_status).cls"
                              x-text="HubBiteApi.statusMeta(order.order_status).label"></span>
                    </div>

                    <div class="bg-gray-50 rounded-2xl p-4 space-y-1.5 text-sm">
                        <template x-for="item in (order.items || [])" :key="item.id">
                            <div class="flex justify-between">
                                <span x-text="`${item.quantity}x ${item.menu_name}`"></span>
                                <span class="font-bold" x-text="HubBiteApi.formatRupiah(item.subtotal)"></span>
                            </div>
                        </template>
                        <div class="pt-2 border-t border-gray-200 flex justify-between font-black">
                            <span>Total</span>
                            <span class="text-brand-600" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                        </div>
                    </div>

                    <!-- Review & Actions -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-gray-500">
                            <span x-show="order.decline_reason" class="text-red-600 font-semibold" x-text="'Alasan: ' + order.decline_reason"></span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" x-show="order.order_status === 'new'"
                                    @click="cancelOrder(order.order_code)"
                                    class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold">
                                Batalkan Pesanan
                            </button>

                            <template x-if="order.order_status === 'completed' && !order.review">
                                <button type="button" @click="openReviewModal(order)"
                                        class="px-4 py-2 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold">
                                    ★ Beri Ulasan
                                </button>
                            </template>

                            <template x-if="order.review">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-amber-500" x-text="'★ '.repeat(order.review.rating)"></span>
                                    <button type="button" @click="openReviewModal(order)"
                                            class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit Ulasan</button>
                                    <button type="button" @click="deleteReview(order.review.id)"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="orders.length === 0" class="bg-white rounded-3xl p-10 text-center text-sm text-gray-400 border border-gray-100">
                Belum ada riwayat pesanan.
            </div>
        </div>

        <!-- Review Modal -->
        <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div @click.outside="reviewModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                <h3 class="text-lg font-extrabold text-gray-900" x-text="reviewForm.review_id ? 'Edit Ulasan' : 'Beri Rating & Ulasan'"></h3>
                <div class="flex items-center gap-2">
                    <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                        <button type="button" @click="reviewForm.rating = star"
                                class="text-2xl transition"
                                :class="star <= reviewForm.rating ? 'text-amber-400' : 'text-gray-300'">★</button>
                    </template>
                </div>
                <textarea x-model="reviewForm.comment" rows="3" placeholder="Bagaimana rasa dan pelayanannya?"
                          class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 text-xs font-bold">Batal</button>
                    <button type="button" @click="submitReview()" :disabled="savingReview"
                            class="px-5 py-2 rounded-xl bg-brand-500 text-white text-xs font-bold">
                        <span x-show="!savingReview">Simpan Ulasan</span>
                        <span x-show="savingReview" x-cloak>Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
