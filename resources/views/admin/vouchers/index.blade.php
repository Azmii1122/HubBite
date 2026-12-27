@extends('layouts.admin')

@section('title', 'Manajemen Voucher')

@section('content')
<div x-data="{
        vouchers: [],
        meta: {},
        search: '',
        status: 'semua',
        loading: true,
        async init() {
            await this.loadVouchers();
        },
        async loadVouchers(page = 1) {
            this.loading = true;
            try {
                const res = await HubBiteApi.get('/admin/vouchers', { search: this.search, status: this.status, page });
                this.vouchers = res.data || [];
                this.meta = res.meta || {};
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async toggleVoucher(v) {
            try {
                const res = await HubBiteApi.patch(`/admin/vouchers/${v.id}/toggle`);
                v.is_active = res.data.is_active;
                Alpine.store('toast').success(res.message);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        },
        async deleteVoucher(v) {
            if (!confirm(`Hapus voucher '${v.code}'?`)) return;
            try {
                const res = await HubBiteApi.del(`/admin/vouchers/${v.id}`);
                Alpine.store('toast').success(res.message);
                await this.loadVouchers(this.meta.current_page || 1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">Manajemen Voucher</h1>
            <p class="text-sm text-gray-500">Buat, aktifkan/nonaktifkan, dan kelola kode voucher diskon melalui REST API.</p>
        </div>
        <a href="{{ route('admin.vouchers.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold">+ Tambah Voucher</a>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" x-model="search" @keydown.enter="loadVouchers(1)" placeholder="Cari kode atau nama voucher..."
               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
        <select x-model="status" @change="loadVouchers(1)" class="rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
            <option value="semua">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
        <button type="button" @click="loadVouchers(1)" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3.5 text-left">Kode &amp; Nama</th>
                        <th class="px-6 py-3.5 text-left">Diskon</th>
                        <th class="px-6 py-3.5 text-left">Pemakaian</th>
                        <th class="px-6 py-3.5 text-left">Status</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="v in vouchers" :key="v.id">
                        <tr class="hover:bg-orange-50/30">
                            <td class="px-6 py-4">
                                <p class="font-extrabold text-orange-600" x-text="v.code"></p>
                                <p class="text-xs text-gray-500" x-text="v.name"></p>
                            </td>
                            <td class="px-6 py-4 font-bold text-gray-900" x-text="v.formatted_discount"></td>
                            <td class="px-6 py-4 text-gray-600" x-text="`${v.used_count} / ${v.usage_limit ?? '∞'}`"></td>
                            <td class="px-6 py-4">
                                <button type="button" @click="toggleVoucher(v)"
                                        class="px-3 py-1 rounded-full text-xs font-bold"
                                        :class="v.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                        x-text="v.is_active ? 'Aktif' : 'Nonaktif'"></button>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-1.5">
                                    <a :href="`/admin/vouchers/${v.id}/edit`" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit</a>
                                    <button type="button" @click="deleteVoucher(v)" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!loading && vouchers.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Belum ada voucher ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
