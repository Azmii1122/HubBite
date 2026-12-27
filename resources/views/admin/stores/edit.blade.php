@extends('layouts.admin')

@section('title', 'Edit Toko')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        storeId: @js($storeId),
        merchants: [],
        form: { user_id: '', store_name: '', category: '', address: '', contact: '', description: '', opening_time: '08:00', closing_time: '21:00', store_status: 'open', crowd_status: 'low', is_live: false, is_verified: false },
        loading: true,
        submitting: false,
        async init() {
            try {
                const [uRes, sRes] = await Promise.all([
                    HubBiteApi.get('/admin/users', { role: 'merchant', per_page: 50 }),
                    HubBiteApi.get(`/admin/stores/${this.storeId}`),
                ]);
                this.merchants = uRes.data || [];
                const s = sRes.data;
                this.form = {
                    user_id: s.user_id || '',
                    store_name: s.store_name || '',
                    category: s.category || '',
                    address: s.address || '',
                    contact: s.contact || '',
                    description: s.description || '',
                    opening_time: s.opening_time || '08:00',
                    closing_time: s.closing_time || '21:00',
                    store_status: s.store_status || 'open',
                    crowd_status: s.crowd_status || 'low',
                    is_live: Boolean(s.is_live),
                    is_verified: Boolean(s.is_verified),
                };
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.loading = false;
            }
        },
        async submit() {
            this.submitting = true;
            try {
                const res = await HubBiteApi.put(`/admin/stores/${this.storeId}`, this.form);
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
        <h1 class="text-2xl font-extrabold text-gray-900">Edit Toko</h1>
        <a href="{{ route('admin.stores.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form x-show="!loading" x-cloak @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Pemilik</label>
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
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
                <select x-model="form.store_status" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </select>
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
        <div class="flex gap-6">
            <label class="inline-flex items-center gap-2 text-sm font-semibold"><input type="checkbox" x-model="form.is_live"> Go Live</label>
            <label class="inline-flex items-center gap-2 text-sm font-semibold"><input type="checkbox" x-model="form.is_verified"> Verified</label>
        </div>
        <button type="submit" :disabled="submitting" class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
            <span x-show="!submitting">Perbarui Toko</span>
            <span x-show="submitting" x-cloak>Menyimpan...</span>
        </button>
    </form>
</div>
@endsection
