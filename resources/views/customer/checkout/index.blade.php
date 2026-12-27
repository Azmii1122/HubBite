<x-app-layout>
    <x-slot name="title">Checkout - HubBite</x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24"
         x-data="{
            customer_name: '',
            delivery_address: '',
            delivery_type: 'delivery',
            payment_method: 'qris',
            notes: '',
            voucher_code: '',
            appliedVoucher: null,
            discount_amount: 0,
            availableVouchers: [],
            applyingVoucher: false,
            submitting: false,
            confirmingPayment: false,
            pendingOrder: null,
            async init() {
                const user = await HubBiteApi.requireAuth('buyer');
                if (!user) return;
                this.customer_name = user.username || '';
                try {
                    const res = await HubBiteApi.get('/customer/vouchers');
                    this.availableVouchers = res.data || [];
                } catch {}
            },
            get deliveryFee() {
                return this.delivery_type === 'delivery' ? 5000 : 0;
            },
            get grandTotal() {
                return Math.max(0, this.totalPrice - this.discount_amount + this.deliveryFee);
            },
            async applyVoucher(code = null) {
                const targetCode = (code || this.voucher_code || '').trim();
                if (!targetCode) return;
                this.voucher_code = targetCode;
                this.applyingVoucher = true;
                try {
                    const res = await HubBiteApi.post('/customer/checkout/apply-voucher', {
                        voucher_code: targetCode,
                        subtotal: this.totalPrice,
                    });
                    this.appliedVoucher = res.data.voucher;
                    this.discount_amount = Number(res.data.discount_amount || 0);
                    Alpine.store('toast').success(res.message || 'Voucher diterapkan.');
                } catch (err) {
                    this.appliedVoucher = null;
                    this.discount_amount = 0;
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.applyingVoucher = false;
                }
            },
            removeVoucher() {
                this.voucher_code = '';
                this.appliedVoucher = null;
                this.discount_amount = 0;
            },
            async submitCheckout() {
                if (this.cart.length === 0) {
                    Alpine.store('toast').error('Keranjang masih kosong.');
                    return;
                }
                this.submitting = true;
                try {
                    const res = await HubBiteApi.post('/customer/checkout/process', {
                        customer_name: this.customer_name,
                        delivery_address: this.delivery_address,
                        delivery_type: this.delivery_type,
                        delivery_fee: this.deliveryFee,
                        payment_method: this.payment_method,
                        notes: this.notes,
                        voucher_code: this.appliedVoucher?.code || null,
                        items: this.cart.map((item) => ({
                            id: item.id,
                            menu_id: item.menu_id || item.id,
                            store_id: item.store_id,
                            name: item.name,
                            price: item.price,
                            quantity: item.quantity,
                            notes: item.notes || '',
                        })),
                    });

                    this.clearCart();
                    if (this.payment_method === 'qris') {
                        this.pendingOrder = res.data;
                        Alpine.store('toast').success('Pesanan dibuat. Silakan konfirmasi pembayaran QRIS.');
                    } else {
                        Alpine.store('toast').success(res.message || 'Pesanan berhasil dibuat.');
                        window.location.href = `/customer/checkout/success/${res.data.order_code}`;
                    }
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.submitting = false;
                }
            },
            async confirmQrisPayment() {
                if (!this.pendingOrder) return;
                this.confirmingPayment = true;
                try {
                    const res = await HubBiteApi.patch(`/customer/checkout/confirm/${this.pendingOrder.order_code}`);
                    Alpine.store('toast').success(res.message || 'Pembayaran berhasil dikonfirmasi.');
                    window.location.href = `/customer/checkout/success/${this.pendingOrder.order_code}`;
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.confirmingPayment = false;
                }
            }
         }">
        <div class="mb-6">
            <h1 class="text-2xl font-black text-gray-900">Checkout Pesanan</h1>
            <p class="text-sm text-gray-500">Periksa pesanan, gunakan voucher promo, dan selesaikan pembayaran lewat REST API.</p>
        </div>

        <div x-show="cart.length === 0 && !pendingOrder" x-cloak class="bg-white rounded-3xl border border-gray-100 p-10 text-center space-y-4">
            <p class="text-base font-bold text-gray-800">Keranjang belanjamu masih kosong</p>
            <a href="{{ route('customer.dashboard') }}" class="inline-block bg-brand-500 hover:bg-brand-600 text-white px-6 py-3 rounded-xl text-sm font-bold">
                Pilih Menu di Beranda
            </a>
        </div>

        <div x-show="cart.length > 0" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left Form -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Daftar Item -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-gray-900">Ringkasan Keranjang</h2>
                    <div class="divide-y divide-gray-100">
                        <template x-for="item in cart" :key="item.id">
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img :src="item.image" :alt="item.name" class="w-14 h-14 rounded-xl object-cover shrink-0">
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 truncate" x-text="item.name"></p>
                                        <p class="text-xs text-brand-600 font-bold" x-text="formatRupiah(item.price)"></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="updateQuantity(item.id, -1)" class="w-7 h-7 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold text-sm">-</button>
                                    <span class="w-6 text-center text-sm font-bold" x-text="item.quantity"></span>
                                    <button type="button" @click="updateQuantity(item.id, 1)" class="w-7 h-7 rounded-lg bg-brand-500 text-white font-bold text-sm">+</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Data Pengiriman & Pembayaran -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-gray-900">Detail Pemesan &amp; Pengantaran</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Pemesan</label>
                            <input type="text" x-model="customer_name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tipe Layanan</label>
                            <select x-model="delivery_type" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                                <option value="delivery">Antar ke Lokasi Kampus (Rp 5.000)</option>
                                <option value="pickup">Ambil Sendiri / Pickup (Gratis)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Alamat / Lokasi Gedung Kampus</label>
                        <input type="text" x-model="delivery_address" required placeholder="Contoh: Gedung TULT Lt. 3 Ruang 302"
                               class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Metode Pembayaran</label>
                        <select x-model="payment_method" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="hubpay">HubPay</option>
                            <option value="cod">Bayar di Tempat (COD)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Catatan (Opsional)</label>
                        <textarea x-model="notes" rows="2" placeholder="Pedas sedang, tanpa daun bawang..."
                                  class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm"></textarea>
                    </div>
                </div>
            </div>

            <!-- Right Summary & Voucher -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Voucher -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
                    <h2 class="text-base font-extrabold text-gray-900">Voucher Promo</h2>
                    <div class="flex gap-2">
                        <input type="text" x-model="voucher_code" placeholder="Masukkan kode voucher"
                               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm uppercase">
                        <button type="button" @click="applyVoucher()" :disabled="applyingVoucher"
                                class="bg-gray-900 hover:bg-gray-800 text-white px-4 py-2.5 rounded-xl text-xs font-bold">
                            Pakai
                        </button>
                    </div>

                    <div x-show="appliedVoucher" x-cloak class="flex items-center justify-between bg-emerald-50 border border-emerald-200 rounded-xl px-3.5 py-2.5 text-xs">
                        <span class="font-bold text-emerald-800" x-text="`Voucher ${appliedVoucher?.code} (-${formatRupiah(discount_amount)})`"></span>
                        <button type="button" @click="removeVoucher()" class="text-red-600 font-bold">Hapus</button>
                    </div>

                    <div x-show="availableVouchers.length > 0" class="space-y-2">
                        <p class="text-[11px] font-bold text-gray-400 uppercase">Voucher Tersedia</p>
                        <div class="space-y-2 max-h-40 overflow-y-auto">
                            <template x-for="v in availableVouchers" :key="v.id">
                                <button type="button" @click="applyVoucher(v.code)"
                                        class="w-full text-left p-3 rounded-xl border border-orange-100 bg-orange-50/50 hover:bg-orange-50 transition flex items-center justify-between">
                                    <div>
                                        <p class="text-xs font-extrabold text-orange-700" x-text="v.code"></p>
                                        <p class="text-[11px] text-gray-600" x-text="v.name"></p>
                                    </div>
                                    <span class="text-xs font-black text-orange-600" x-text="v.formatted_discount"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Harga -->
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-3">
                    <h2 class="text-base font-extrabold text-gray-900">Ringkasan Pembayaran</h2>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>Subtotal Menu</span>
                        <span class="font-bold" x-text="formatRupiah(totalPrice)"></span>
                    </div>
                    <div class="flex justify-between text-sm text-gray-600">
                        <span>Ongkir</span>
                        <span class="font-bold" x-text="formatRupiah(deliveryFee)"></span>
                    </div>
                    <div x-show="discount_amount > 0" class="flex justify-between text-sm text-emerald-600">
                        <span>Diskon Voucher</span>
                        <span class="font-bold" x-text="'-' + formatRupiah(discount_amount)"></span>
                    </div>
                    <div class="pt-3 border-t border-gray-100 flex justify-between text-base font-black text-gray-900">
                        <span>Total Bayar</span>
                        <span class="text-brand-600" x-text="formatRupiah(grandTotal)"></span>
                    </div>

                    <button type="button" @click="submitCheckout()" :disabled="submitting"
                            class="w-full mt-4 bg-brand-500 hover:bg-brand-600 disabled:opacity-60 text-white py-3.5 rounded-xl text-sm font-extrabold transition shadow-lg shadow-brand-500/20">
                        <span x-show="!submitting">Buat Pesanan Sekarang</span>
                        <span x-show="submitting" x-cloak>Memproses Pesanan...</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- QRIS Payment Confirmation Modal -->
        <div x-show="pendingOrder" x-cloak class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 text-center space-y-4 shadow-2xl">
                <span class="inline-block bg-orange-50 text-orange-600 px-3 py-1 rounded-full text-xs font-bold">Pembayaran QRIS</span>
                <h3 class="text-xl font-black text-gray-900" x-text="pendingOrder?.order_code"></h3>
                <p class="text-2xl font-black text-brand-600" x-text="formatRupiah(pendingOrder?.total)"></p>
                <div class="mx-auto w-48 h-48 rounded-2xl border border-gray-200 p-2 bg-white">
                    <img :src="`https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(pendingOrder?.qris_code || 'HUBBITE-QRIS')}`"
                         alt="QRIS" class="w-full h-full object-contain">
                </div>
                <button type="button" @click="confirmQrisPayment()" :disabled="confirmingPayment"
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-xl text-sm font-extrabold">
                    <span x-show="!confirmingPayment">Saya Sudah Bayar (Konfirmasi)</span>
                    <span x-show="confirmingPayment" x-cloak>Mengonfirmasi...</span>
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
