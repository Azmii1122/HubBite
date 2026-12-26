@extends('layouts.admin')

@section('title', 'Moderasi Seluruh Menu')

@section('content')
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-600 text-xs font-bold mb-2">
                <span>Moderasi Katalog Global</span>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Moderasi Seluruh Menu</h1>
            <p class="text-sm text-gray-500 mt-1">Lihat dan kelola seluruh menu dari semua warung terdaftar: tambah, edit, toggle ketersediaan, filter per warung/kategori, maupun hapus menu.</p>
        </div>

        <a href="{{ route('admin.menus.create', $selectedStoreId ? ['store_id' => $selectedStoreId] : []) }}"
           class="inline-flex items-center justify-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm shadow-orange-500/20 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Menu Baru</span>
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <a href="{{ route('admin.menus.index', ['availability' => 'semua', 'store_id' => $selectedStoreId, 'category' => $selectedCategory, 'search' => $searchQuery]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedAvailability === 'semua' ? 'border-orange-500 ring-2 ring-orange-500/10' : 'border-gray-200 hover:border-orange-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Menu</span>
                <span class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center font-bold text-sm">All</span>
            </div>
            <p class="text-2xl font-extrabold text-gray-900 mt-3">{{ $summaryCounts['total'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Seluruh menu semua warung</p>
        </a>

        <a href="{{ route('admin.menus.index', ['availability' => 'available', 'store_id' => $selectedStoreId, 'category' => $selectedCategory, 'search' => $searchQuery]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedAvailability === 'available' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-gray-200 hover:border-emerald-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Menu Tersedia</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">ON</span>
            </div>
            <p class="text-2xl font-extrabold text-emerald-600 mt-3">{{ $summaryCounts['available'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Aktif &amp; stok tersedia</p>
        </a>

        <a href="{{ route('admin.menus.index', ['availability' => 'unavailable', 'store_id' => $selectedStoreId, 'category' => $selectedCategory, 'search' => $searchQuery]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedAvailability === 'unavailable' ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-gray-200 hover:border-rose-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Habis / Nonaktif</span>
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm">OFF</span>
            </div>
            <p class="text-2xl font-extrabold text-rose-600 mt-3">{{ $summaryCounts['unavailable'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Nonaktif atau stok 0</p>
        </a>

        <a href="{{ route('admin.stores.index') }}"
           class="bg-white rounded-2xl p-5 border border-gray-200 hover:border-orange-300 shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Warung Terdaftar</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">ST</span>
            </div>
            <p class="text-2xl font-extrabold text-gray-900 mt-3">{{ $summaryCounts['stores'] ?? 0 }}</p>
            <p class="text-xs text-blue-600 font-semibold mt-1">Lihat moderasi seller &rarr;</p>
        </a>
    </div>

    <!-- Search & Filters Toolbar -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-5 shadow-sm space-y-4">
        <form method="GET" action="{{ route('admin.menus.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
            <input type="hidden" name="category" value="{{ $selectedCategory }}">

            <div class="relative flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $searchQuery }}"
                       placeholder="Cari nama menu, deskripsi, atau nama warung..."
                       class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:border-orange-500 focus:outline-none transition">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="store_id"
                        onchange="this.form.submit()"
                        class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-700 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    <option value="">Semua Warung ({{ $summaryCounts['stores'] ?? 0 }})</option>
                    @foreach($stores as $st)
                        <option value="{{ $st->id }}" {{ (string) $selectedStoreId === (string) $st->id ? 'selected' : '' }}>
                            {{ $st->store_name }}
                        </option>
                    @endforeach
                </select>

                <select name="availability"
                        onchange="this.form.submit()"
                        class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-700 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    <option value="semua" {{ $selectedAvailability === 'semua' ? 'selected' : '' }}>Semua Ketersediaan</option>
                    <option value="available" {{ $selectedAvailability === 'available' ? 'selected' : '' }}>Tersedia</option>
                    <option value="unavailable" {{ $selectedAvailability === 'unavailable' ? 'selected' : '' }}>Habis / Nonaktif</option>
                </select>

                <button type="submit"
                        class="px-5 py-2.5 bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold rounded-xl transition">
                    Cari
                </button>

                @if($searchQuery !== '' || $selectedCategory !== 'semua' || $selectedStoreId !== null || $selectedAvailability !== 'semua')
                    <a href="{{ route('admin.menus.index') }}"
                       class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-semibold rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Category Pills (Matching Seller Menu Management) -->
        <div class="flex items-center gap-2 overflow-x-auto pt-2 border-t border-gray-100">
            <a href="{{ route('admin.menus.index', ['category' => 'semua', 'store_id' => $selectedStoreId, 'availability' => $selectedAvailability, 'search' => $searchQuery]) }}"
               class="px-4 py-2 rounded-full text-xs font-bold transition shrink-0 {{ $selectedCategory === 'semua' ? 'bg-orange-500 text-white shadow-sm' : 'bg-gray-50 text-gray-600 border border-gray-200 hover:border-orange-400 hover:text-orange-600' }}">
                Semua Menu ({{ $categoryCounts['semua'] ?? 0 }})
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('admin.menus.index', ['category' => $cat->slug, 'store_id' => $selectedStoreId, 'availability' => $selectedAvailability, 'search' => $searchQuery]) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold transition shrink-0 {{ $selectedCategory === $cat->slug ? 'bg-orange-500 text-white shadow-sm' : 'bg-gray-50 text-gray-600 border border-gray-200 hover:border-orange-400 hover:text-orange-600' }}">
                    {{ $cat->name }} ({{ $categoryCounts[$cat->slug] ?? 0 }})
                </a>
            @endforeach
        </div>
    </div>

    <!-- Menu Cards Grid (Matching Seller Menu Management + Store Identity) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($menus as $menu)
            <div class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div class="relative h-48 bg-gray-100 overflow-hidden">
                    <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="w-full h-full object-cover">

                    @if($menu->store)
                        <a href="{{ route('admin.stores.show', $menu->store) }}"
                           class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-sm text-gray-900 text-[11px] font-extrabold shadow-sm hover:bg-orange-50 hover:text-orange-600 transition max-w-[85%] truncate">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 shrink-0"></span>
                            <span class="truncate">{{ $menu->store->store_name }}</span>
                        </a>
                    @endif

                    @if(!$menu->availability_status || $menu->stock <= 0)
                        <div class="absolute inset-0 bg-black/45 flex items-center justify-center">
                            <span class="px-4 py-1.5 bg-rose-600 text-white font-extrabold text-xs uppercase tracking-wider rounded-md shadow-md">
                                STOK HABIS
                            </span>
                        </div>
                    @endif
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-orange-600 uppercase">{{ $menu->category?->name ?? 'Umum' }}</span>
                            @if($menu->is_bestseller)
                                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold">Bestseller</span>
                            @endif
                        </div>

                        <h3 class="font-extrabold text-gray-900 text-base mt-1 line-clamp-1">{{ $menu->name }}</h3>
                        <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $menu->description ?: 'Tanpa deskripsi menu.' }}</p>

                        <div class="mt-3 flex items-center justify-between">
                            <div>
                                <span class="text-base font-extrabold text-gray-900">{{ $menu->formatted_price }}</span>
                                @if($menu->discount_price !== null)
                                    <span class="block text-[11px] text-emerald-600 font-bold">
                                        Promo: Rp {{ number_format((float) $menu->discount_price, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs font-bold {{ $menu->stock > 0 ? 'text-gray-600' : 'text-red-600' }}">
                                Stok: {{ $menu->stock }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                        <form method="POST" action="{{ route('admin.menus.toggle', $menu) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $menu->availability_status ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' : 'bg-gray-100 hover:bg-gray-200 text-gray-600' }}">
                                {{ $menu->availability_status ? 'Tersedia' : 'Nonaktif' }}
                            </button>
                        </form>

                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('admin.menus.edit', $menu) }}"
                               class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-bold transition">
                                Edit
                            </a>
                            <button type="button"
                                    onclick="openDeleteMenuModal(@js($menu->name), @js($menu->store?->store_name ?? '-'), @js(route('admin.menus.destroy', $menu)))"
                                    class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-gray-200 p-12 text-center shadow-sm">
                <div class="max-w-sm mx-auto">
                    <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto mb-3 font-extrabold">
                        !
                    </div>
                    <p class="text-sm font-bold text-gray-800">Tidak ada menu ditemukan</p>
                    <p class="text-xs text-gray-400 mt-1">Klik <strong>Tambah Menu Baru</strong> atau ubah filter pencarian/warung/kategori.</p>
                </div>
            </div>
        @endforelse
    </div>

    @if($menus->hasPages())
        <div class="mt-6 bg-white rounded-2xl border border-gray-200 px-6 py-4 shadow-sm">
            {{ $menus->links() }}
        </div>
    @endif

    <!-- Modal Konfirmasi Hapus Menu -->
    <div id="deleteMenuModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center font-extrabold text-lg mb-4">
                !
            </div>
            <h3 class="text-lg font-extrabold text-gray-900">Hapus Menu?</h3>
            <p class="text-sm text-gray-500 mt-1">
                Menu <span id="deleteMenuLabel" class="font-bold text-gray-900"></span> akan dihapus dari katalog warung.
            </p>

            <form id="deleteMenuForm" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button"
                        onclick="closeDeleteMenuModal()"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold shadow-sm transition">
                    Ya, Hapus Menu
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDeleteMenuModal(menuName, storeName, actionUrl) {
            document.getElementById('deleteMenuLabel').textContent = menuName + ' (' + storeName + ')';
            document.getElementById('deleteMenuForm').setAttribute('action', actionUrl);
            const modal = document.getElementById('deleteMenuModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteMenuModal() {
            const modal = document.getElementById('deleteMenuModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endsection
