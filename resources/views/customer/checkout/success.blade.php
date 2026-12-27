<x-app-layout>
    <x-slot name="title">Pesanan Berhasil - HubBite</x-slot>

    <div class="max-w-2xl mx-auto px-4 py-12"
         x-data="{
            orderCode: @js($orderCode),
            order: null,
            loading: true,
            async init() {
                const user = await HubBiteApi.requireAuth('buyer');
                if (!user) return;
                try {
                    const res = await HubBiteApi.get(`/customer/checkout/success/${this.orderCode}`);
                    this.order = res.data;
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.loading = false;
                }
            }
         }">
        <template x-if="loading">
            <div class="bg-white rounded-3xl p-8 text-center text-sm text-gray-400">Memuat struk pesanan...</div>
        </template>

        <template x-if="!loading && order">
            <div class="bg-white rounded-3xl border border-gray-100 shadow-lg p-8 space-y-6">
                <div class="text-center space-y-2">
                    <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl font-black">✓</div>
                    <h1 class="text-2xl font-black text-gray-900">Pesanan Berhasil Dibuat!</h1>
                    <p class="text-sm text-gray-500" x-text="`Kode Pesanan: ${order.order_code}`"></p>
                </div>

                <div class="bg-gray-50 rounded-2xl p-4 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Warung</span><span class="font-bold" x-text="order.store?.store_name || '-'"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Pemesan</span><span class="font-bold" x-text="order.customer_name"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Alamat</span><span class="font-bold" x-text="order.delivery_address"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Metode Bayar</span><span class="font-bold uppercase" x-text="order.payment_method"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Status Bayar</span><span class="font-bold uppercase text-emerald-600" x-text="order.payment_status"></span></div>
                    <div class="flex justify-between pt-2 border-t border-gray-200 text-base font-black">
                        <span>Total</span>
                        <span class="text-brand-600" x-text="HubBiteApi.formatRupiah(order.total)"></span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('customer.orders.index') }}" class="flex-1 text-center bg-brand-500 hover:bg-brand-600 text-white py-3 rounded-xl text-sm font-extrabold">
                        Lihat Riwayat Pesanan
                    </a>
                    <a href="{{ route('customer.dashboard') }}" class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-gray-800 py-3 rounded-xl text-sm font-bold">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </template>
    </div>
</x-app-layout>
