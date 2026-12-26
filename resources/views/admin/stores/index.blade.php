@extends('layouts.admin')

@section('title', 'Moderasi Seller')

@section('content')
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-600 text-xs font-bold mb-2">
                <span>Moderasi Gerai &amp; Merchant</span>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Moderasi Seluruh Seller</h1>
            <p class="text-sm text-gray-500 mt-1">Pantau seluruh toko yang terdaftar, lihat detail informasi pemilik &amp; operasional, tambah toko manual, edit, atau hapus toko.</p>
        </div>

        <a href="{{ route('admin.stores.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm shadow-orange-500/20 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Toko Manual</span>
        </a>
    </div>

    <!-- Summary Filter Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <a href="{{ route('admin.stores.index', ['status' => 'semua', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'semua' ? 'border-orange-500 ring-2 ring-orange-500/10' : 'border-gray-200 hover:border-orange-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Toko</span>
                <span class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center font-bold text-sm">All</span>
            </div>
            <p class="text-2xl font-extrabold text-gray-900 mt-3">{{ $statusCounts['semua'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Seluruh seller terdaftar</p>
        </a>

        <a href="{{ route('admin.stores.index', ['status' => 'open', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'open' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-gray-200 hover:border-emerald-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Toko Buka</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">OP</span>
            </div>
            <p class="text-2xl font-extrabold text-emerald-600 mt-3">{{ $statusCounts['open'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Status operasional buka</p>
        </a>

        <a href="{{ route('admin.stores.index', ['status' => 'live', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'live' ? 'border-blue-500 ring-2 ring-blue-500/10' : 'border-gray-200 hover:border-blue-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Sedang Go Live</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">LV</span>
            </div>
            <p class="text-2xl font-extrabold text-blue-600 mt-3">{{ $statusCounts['live'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Aktif menerima pesanan</p>
        </a>

        <a href="{{ route('admin.stores.index', ['status' => 'verified', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'verified' ? 'border-purple-500 ring-2 ring-purple-500/10' : 'border-gray-200 hover:border-purple-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Terverifikasi</span>
                <span class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-sm">VR</span>
            </div>
            <p class="text-2xl font-extrabold text-purple-600 mt-3">{{ $statusCounts['verified'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Belum verifikasi: {{ $statusCounts['unverified'] ?? 0 }}</p>
        </a>
    </div>

    <!-- Search & Filter Toolbar -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('admin.stores.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
            <div class="relative flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama toko, nama pemilik, email, lokasi hub, atau kategori..."
                       class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:border-orange-500 focus:outline-none transition">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="status"
                        onchange="this.form.submit()"
                        class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-700 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    <option value="semua" {{ $selectedStatus === 'semua' ? 'selected' : '' }}>
                        Semua Status ({{ $statusCounts['semua'] ?? 0 }})
                    </option>
                    <option value="open" {{ $selectedStatus === 'open' ? 'selected' : '' }}>
                        Buka / Open ({{ $statusCounts['open'] ?? 0 }})
                    </option>
                    <option value="closed" {{ $selectedStatus === 'closed' ? 'selected' : '' }}>
                        Tutup / Closed ({{ $statusCounts['closed'] ?? 0 }})
                    </option>
                    <option value="live" {{ $selectedStatus === 'live' ? 'selected' : '' }}>
                        Go Live ({{ $statusCounts['live'] ?? 0 }})
                    </option>
                    <option value="verified" {{ $selectedStatus === 'verified' ? 'selected' : '' }}>
                        Terverifikasi ({{ $statusCounts['verified'] ?? 0 }})
                    </option>
                    <option value="unverified" {{ $selectedStatus === 'unverified' ? 'selected' : '' }}>
                        Belum Verifikasi ({{ $statusCounts['unverified'] ?? 0 }})
                    </option>
                </select>

                <button type="submit"
                        class="px-5 py-2.5 bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold rounded-xl transition">
                    Cari
                </button>

                @if($search !== '' || $selectedStatus !== 'semua')
                    <a href="{{ route('admin.stores.index') }}"
                       class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-semibold rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Stores Table -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Toko / Warung</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Pemilik (Seller)</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Operasional &amp; Status</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Statistik</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($stores as $store)
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3.5">
                                    <img src="{{ $store->image }}"
                                         alt="{{ $store->store_name }}"
                                         class="w-12 h-12 rounded-xl object-cover border border-gray-200 shrink-0 bg-gray-100">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.stores.show', $store) }}"
                                           class="text-sm font-extrabold text-gray-900 hover:text-orange-600 transition block truncate">
                                            {{ $store->store_name }}
                                        </a>
                                        <p class="text-xs text-gray-500 truncate">{{ $store->category }} &bull; {{ $store->campus_hub }}</p>
                                        <span class="text-[11px] font-mono text-gray-400">/{{ $store->slug }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($store->user)
                                    <p class="text-sm font-bold text-gray-900">{{ $store->user->username }}</p>
                                    <p class="text-xs text-gray-500">{{ $store->user->email }}</p>
                                    @if($store->contact)
                                        <p class="text-[11px] text-orange-600 font-semibold mt-0.5">{{ $store->contact }}</p>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-gray-100 text-gray-500 text-xs font-semibold">
                                        Belum ada pemilik
                                    </span>
                                    @if($store->contact)
                                        <p class="text-[11px] text-gray-500 mt-1">{{ $store->contact }}</p>
                                    @endif
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $store->store_status === 'open' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                                        {{ $store->store_status === 'open' ? 'Buka' : 'Tutup' }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $store->is_live ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-gray-100 text-gray-500 border-gray-200' }}">
                                        {{ $store->is_live ? 'Go Live' : 'Offline' }}
                                    </span>
                                    @if($store->is_verified)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-purple-50 text-purple-700 border-purple-200">
                                            Verified
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-amber-50 text-amber-700 border-amber-200">
                                            Unverified
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500">
                                    Jam: <span class="font-semibold text-gray-700">{{ $store->opening_time }} &ndash; {{ $store->closing_time }}</span>
                                </p>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                <div class="space-y-0.5">
                                    <p><strong class="text-gray-900">{{ $store->menus_count }}</strong> Menu &bull; <strong class="text-gray-900">{{ $store->orders_count }}</strong> Pesanan</p>
                                    <p class="text-amber-600 font-bold">
                                        ★ {{ number_format((float) $store->rating, 1) }}
                                        <span class="text-gray-400 font-normal">({{ $store->reviews_count }} ulasan)</span>
                                    </p>
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.stores.show', $store) }}"
                                       class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold transition">
                                        Detail
                                    </a>

                                    <a href="{{ route('admin.stores.edit', $store) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold transition">
                                        Edit
                                    </a>

                                    <button type="button"
                                            onclick="openDeleteStoreModal(@js($store->store_name), @js(route('admin.stores.destroy', $store)))"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold transition">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="max-w-sm mx-auto">
                                    <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto mb-3 font-extrabold">
                                        !
                                    </div>
                                    <p class="text-sm font-bold text-gray-800">Tidak ada toko ditemukan</p>
                                    <p class="text-xs text-gray-400 mt-1">Tambahkan toko baru secara manual atau ubah kata kunci pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stores->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $stores->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Konfirmasi Hapus Toko -->
    <div id="deleteStoreModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center font-extrabold text-lg mb-4">
                !
            </div>
            <h3 class="text-lg font-extrabold text-gray-900">Hapus Toko Seller?</h3>
            <p class="text-sm text-gray-500 mt-1">
                Apakah Anda yakin ingin menghapus toko <span id="deleteStoreName" class="font-bold text-gray-900"></span>? Seluruh menu dan data terkait toko ini juga akan terhapus permanen.
            </p>

            <form id="deleteStoreForm" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button"
                        onclick="closeDeleteStoreModal()"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold shadow-sm transition">
                    Ya, Hapus Toko
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDeleteStoreModal(storeName, actionUrl) {
            document.getElementById('deleteStoreName').textContent = storeName;
            document.getElementById('deleteStoreForm').setAttribute('action', actionUrl);
            const modal = document.getElementById('deleteStoreModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteStoreModal() {
            const modal = document.getElementById('deleteStoreModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endsection
