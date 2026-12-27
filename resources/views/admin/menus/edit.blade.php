@extends('layouts.admin')

@section('title', 'Edit Menu Admin')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        menuId: @js($menuId),
        stores: [],
        categories: [],
        form: { store_id: '', category_id: '', name: '', price: 0, stock: 0, description: '', availability_status: true },
        imageFile: null,
        loading: true,
        submitting: false,
        async init() {
            try {
                const [sRes, listRes, mRes] = await Promise.all([
                    HubBiteApi.get('/admin/stores', { per_page: 50 }),
                    HubBiteApi.get('/admin/menus', { per_page: 1 }),
                    HubBiteApi.get(`/admin/menus/${this.menuId}`),
                ]);
                this.stores = sRes.data || [];
                this.categories = listRes.meta?.categories || [];
                const m = mRes.data;
                this.form = {
                    store_id: m.store_id || '',
                    category_id: m.category_id || '',
                    name: m.name || '',
                    price: m.price || 0,
                    stock: m.stock || 0,
                    description: m.description || '',
                    availability_status: Boolean(m.availability_status),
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
                const fd = new FormData();
                Object.entries(this.form).forEach(([k, v]) => fd.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : v));
                if (this.imageFile) fd.append('image', this.imageFile);
                const res = await HubBiteApi.upload(`/admin/menus/${this.menuId}`, fd, 'PUT');
                Alpine.store('toast').success(res.message);
                window.location.href = '{{ route('admin.menus.index') }}';
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.submitting = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Edit Menu (Admin)</h1>
        <a href="{{ route('admin.menus.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form x-show="!loading" x-cloak @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Toko</label>
                <select x-model="form.store_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    <template x-for="s in stores" :key="s.id"><option :value="s.id" x-text="s.store_name"></option></template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Kategori</label>
                <select x-model="form.category_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    <template x-for="c in categories" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                </select>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Menu</label>
            <input type="text" x-model="form.name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Harga (Rp)</label>
                <input type="number" x-model="form.price" min="0" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Stok</label>
                <input type="number" x-model="form.stock" min="0" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi</label>
            <textarea x-model="form.description" rows="3" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm"></textarea>
        </div>
        <label class="inline-flex items-center gap-2 text-sm font-semibold"><input type="checkbox" x-model="form.availability_status"> Tersedia</label>
        <div>
            <button type="submit" :disabled="submitting" class="bg-orange-500 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                <span x-show="!submitting">Perbarui Menu</span>
                <span x-show="submitting" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
@endsection
