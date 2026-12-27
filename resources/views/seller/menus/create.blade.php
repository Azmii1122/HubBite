<x-seller-layout>
    <x-slot name="title">Tambah Menu - HubBite Seller</x-slot>

    <div class="p-6 lg:p-8 max-w-3xl space-y-6"
         x-data="{
            categories: [],
            form: { name: '', category_id: '', price: '', stock: 10, description: '', availability_status: true },
            imageFile: null,
            submitting: false,
            async init() {
                try {
                    const res = await HubBiteApi.get('/seller/menus');
                    this.categories = res.data.categories || [];
                    if (this.categories.length > 0) this.form.category_id = this.categories[0].id;
                } catch {}
            },
            async submit() {
                this.submitting = true;
                try {
                    const fd = new FormData();
                    fd.append('name', this.form.name);
                    fd.append('category_id', this.form.category_id);
                    fd.append('price', this.form.price);
                    fd.append('stock', this.form.stock);
                    fd.append('description', this.form.description || '');
                    fd.append('availability_status', this.form.availability_status ? '1' : '0');
                    if (this.imageFile) fd.append('image', this.imageFile);

                    const res = await HubBiteApi.upload('/seller/menus', fd, 'POST');
                    Alpine.store('toast').success(res.message);
                    window.location.href = '{{ route('seller.menus.index') }}';
                } catch (err) {
                    Alpine.store('toast').error(err.message);
                } finally {
                    this.submitting = false;
                }
            }
         }">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-text-primary">Tambah Menu Baru</h1>
                <p class="text-sm text-text-secondary">Tambahkan produk baru ke katalog warungmu via API.</p>
            </div>
            <a href="{{ route('seller.menus.index') }}" class="text-sm font-bold text-gray-500 hover:text-gray-800">← Kembali</a>
        </div>

        <form @submit.prevent="submit()" class="bg-white rounded-2xl border border-border p-6 space-y-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Menu</label>
                <input type="text" x-model="form.name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kategori</label>
                    <select x-model="form.category_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                        <template x-for="cat in categories" :key="cat.id">
                            <option :value="cat.id" x-text="cat.name"></option>
                        </template>
                    </select>
                </div>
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
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Foto Menu (Opsional)</label>
                <input type="file" accept="image/*" @change="imageFile = $event.target.files[0]" class="w-full text-sm text-gray-500">
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                <input type="checkbox" x-model="form.availability_status" class="rounded border-gray-300 text-hubbite">
                Menu langsung tersedia untuk dipesan
            </label>
            <div class="pt-2">
                <button type="submit" :disabled="submitting" class="bg-hubbite hover:bg-hubbite-dark text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                    <span x-show="!submitting">Simpan Menu</span>
                    <span x-show="submitting" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>
</x-seller-layout>
