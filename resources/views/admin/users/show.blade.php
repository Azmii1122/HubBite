@extends('layouts.admin')

@section('title', 'Detail Pengguna')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        userId: @js($userId),
        user: null,
        loading: true,
        async init() {
            try {
                const res = await HubBiteApi.get(`/admin/users/${this.userId}`);
                this.user = res.data;
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Detail Pengguna</h1>
        <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <template x-if="!loading && user">
        <div class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div><span class="text-xs text-gray-400 block">ID User</span><span class="font-bold" x-text="'#' + user.user_id"></span></div>
                <div><span class="text-xs text-gray-400 block">Role</span><span class="font-bold uppercase" x-text="user.role"></span></div>
                <div><span class="text-xs text-gray-400 block">Username</span><span class="font-bold" x-text="user.username"></span></div>
                <div><span class="text-xs text-gray-400 block">Email</span><span class="font-bold" x-text="user.email"></span></div>
            </div>
            <div x-show="user.store" class="pt-4 border-t border-gray-100 text-sm">
                <span class="text-xs text-gray-400 block">Toko Terhubung</span>
                <span class="font-bold text-orange-600" x-text="user.store?.store_name"></span>
            </div>
            <div class="pt-2">
                <a :href="`/admin/users/${user.user_id}/edit`" class="inline-block bg-blue-600 text-white px-5 py-2 rounded-xl text-xs font-bold">Edit Pengguna</a>
            </div>
        </div>
    </template>
</div>
@endsection
