import Alpine from 'alpinejs';
import HubBiteApi from './api';

window.Alpine = Alpine;
window.HubBiteApi = HubBiteApi;

document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        items: [],
        push(message, type = 'info') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => {
                this.items = this.items.filter((item) => item.id !== id);
            }, 3500);
        },
        success(message) {
            this.push(message, 'success');
        },
        error(message) {
            this.push(message, 'error');
        },
        warning(message) {
            this.push(message, 'warning');
        },
        info(message) {
            this.push(message, 'info');
        },
    });

    Alpine.store('auth', {
        user: HubBiteApi.user(),
        token: HubBiteApi.token(),
        ready: false,
        loadingGoLive: false,

        get isAuthenticated() {
            return Boolean(this.token && this.user);
        },

        get isAdmin() {
            return String(this.user?.role || '').toLowerCase() === 'admin';
        },

        get isMerchant() {
            return String(this.user?.role || '').toLowerCase() === 'merchant';
        },

        get isBuyer() {
            return String(this.user?.role || '').toLowerCase() === 'buyer';
        },

        get initials() {
            const name = this.user?.username || 'HB';

            return name.substring(0, 2).toUpperCase();
        },

        async init() {
            window.addEventListener('hubbite:auth-changed', (event) => {
                this.user = event.detail?.user ?? HubBiteApi.user();
                this.token = HubBiteApi.token();
            });

            if (this.token) {
                try {
                    const res = await HubBiteApi.get('/auth/me', {}, { skipAuthRedirect: true });
                    this.user = res.data;
                    HubBiteApi.updateUser(res.data);
                } catch {
                    HubBiteApi.clearSession();
                    this.user = null;
                    this.token = null;
                }
            }

            this.ready = true;
        },

        async toggleGoLive() {
            this.loadingGoLive = true;
            try {
                const res = await HubBiteApi.patch('/seller/store/go-live');
                if (this.user) {
                    this.user = { ...this.user, store: res.data };
                    HubBiteApi.updateUser(this.user);
                }
                Alpine.store('toast').success(res.message || 'Status Go Live diperbarui.');
                window.dispatchEvent(new CustomEvent('hubbite:store-updated', { detail: res.data }));
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loadingGoLive = false;
            }
        },

        async logout() {
            await HubBiteApi.logout();
        },
    });
});

window.hubbiteCart = function () {
    return {
        cart: JSON.parse(localStorage.getItem('hubbite_cart') || '[]'),
        selectedProduct: null,
        isDetailModalOpen: false,

        saveCart() {
            localStorage.setItem('hubbite_cart', JSON.stringify(this.cart));
        },

        get totalItems() {
            return this.cart.reduce((sum, item) => sum + Number(item.quantity || 1), 0);
        },

        get totalPrice() {
            return this.cart.reduce((sum, item) => sum + Number(item.price || 0) * Number(item.quantity || 1), 0);
        },

        get firstItemName() {
            if (this.cart.length === 0) return 'Subtotal Menu';
            if (this.cart.length === 1) return `${this.cart[0].quantity}x ${this.cart[0].name}`;
            return `${this.cart.length} Menu (${this.totalItems} item)`;
        },

        addToCart(product) {
            if (!HubBiteApi.token()) {
                window.location.href = '/login';
                return;
            }

            const productId = product.id;
            const storeId = product.store_id || product.store?.id || 1;
            const storeName = product.store?.store_name || product.merchant_name || 'Warung HubBite';

            if (this.cart.length > 0 && this.cart[0].store_id && this.cart[0].store_id !== storeId) {
                if (!confirm('Keranjang berisi menu dari warung lain. Kosongkan keranjang dan ganti dengan menu ini?')) {
                    return;
                }
                this.cart = [];
            }

            const existing = this.cart.find((item) => item.id === productId);
            if (existing) {
                existing.quantity += 1;
            } else {
                this.cart.push({
                    id: productId,
                    product_id: productId,
                    menu_id: productId,
                    store_id: storeId,
                    merchant_id: storeId,
                    merchant_name: storeName,
                    name: product.name,
                    price: Number(product.discount_price || product.price || 0),
                    image: product.image || product.image_url || 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&auto=format&fit=crop&q=80',
                    quantity: 1,
                    notes: '',
                });
            }

            this.saveCart();
            if (window.Alpine?.store('toast')) {
                window.Alpine.store('toast').success(`${product.name} ditambahkan ke keranjang.`);
            }
        },

        updateQuantity(productId, delta) {
            const index = this.cart.findIndex((item) => item.id === productId);
            if (index === -1) return;

            this.cart[index].quantity += delta;
            if (this.cart[index].quantity <= 0) {
                this.cart.splice(index, 1);
            }
            this.saveCart();
        },

        clearCart() {
            this.cart = [];
            this.saveCart();
        },

        openProductDetail(product) {
            this.selectedProduct = product;
            this.isDetailModalOpen = true;
        },

        formatRupiah(value) {
            return HubBiteApi.formatRupiah(value);
        },
    };
};

Alpine.start();
