@extends('layouts.admin')

@section('title', 'Detail Toko - ' . $store->store_name)

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Back Link & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.stores.index') }}"
                   class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-orange-600 transition mb-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>Kembali ke Moderasi Seller</span>
                </a>
                <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Detail Informasi Toko</h1>
                <p class="text-sm text-gray-500 mt-0.5">Informasi lengkap seller, pemilik akun, status operasional, dan katalog menu milik toko.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.stores.edit', $store) }}"
                   class="px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-sm transition">
                    Edit Toko
                </a>
                <form method="POST"
                      action="{{ route('admin.stores.destroy', $store) }}"
                      onsubmit="return confirm('Yakin ingin menghapus toko {{ addslashes($store->store_name) }} beserta seluruh data terkaitnya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-sm font-bold transition">
                        Hapus Toko
                    </button>
                </form>
            </div>
        </div>

        <!-- Hero Banner Card -->
        <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
            <div class="relative h-48 bg-gray-900 overflow-hidden">
                <img src="{{ $store->banner_image }}" alt="Banner {{ $store->store_name }}" class="w-full h-full object-cover opacity-80">
                <div class="absolute inset-0 bg-gradient-to-t from-gray-950/80 via-gray-900/30 to-transparent"></div>
                <div class="absolute bottom-5 left-6 right-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <img src="{{ $store->image }}" alt="{{ $store->store_name }}"
                             class="w-16 h-16 rounded-2xl object-cover border-2 border-white shadow-md bg-white shrink-0">
                        <div class="text-white">
                            <span class="text-xs font-bold uppercase tracking-wider text-orange-200">ID Toko #{{ $store->id }} &bull; /{{ $store->slug }}</span>
                            <h2 class="text-xl sm:text-2xl font-extrabold leading-tight">{{ $store->store_name }}</h2>
                            <p class="text-xs text-gray-200 mt-0.5">{{ $store->category }} &bull; {{ $store->campus_hub }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $store->store_status === 'open' ? 'bg-emerald-500 text-white' : 'bg-red-500 text-white' }}">
                            {{ $store->store_status === 'open' ? 'Buka' : 'Tutup' }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $store->is_live ? 'bg-blue-500 text-white' : 'bg-gray-600 text-white' }}">
                            {{ $store->is_live ? 'Go Live' : 'Offline' }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold uppercase {{ $store->is_verified ? 'bg-white text-purple-700' : 'bg-amber-400 text-gray-900' }}">
                            {{ $store->is_verified ? 'Terverifikasi' : 'Belum Verifikasi' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Stats Strip -->
            <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 border-b border-gray-100 bg-gray-50/50">
                <div class="p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Menu</span>
                    <p class="text-xl font-extrabold text-gray-900 mt-1">{{ $store->menus_count }}</p>
                    <p class="text-xs text-emerald-600 font-semibold mt-0.5">{{ $activeMenusCount }} menu tersedia</p>
                </div>
                <div class="p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Pesanan</span>
                    <p class="text-xl font-extrabold text-gray-900 mt-1">{{ $store->orders_count }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $completedOrdersCount }} pesanan selesai</p>
                </div>
                <div class="p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Rating &amp; Ulasan</span>
                    <p class="text-xl font-extrabold text-amber-600 mt-1">★ {{ number_format((float) $store->rating, 1) }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $store->reviews_count }} ulasan tercatat</p>
                </div>
                <div class="p-5">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Saldo Dompet</span>
                    <p class="text-xl font-extrabold text-gray-900 mt-1">Rp {{ number_format((float) $store->wallet_balance, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">Terdaftar {{ $store->created_at?->format('d M Y') }}</p>
                </div>
            </div>

            <!-- Owner & Store Details -->
            <div class="p-6 sm:p-8 space-y-8">
                <!-- Informasi Pemilik -->
                <div>
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-800 mb-3">Informasi Pemilik Akun</h3>
                    @if($store->user)
                        <div class="p-5 rounded-2xl bg-orange-50/50 border border-orange-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-orange-500 text-white flex items-center justify-center font-extrabold text-base shrink-0">
                                    {{ strtoupper(substr($store->user->username, 0, 2)) }}
                                </div>
                                <div>
                                    <p class="text-base font-extrabold text-gray-900">{{ $store->user->username }}</p>
                                    <p class="text-xs text-gray-600">{{ $store->user->email }}</p>
                                    <span class="inline-flex items-center mt-1 px-2.5 py-0.5 rounded-md bg-white border border-orange-200 text-[11px] font-bold uppercase text-orange-700">
                                        ID #{{ $store->user->user_id }} &bull; Role: {{ $store->user->role }}
                                    </span>
                                </div>
                            </div>
                            <a href="{{ route('admin.users.show', $store->user->user_id) }}"
                               class="px-4 py-2 rounded-xl bg-white hover:bg-orange-100 border border-orange-200 text-orange-700 text-xs font-bold transition self-start sm:self-center">
                                Lihat Detail Akun Pemilik
                            </a>
                        </div>
                    @else
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200 text-sm text-gray-500">
                            Toko ini belum dihubungkan dengan akun pemilik (merchant). Klik <strong>Edit Toko</strong> untuk menetapkan pemilik.
                        </div>
                    @endif
                </div>

                <!-- Detail Informasi Toko -->
                <div>
                    <h3 class="text-sm font-extrabold uppercase tracking-wider text-gray-800 mb-3">Rincian Operasional &amp; Lokasi</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Kontak / WhatsApp</span>
                            <p class="text-sm font-bold text-gray-900 mt-1">{{ $store->contact ?: '-' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Jam Operasional</span>
                            <p class="text-sm font-bold text-gray-900 mt-1">{{ $store->opening_time }} &ndash; {{ $store->closing_time }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Tingkat Keramaian</span>
                            <p class="text-sm font-bold text-gray-900 mt-1 uppercase">{{ $store->crowd_status }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Jarak &amp; Estimasi Antar</span>
                            <p class="text-sm font-bold text-gray-900 mt-1">{{ $store->distance }} &bull; {{ $store->delivery_time }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Layanan Delivery</span>
                            <p class="text-sm font-bold mt-1 {{ $store->allow_delivery ? 'text-emerald-600' : 'text-gray-500' }}">
                                {{ $store->allow_delivery ? 'Tersedia' : 'Tidak Aktif' }}
                            </p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Status Populer</span>
                            <p class="text-sm font-bold mt-1 {{ $store->is_popular ? 'text-orange-600' : 'text-gray-500' }}">
                                {{ $store->is_popular ? 'Warung Populer' : 'Standar' }}
                            </p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100 sm:col-span-2 lg:col-span-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Alamat Lengkap</span>
                            <p class="text-sm font-semibold text-gray-900 mt-1">{{ $store->address ?: 'Belum diisi' }}</p>
                        </div>

                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-100 sm:col-span-2 lg:col-span-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Deskripsi Toko</span>
                            <p class="text-sm text-gray-700 mt-1 leading-relaxed">{{ $store->description ?: 'Belum ada deskripsi toko.' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Menu Milik Toko -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-gray-900">Daftar Menu Toko ({{ $store->menus->count() }})</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Kelola seluruh menu toko ini melalui halaman Moderasi Menu.</p>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.menus.index', ['store_id' => $store->id]) }}"
                       class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition">
                        Buka di Moderasi Menu
                    </a>
                    <a href="{{ route('admin.menus.create', ['store_id' => $store->id]) }}"
                       class="px-4 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold transition">
                        + Tambah Menu
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Menu</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Harga</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Stok &amp; Status</th>
                            <th class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($store->menus as $menu)
                            <tr class="hover:bg-orange-50/20">
                                <td class="px-6 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $menu->image_url }}" alt="{{ $menu->name }}" class="w-10 h-10 rounded-lg object-cover bg-gray-100 shrink-0">
                                        <span class="text-sm font-bold text-gray-900">{{ $menu->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 text-xs text-gray-600">{{ $menu->category?->name ?? 'Umum' }}</td>
                                <td class="px-6 py-3.5 text-sm font-bold text-gray-900">{{ $menu->formatted_price }}</td>
                                <td class="px-6 py-3.5 text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-bold {{ $menu->availability_status && $menu->stock > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $menu->availability_status && $menu->stock > 0 ? 'Tersedia' : 'Habis / Nonaktif' }} ({{ $menu->stock }})
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-center">
                                    <a href="{{ route('admin.menus.edit', $menu) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-bold transition">
                                        Edit Menu
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-400">
                                    Toko ini belum memiliki menu terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
