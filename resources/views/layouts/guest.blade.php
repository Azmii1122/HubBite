<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="api-key" content="{{ config('services.hubbite.api_key') }}">

        <title>{{ $title ?? config('app.name', 'HubBite') }}</title>

        <!-- Fonts & Icons -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="font-sans antialiased bg-white text-gray-900">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Left Brand Panel -->
            <aside class="hidden lg:flex lg:col-span-5 flex-col justify-between bg-gradient-to-br from-orange-500 via-brand-500 to-amber-500 text-white p-10 xl:p-14">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3 font-extrabold text-xl text-white">
                        <span class="w-10 h-10 rounded-xl bg-white text-brand-600 flex items-center justify-center text-sm font-black">HB</span>
                        <span>HubBite</span>
                    </a>
                </div>

                <div class="space-y-6 max-w-md">
                    <span class="inline-block bg-white/20 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">
                        Kuliner Kampus Terdekat
                    </span>
                    <h1 class="text-4xl font-black tracking-tight leading-tight">
                        Pesan makanan favorit kampus tanpa antre.
                    </h1>
                    <p class="text-sm text-orange-50 leading-relaxed">
                        Temukan ratusan menu dari kantin dan warung sekitar kampus, pantau status pesanan secara real-time, dan nikmati pengiriman cepat ke area kampus.
                    </p>

                    <div class="pt-4 space-y-3 text-sm text-orange-50">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-store text-xs"></i>
                            </span>
                            <span>Pilihan warung & gerai kampus terverifikasi</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-bolt text-xs"></i>
                            </span>
                            <span>Checkout cepat dengan QRIS, Transfer, atau Tunai</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-receipt text-xs"></i>
                            </span>
                            <span>Pantau proses dapur hingga pesanan siap disajikan</span>
                        </div>
                    </div>
                </div>

                <div class="text-xs text-orange-100">
                    &copy; {{ date('Y') }} HubBite. Kuliner Kampus Terdekat.
                </div>
            </aside>

            <!-- Right Form Surface -->
            <div class="lg:col-span-7 flex flex-col min-h-screen bg-white">
                <header class="flex items-center justify-between px-6 sm:px-10 py-5 border-b border-gray-100">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 font-extrabold text-lg text-brand-500 lg:invisible">
                        <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm">HB</span>
                        <span>HubBite</span>
                    </a>

                    <a href="{{ route('home') }}"
                       class="inline-flex items-center gap-2 text-xs font-bold text-gray-600 hover:text-brand-600 transition">
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Kembali ke Beranda</span>
                    </a>
                </header>

                <main class="flex-1 flex items-center justify-center px-6 sm:px-10 py-10">
                    <div class="w-full max-w-md">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        <!-- Toast Notification -->
        <div class="fixed top-4 right-4 z-[60] space-y-2" x-data>
            <template x-for="toast in $store.toast.items" :key="toast.id">
                <div class="flex items-center gap-2 px-4 py-3 rounded-xl shadow-lg text-white text-xs font-bold"
                     :class="toast.type === 'error' ? 'bg-red-600' : 'bg-gray-900'">
                    <span x-text="toast.message"></span>
                </div>
            </template>
        </div>
    </body>
</html>
