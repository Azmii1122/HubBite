<x-seller-layout>
    <x-slot name="title">Detail Pesanan - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 max-w-3xl space-y-6"
         x-data="{
            orderId: @js($orderId),
            order: null,
            loading: true,
            async init() {
                await this.load();
            },
            async load() {
                this.loading = true;
                try {
                    const res = await HubBiteApi.get(`/seller/orders/${this.orderId}`);
                    this.order = res.data;
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            },
            async updateStatus(status) {
                try {
                    const res = await HubBiteApi.patch(`/seller/orders/${this.orderId}/status`, { status });
                    this.order = res.data;
                    Alpine.store('toast').success(res.message);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            },
            async declineOrder() {
                const reason = prompt('Alasan penolakan / pembatalan pesanan:') || '';
                try {
                    const res = await HubBiteApi.del(`/seller/orders/${this.orderId}`, { decline_reason: reason || null });
                    this.order = res.data;
                    Alpine.store('toast').success(res.message);
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                }
            }
         }">
        <a href="{{ route('seller.orders.index') }}" class="text-sm font-bold text-gray-500 hover:text-gray-800">← Kembali ke Daftar Pesanan</a>

        <template x-if="loading">
            <div class="bg-white rounded-2xl border border-border p-8 text-center text-sm text-text-secondary">Memuat detail pesanan...</div>
        </template>

        <template x-if="!loading && order">
            <div class="bg-white rounded-2xl border border-border p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-extrabold text-gray-900" x-text="order.order_number"></h1>
                        <p class="text-xs text-gray-400" x-text="`${order.order_code} • ${HubBiteApi.formatDate(order.created_at)}`"></p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold border"
                          :class="HubBiteApi.statusMeta(order.order_status).cls"
                          x-text="HubBiteApi.statusMeta(order.order_status).label"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm bg-gray-50 rounded-xl p-4">
                    <div><span class="text-gray-500 block text-xs">Pelanggan</span><span class="font-bold" x-text="order.customer_name"></span></div>
                    <div><span class="text-gray-500 block text-xs">Alamat / Lokasi</span><span class="font-bold" x-text="order.delivery_address || order.customer_location || '-'"></span></div>
                    <div><span class="text-gray-500 block text-xs">Pembayaran</span><span class="font-bold uppercase" x-text="`${order.payment_method} (${order.payment_status})`"></span></div>
                    <div><span class="text-gray-500 block text-xs">Catatan</span><span class="font-bold" x-text="order.special_notes || '-'"></span></div>
                </div>

                <div class="space-y-2">
                    <h2 class="text-sm font-bold text-gray-800">Item Pesanan</h2>
                    <template x-for="item in (order.items || [])" :key="item.id">
                        <div class="flex justify-between text-sm py-1.5 border-b border-gray-100">
                            <span x-text="`${item.quantity}x ${item.menu_name}`"></span>
                            <span class="font-bold" x-text="HubBiteApi.formatRupiah(item.subtotal)"></span>
                        </div>
                    </template>
                    <div class="flex justify-between text-base font-black pt-2">
                        <span>Total</span>
                        <span class="text-hubbite" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button type="button" x-show="order.order_status === 'new'" @click="updateStatus('cooking')" class="px-4 py-2 rounded-xl bg-hubbite text-white text-xs font-bold">Terima &amp; Masak</button>
                    <button type="button" x-show="order.order_status === 'cooking'" @click="updateStatus('ready')" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">Tandai Siap</button>
                    <button type="button" x-show="order.order_status === 'ready'" @click="updateStatus('completed')" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Selesaikan Pesanan</button>
                    <button type="button" x-show="['new', 'cooking'].includes(order.order_status)" @click="declineOrder()" class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-xs font-bold">Tolak / Batalkan</button>
                </div>
            </div>
        </template>
    </div>
</x-seller-layout>
