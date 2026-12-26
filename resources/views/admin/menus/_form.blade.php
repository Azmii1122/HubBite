@php
    $isEdit = isset($menu);
    $selectedStore = old('store_id', $isEdit ? $menu->store_id : ($preselectedStoreId ?? ''));
    $isBestseller = (bool) old('is_bestseller', $isEdit ? $menu->is_bestseller : false);
    $isPopularCampus = (bool) old('is_popular_campus', $isEdit ? $menu->is_popular_campus : false);
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label for="store_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Toko / Warung Pemilik Menu *
            </label>
            <select id="store_id"
                    name="store_id"
                    required
                    class="w-full px-4 py-2.5 bg-gray-50 border @error('store_id') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="">-- Pilih Warung --</option>
                @foreach($stores as $st)
                    <option value="{{ $st->id }}" {{ (string) $selectedStore === (string) $st->id ? 'selected' : '' }}>
                        {{ $st->store_name }} ({{ $st->campus_hub }})
                    </option>
                @endforeach
            </select>
            @error('store_id')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Nama Menu *
            </label>
            <input type="text"
                   id="name"
                   name="name"
                   value="{{ old('name', $isEdit ? $menu->name : '') }}"
                   required
                   placeholder="Contoh: Nasi Goreng Spesial"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('name') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('name')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Kategori Menu *
            </label>
            <select id="category_id"
                    name="category_id"
                    required
                    class="w-full px-4 py-2.5 bg-gray-50 border @error('category_id') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="">-- Pilih Kategori --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ (string) old('category_id', $isEdit ? $menu->category_id : '') === (string) $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="price" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Harga Normal (Rp) *
            </label>
            <input type="number"
                   id="price"
                   name="price"
                   value="{{ old('price', $isEdit ? (int) $menu->price : '') }}"
                   required
                   min="0"
                   step="500"
                   placeholder="Contoh: 18000"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('price') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('price')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="discount_price" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Harga Diskon (Rp) (Opsional)
            </label>
            <input type="number"
                   id="discount_price"
                   name="discount_price"
                   value="{{ old('discount_price', $isEdit && $menu->discount_price !== null ? (int) $menu->discount_price : '') }}"
                   min="0"
                   step="500"
                   placeholder="Kosongkan jika tanpa diskon"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('discount_price') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('discount_price')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="stock" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Stok (Porsi) *
            </label>
            <input type="number"
                   id="stock"
                   name="stock"
                   value="{{ old('stock', $isEdit ? $menu->stock : 50) }}"
                   required
                   min="0"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('stock') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('stock')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="availability_status" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Status Ketersediaan *
            </label>
            <select id="availability_status"
                    name="availability_status"
                    required
                    class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="1" {{ (string) old('availability_status', $isEdit ? ($menu->availability_status ? '1' : '0') : '1') === '1' ? 'selected' : '' }}>
                    Tersedia
                </option>
                <option value="0" {{ (string) old('availability_status', $isEdit ? ($menu->availability_status ? '1' : '0') : '1') === '0' ? 'selected' : '' }}>
                    Habis / Nonaktif
                </option>
            </select>
            @error('availability_status')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="description" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
            Deskripsi Menu
        </label>
        <textarea id="description"
                  name="description"
                  rows="3"
                  placeholder="Deskripsi singkat bahan, porsi, atau tingkat kepedasan..."
                  class="w-full px-4 py-2.5 bg-gray-50 border @error('description') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">{{ old('description', $isEdit ? $menu->description : '') }}</textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2 border-t border-gray-100">
        <div>
            <label for="image" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                {{ $isEdit ? 'Ganti Foto Menu (Upload)' : 'Upload Foto Menu' }}
            </label>
            <input type="file" id="image" name="image" accept="image/*" class="w-full text-xs text-gray-600">
            @error('image')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="image_url" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Atau URL Gambar
            </label>
            <input type="url"
                   id="image_url"
                   name="image_url"
                   value="{{ old('image_url') }}"
                   placeholder="https://..."
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('image_url')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Sorotan Moderasi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
        <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-gray-50 border border-gray-200 cursor-pointer">
            <input type="hidden" name="is_bestseller" value="0">
            <input type="checkbox"
                   name="is_bestseller"
                   value="1"
                   {{ $isBestseller ? 'checked' : '' }}
                   class="rounded text-orange-500 focus:ring-orange-500">
            <div>
                <span class="text-sm font-bold text-gray-900 block">Tandai Bestseller</span>
                <span class="text-[11px] text-gray-500">Tampilkan lencana menu terlaris.</span>
            </div>
        </label>

        <label class="flex items-center gap-3 p-3.5 rounded-2xl bg-gray-50 border border-gray-200 cursor-pointer">
            <input type="hidden" name="is_popular_campus" value="0">
            <input type="checkbox"
                   name="is_popular_campus"
                   value="1"
                   {{ $isPopularCampus ? 'checked' : '' }}
                   class="rounded text-orange-500 focus:ring-orange-500">
            <div>
                <span class="text-sm font-bold text-gray-900 block">Populer di Kampus</span>
                <span class="text-[11px] text-gray-500">Prioritaskan di daftar rekomendasi kampus.</span>
            </div>
        </label>
    </div>
</div>
