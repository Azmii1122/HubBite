@extends('layouts.admin')

@section('title', 'Manajemen Pengguna')

@section('content')
<div x-data="{
        users: [],
        meta: {},
        roleCounts: {},
        search: '',
        role: 'semua',
        loading: true,
        async init() {
            await this.loadUsers();
        },
        async loadUsers(page = 1) {
            this.loading = true;
            try {
                const res = await HubBiteApi.get('/admin/users', { search: this.search, role: this.role, page });
                this.users = res.data || [];
                this.meta = res.meta || {};
                this.roleCounts = res.meta?.role_counts || {};
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async deleteUser(item) {
            if (!confirm(`Hapus pengguna ${item.username} (#${item.user_id})?`)) return;
            try {
                const res = await HubBiteApi.del(`/admin/users/${item.user_id}`);
                Alpine.store('toast').success(res.message);
                await this.loadUsers(this.meta.current_page || 1);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        }
     }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-600 text-xs font-bold mb-2">
                <span>Panel Administrator</span>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Manajemen Pengguna</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola akun pengguna dan role (Admin, Merchant, Buyer) melalui REST API.</p>
        </div>
        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm transition shrink-0">
            + Tambah Pengguna Baru
        </a>
    </div>

    <!-- Role Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <button type="button" @click="role = 'semua'; loadUsers(1)" class="text-left bg-white rounded-2xl p-5 border shadow-sm transition" :class="role === 'semua' ? 'border-orange-500 ring-2 ring-orange-500/10' : 'border-gray-200'">
            <span class="text-xs font-bold uppercase text-gray-400">Total Pengguna</span>
            <p class="text-2xl font-extrabold text-gray-900 mt-2" x-text="roleCounts.semua || 0"></p>
        </button>
        <button type="button" @click="role = 'admin'; loadUsers(1)" class="text-left bg-white rounded-2xl p-5 border shadow-sm transition" :class="role === 'admin' ? 'border-purple-500 ring-2 ring-purple-500/10' : 'border-gray-200'">
            <span class="text-xs font-bold uppercase text-gray-400">Admin</span>
            <p class="text-2xl font-extrabold text-purple-600 mt-2" x-text="roleCounts.admin || 0"></p>
        </button>
        <button type="button" @click="role = 'merchant'; loadUsers(1)" class="text-left bg-white rounded-2xl p-5 border shadow-sm transition" :class="role === 'merchant' ? 'border-amber-500 ring-2 ring-amber-500/10' : 'border-gray-200'">
            <span class="text-xs font-bold uppercase text-gray-400">Merchant</span>
            <p class="text-2xl font-extrabold text-amber-600 mt-2" x-text="roleCounts.merchant || 0"></p>
        </button>
        <button type="button" @click="role = 'buyer'; loadUsers(1)" class="text-left bg-white rounded-2xl p-5 border shadow-sm transition" :class="role === 'buyer' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-gray-200'">
            <span class="text-xs font-bold uppercase text-gray-400">Buyer</span>
            <p class="text-2xl font-extrabold text-emerald-600 mt-2" x-text="roleCounts.buyer || 0"></p>
        </button>
    </div>

    <!-- Toolbar -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" x-model="search" @keydown.enter="loadUsers(1)" placeholder="Cari username, email, atau ID..."
               class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2 text-sm">
        <button type="button" @click="loadUsers(1)" class="bg-gray-900 text-white px-5 py-2 rounded-xl text-sm font-bold">Cari</button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs font-bold text-gray-500 uppercase">
                    <tr>
                        <th class="px-6 py-3.5 text-left">ID</th>
                        <th class="px-6 py-3.5 text-left">Pengguna</th>
                        <th class="px-6 py-3.5 text-left">Email</th>
                        <th class="px-6 py-3.5 text-left">Role</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="item in users" :key="item.user_id">
                        <tr class="hover:bg-orange-50/30">
                            <td class="px-6 py-4 font-bold text-gray-500" x-text="'#' + item.user_id"></td>
                            <td class="px-6 py-4 font-bold text-gray-900" x-text="item.username"></td>
                            <td class="px-6 py-4 text-gray-600" x-text="item.email"></td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-gray-100 text-gray-700" x-text="item.role"></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="inline-flex gap-1.5">
                                    <a :href="`/admin/users/${item.user_id}`" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold">Detail</a>
                                    <a :href="`/admin/users/${item.user_id}/edit`" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 text-xs font-bold">Edit</a>
                                    <button type="button" x-show="$store.auth.user?.user_id !== item.user_id" @click="deleteUser(item)"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="!loading && users.length === 0">
                        <td colspan="5" class="px-6 py-8 text-center text-gray-400">Tidak ada pengguna ditemukan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div x-show="meta.last_page > 1" class="px-6 py-3 border-t border-gray-100 flex items-center justify-between text-xs">
            <span x-text="`Halaman ${meta.current_page} dari ${meta.last_page}`"></span>
            <div class="flex gap-2">
                <button type="button" :disabled="meta.current_page <= 1" @click="loadUsers(meta.current_page - 1)" class="px-3 py-1.5 rounded-lg bg-gray-100 disabled:opacity-40 font-bold">Prev</button>
                <button type="button" :disabled="meta.current_page >= meta.last_page" @click="loadUsers(meta.current_page + 1)" class="px-3 py-1.5 rounded-lg bg-gray-100 disabled:opacity-40 font-bold">Next</button>
            </div>
        </div>
    </div>
</div>
@endsection
