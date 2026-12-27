@extends('layouts.admin')

@section('title', 'Tambah Toko')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        merchants: [],
        form: { user_id: '', store_name: '', category: 'Kuliner Kampus', address: '', contact: '', description: '', opening_time: '08:00', closing_time: '21:00', store_status: 'open', crowd_status: 'low', is_live: true, is_verified: true },
        submitting: false,
        async init() {
            try {
                const res = await HubBiteApi.get('/admin/users', { role: 'merchant', per_page: 50 });
                this.merchants = res.data || [];
                if (this.merchants.length > 0) this.form.user_id = this.merchants[0].user_id;
            } catch {}
        },
        async submit() {
            this.submitting = true;
            try {
                const res = await HubBiteApi.post('/admin/stores', this.form);
                Alpine.store('toast').success(res.message);
                window.location.href = '{{ route('admin.stores.index') }}';
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.submitting = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Tambah Toko Baru</h1>
        <a href="{{ route('admin.stores.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Pemilik (Merchant)</label>
            <select x-model="form.user_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                <template x-for="u in merchants" :key="u.user_id">
                    <option :value="u.user_id" x-text="`${u.username} (${u.email})`"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Toko</label>
            <input type="text" x-model="form.store_name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Kategori</label>
                <input type="text" x-model="form.category" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Kontak</label>
                <input type="text" x-model="form.contact" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Alamat</label>
            <input type="text" x-model="form.address" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Jam Buka</label>
                <input type="time" x-model="form.opening_time" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Jam Tutup</label>
                <input type="time" x-model="form.closing_time" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <button type="submit" :disabled="submitting" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
            <span x-show="!submitting">Simpan Toko</span>
            <span x-show="submitting" x-cloak>Menyimpan...</span>
        </button>
    </form>
</div>
@endsection
