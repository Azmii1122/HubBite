<nav x-data="{ open: false }" class="bg-white border-b border-gray-100 sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a :href="$store.auth.isAuthenticated ? HubBiteApi.homeUrlForRole($store.auth.user?.role) : '{{ route('home') }}'"
                       href="{{ route('home') }}"
                       class="flex items-center gap-2 font-extrabold text-lg text-brand-500">
                        <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm">HB</span>
                        <span>HubBite</span>
                    </a>
                </div>

                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex items-center">
                    <template x-if="$store.auth.isAdmin">
                        <div class="flex items-center space-x-6 h-full">
                            <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                                Manajemen Pengguna
                            </x-nav-link>
                            <x-nav-link :href="route('admin.stores.index')" :active="request()->routeIs('admin.stores.*')">
                                Manajemen Toko
                            </x-nav-link>
                            <x-nav-link :href="route('admin.menus.index')" :active="request()->routeIs('admin.menus.*')">
                                Manajemen Menu
                            </x-nav-link>
                            <x-nav-link :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*')">
                                Semua Pesanan
                            </x-nav-link>
                            <x-nav-link :href="route('admin.vouchers.index')" :active="request()->routeIs('admin.vouchers.*')">
                                Voucher
                            </x-nav-link>
                        </div>
                    </template>

                    <template x-if="$store.auth.isMerchant">
                        <div class="flex items-center space-x-6 h-full">
                            <x-nav-link :href="route('seller.dashboard')" :active="request()->routeIs('seller.dashboard')">
                                Dashboard Seller
                            </x-nav-link>
                            <x-nav-link :href="route('seller.menus.index')" :active="request()->routeIs('seller.menus.*')">
                                Menu Management
                            </x-nav-link>
                            <x-nav-link :href="route('seller.orders.index')" :active="request()->routeIs('seller.orders.*')">
                                Pesanan Masuk
                            </x-nav-link>
                            <x-nav-link :href="route('seller.reviews.index')" :active="request()->routeIs('seller.reviews.*')">
                                Reviews &amp; Ratings
                            </x-nav-link>
                        </div>
                    </template>

                    <template x-if="!$store.auth.isAdmin && !$store.auth.isMerchant">
                        <div class="flex items-center space-x-6 h-full">
                            <x-nav-link :href="route('home')" :active="request()->routeIs('home', 'customer.dashboard')">
                                Beranda
                            </x-nav-link>
                            <x-nav-link :href="route('customer.checkout.index')" :active="request()->routeIs('customer.checkout.*')">
                                Checkout
                            </x-nav-link>
                            <x-nav-link :href="route('customer.orders.index')" :active="request()->routeIs('customer.orders.*')">
                                Riwayat Pesanan
                            </x-nav-link>
                        </div>
                    </template>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-3">
                <template x-if="$store.auth.isAuthenticated">
                    <div class="relative" x-data="{ menuOpen: false }">
                        <button type="button" @click="menuOpen = !menuOpen"
                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-semibold rounded-md text-gray-600 bg-white hover:text-gray-800 focus:outline-none transition">
                            <span x-text="$store.auth.user?.username || 'Akun'"></span>
                            <svg class="ms-1 fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div x-show="menuOpen" x-cloak @click.outside="menuOpen = false"
                             class="absolute right-0 mt-2 w-48 rounded-xl shadow-lg bg-white ring-1 ring-black/5 py-1 z-50">
                            <a href="{{ route('profile.edit') }}"
                               class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 font-medium">
                                Profile
                            </a>
                            <button type="button" @click="$store.auth.logout()"
                                    class="w-full text-left block px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium">
                                Log Out
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="!$store.auth.isAuthenticated">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('login') }}"
                           class="px-4 py-2 rounded-xl text-sm font-bold text-gray-700 hover:text-brand-600 hover:bg-brand-50 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-4 py-2 rounded-xl text-sm font-bold bg-brand-500 hover:bg-brand-600 text-white shadow-sm transition">
                            Daftar
                        </a>
                    </div>
                </template>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home', 'dashboard', 'customer.dashboard')">
                Beranda
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('customer.checkout.index')" :active="request()->routeIs('customer.checkout.*')">
                Checkout
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('customer.orders.index')" :active="request()->routeIs('customer.orders.*')">
                Riwayat Pesanan
            </x-responsive-nav-link>
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <template x-if="$store.auth.isAuthenticated">
                <div>
                    <div class="px-4">
                        <div class="font-medium text-base text-gray-800" x-text="$store.auth.user?.username"></div>
                        <div class="font-medium text-sm text-gray-500" x-text="$store.auth.user?.email"></div>
                    </div>
                    <div class="mt-3 space-y-1">
                        <x-responsive-nav-link :href="route('profile.edit')">Profile</x-responsive-nav-link>
                        <button type="button" @click="$store.auth.logout()"
                                class="w-full text-left ps-3 pe-4 py-2 text-base font-medium text-red-600 hover:bg-red-50">
                            Log Out
                        </button>
                    </div>
                </div>
            </template>

            <template x-if="!$store.auth.isAuthenticated">
                <div class="px-4 py-2 flex flex-col gap-2">
                    <a href="{{ route('login') }}"
                       class="w-full text-center px-4 py-2.5 rounded-xl text-sm font-bold border border-gray-200 text-gray-700 hover:bg-gray-50 transition">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                       class="w-full text-center px-4 py-2.5 rounded-xl text-sm font-bold bg-brand-500 hover:bg-brand-600 text-white transition">
                        Daftar Akun
                    </a>
                </div>
            </template>
        </div>
    </div>
</nav>
