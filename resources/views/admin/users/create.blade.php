@extends('layouts.admin')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        form: { username: '', email: '', role: 'buyer', password: '', password_confirmation: '' },
        submitting: false,
        async submit() {
            this.submitting = true;
            try {
                const res = await HubBiteApi.post('/admin/users', this.form);
                Alpine.store('toast').success(res.message);
                window.location.href = '{{ route('admin.users.index') }}';
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.submitting = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Tambah Pengguna Baru</h1>
        <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Username</label>
            <input type="text" x-model="form.username" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
            <input type="email" x-model="form.email" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Role</label>
            <select x-model="form.role" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                <option value="buyer">Buyer</option>
                <option value="merchant">Merchant / Seller</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Password</label>
                <input type="password" x-model="form.password" required minlength="8" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Konfirmasi Password</label>
                <input type="password" x-model="form.password_confirmation" required minlength="8" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <button type="submit" :disabled="submitting" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
            <span x-show="!submitting">Simpan Pengguna</span>
            <span x-show="submitting" x-cloak>Menyimpan...</span>
        </button>
    </form>
</div>
@endsection
