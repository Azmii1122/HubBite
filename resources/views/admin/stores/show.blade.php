@extends('layouts.admin')

@section('title', 'Detail Toko')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        storeId: @js($storeId),
        store: null,
        loading: true,
        async init() {
            try {
                const res = await HubBiteApi.get(`/admin/stores/${this.storeId}`);
                this.store = res.data;
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Detail Toko</h1>
        <a href="{{ route('admin.stores.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <template x-if="!loading && store">
        <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            <h2 class="text-xl font-extrabold text-gray-900" x-text="store.store_name"></h2>
            <p class="text-sm text-gray-600" x-text="store.description || store.address"></p>
            <div class="grid grid-cols-2 gap-4 text-sm bg-gray-50 p-4 rounded-xl">
                <div><span class="text-xs text-gray-400 block">Pemilik</span><span class="font-bold" x-text="store.owner?.username || '-'"></span></div>
                <div><span class="text-xs text-gray-400 block">Kontak</span><span class="font-bold" x-text="store.contact || '-'"></span></div>
                <div><span class="text-xs text-gray-400 block">Menu Aktif</span><span class="font-bold" x-text="store.active_menus_count ?? 0"></span></div>
                <div><span class="text-xs text-gray-400 block">Pesanan Selesai</span><span class="font-bold" x-text="store.completed_orders_count ?? 0"></span></div>
            </div>
            <a :href="`/admin/stores/${store.id}/edit`" class="inline-block bg-blue-600 text-white px-5 py-2 rounded-xl text-xs font-bold">Edit Toko</a>
        </div>
    </template>
</div>
@endsection
