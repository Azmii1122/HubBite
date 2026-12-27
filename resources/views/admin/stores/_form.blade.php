@php
    $isEdit = isset($store);
    $isLive = (bool) old('is_live', $isEdit ? $store->is_live : false);
    $isVerified = (bool) old('is_verified', $isEdit ? $store->is_verified : true);
    $allowDelivery = (bool) old('allow_delivery', $isEdit ? $store->allow_delivery : true);
    $isPopular = (bool) old('is_popular', $isEdit ? $store->is_popular : false);
@endphp

<div x-data="{
        isLive: @js($isLive),
        isVerified: @js($isVerified),
        allowDelivery: @js($allowDelivery),
        isPopular: @js($isPopular)
    }"
    class="space-y-6">

    <!-- Identitas Toko & Pemilik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="sm:col-span-2">
            <label for="user_id" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Akun Pemilik / Seller (Opsional)
            </label>
            <select id="user_id"
                    name="user_id"
                    class="w-full px-4 py-2.5 bg-gray-50 border @error('user_id') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="">-- Belum dihubungkan ke akun merchant --</option>
                @foreach($owners as $owner)
                    <option value="{{ $owner->user_id }}" {{ (string) old('user_id', $isEdit ? $store->user_id : '') === (string) $owner->user_id ? 'selected' : '' }}>
                        {{ $owner->username }} ({{ $owner->email }}) &mdash; {{ strtoupper($owner->role) }}{{ $owner->stores_count > 0 ? " • {$owner->stores_count} toko" : '' }}
                    </option>
                @endforeach
            </select>
            @error('user_id')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="store_name" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Nama Toko / Warung *
            </label>
            <input type="text"
                   id="store_name"
                   name="store_name"
                   value="{{ old('store_name', $isEdit ? $store->store_name : '') }}"
                   required
                   placeholder="Contoh: Kantin Bu Sari"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('store_name') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('store_name')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="slug" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Slug URL (Opsional)
            </label>
            <input type="text"
                   id="slug"
                   name="slug"
                   value="{{ old('slug', $isEdit ? $store->slug : '') }}"
                   placeholder="Otomatis dari nama toko jika dikosongkan"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('slug') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('slug')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="campus_hub" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Campus Hub / Lokasi Area
            </label>
            <input type="text"
                   id="campus_hub"
                   name="campus_hub"
                   value="{{ old('campus_hub', $isEdit ? $store->campus_hub : 'Campus Hub - Central') }}"
                   placeholder="Contoh: Campus Hub - Central"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('campus_hub') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('campus_hub')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Kategori Utama Toko
            </label>
            <input type="text"
                   id="category"
                   name="category"
                   value="{{ old('category', $isEdit ? $store->category : 'Aneka Makanan') }}"
                   placeholder="Contoh: Aneka Masakan Kampus"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('category') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('category')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Kontak / No. WhatsApp
            </label>
            <input type="text"
                   id="contact"
                   name="contact"
                   value="{{ old('contact', $isEdit ? $store->contact : '') }}"
                   placeholder="Contoh: +62 812-3456-7890"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('contact') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('contact')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="opening_time" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                    Jam Buka *
                </label>
                <input type="time"
                       id="opening_time"
                       name="opening_time"
                       value="{{ old('opening_time', $isEdit ? $store->opening_time : '08:00') }}"
                       required
                       class="w-full px-3.5 py-2.5 bg-gray-50 border @error('opening_time') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                @error('opening_time')
                    <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="closing_time" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                    Jam Tutup *
                </label>
                <input type="time"
                       id="closing_time"
                       name="closing_time"
                       value="{{ old('closing_time', $isEdit ? $store->closing_time : '21:00') }}"
                       required
                       class="w-full px-3.5 py-2.5 bg-gray-50 border @error('closing_time') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                @error('closing_time')
                    <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <!-- Alamat & Deskripsi -->
    <div class="grid grid-cols-1 gap-5">
        <div>
            <label for="address" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Alamat Lengkap Toko
            </label>
            <textarea id="address"
                      name="address"
                      rows="2"
                      placeholder="Contoh: Jl. Telekomunikasi No. 1, Kantin Gedung A"
                      class="w-full px-4 py-2.5 bg-gray-50 border @error('address') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">{{ old('address', $isEdit ? $store->address : '') }}</textarea>
            @error('address')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Deskripsi Toko
            </label>
            <textarea id="description"
                      name="description"
                      rows="3"
                      placeholder="Ceritakan menu andalan atau informasi tambahan warung..."
                      class="w-full px-4 py-2.5 bg-gray-50 border @error('description') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">{{ old('description', $isEdit ? $store->description : '') }}</textarea>
            @error('description')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Status Operasional & Pengiriman -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
        <div>
            <label for="store_status" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Status Toko *
            </label>
            <select id="store_status"
                    name="store_status"
                    required
                    class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="open" {{ old('store_status', $isEdit ? $store->store_status : 'open') === 'open' ? 'selected' : '' }}>Buka (Open)</option>
                <option value="closed" {{ old('store_status', $isEdit ? $store->store_status : 'open') === 'closed' ? 'selected' : '' }}>Tutup (Closed)</option>
            </select>
        </div>

        <div>
            <label for="crowd_status" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Keramaian *
            </label>
            <select id="crowd_status"
                    name="crowd_status"
                    required
                    class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                <option value="low" {{ old('crowd_status', $isEdit ? $store->crowd_status : 'low') === 'low' ? 'selected' : '' }}>Low (Sepi)</option>
                <option value="medium" {{ old('crowd_status', $isEdit ? $store->crowd_status : 'low') === 'medium' ? 'selected' : '' }}>Medium (Sedang)</option>
                <option value="high" {{ old('crowd_status', $isEdit ? $store->crowd_status : 'low') === 'high' ? 'selected' : '' }}>High (Ramai)</option>
            </select>
        </div>

        <div>
            <label for="distance" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Jarak
            </label>
            <input type="text"
                   id="distance"
                   name="distance"
                   value="{{ old('distance', $isEdit ? $store->distance : '1.0 km') }}"
                   placeholder="1.0 km"
                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
        </div>

        <div>
            <label for="delivery_time" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Estimasi Antar
            </label>
            <input type="text"
                   id="delivery_time"
                   name="delivery_time"
                   value="{{ old('delivery_time', $isEdit ? $store->delivery_time : '15-25 min') }}"
                   placeholder="15-25 min"
                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
        </div>
    </div>

    <!-- Toggle Moderasi -->
    <div class="pt-4 border-t border-gray-100">
        <p class="text-xs font-bold uppercase tracking-wider text-gray-700 mb-3">Pengaturan Moderasi Toko</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-gray-50 border border-gray-200">
                <div>
                    <p class="text-sm font-bold text-gray-900">Status Go Live</p>
                    <p class="text-[11px] text-gray-500">Tampilkan toko aktif menerima pesanan.</p>
                </div>
                <input type="hidden" name="is_live" value="0">
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="is_live" value="1" x-model="isLive" {{ $isLive ? 'checked' : '' }} class="sr-only">
                    <span class="relative inline-flex h-6 w-11 rounded-full border-2 border-transparent transition-colors"
                          :class="isLive ? 'bg-blue-500' : 'bg-gray-300'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition"
                              :class="isLive ? 'translate-x-5' : 'translate-x-0'"></span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-gray-50 border border-gray-200">
                <div>
                    <p class="text-sm font-bold text-gray-900">Terverifikasi</p>
                    <p class="text-[11px] text-gray-500">Tandai seller telah diverifikasi admin.</p>
                </div>
                <input type="hidden" name="is_verified" value="0">
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="is_verified" value="1" x-model="isVerified" {{ $isVerified ? 'checked' : '' }} class="sr-only">
                    <span class="relative inline-flex h-6 w-11 rounded-full border-2 border-transparent transition-colors"
                          :class="isVerified ? 'bg-purple-500' : 'bg-gray-300'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition"
                              :class="isVerified ? 'translate-x-5' : 'translate-x-0'"></span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-gray-50 border border-gray-200">
                <div>
                    <p class="text-sm font-bold text-gray-900">Izinkan Delivery</p>
                    <p class="text-[11px] text-gray-500">Aktifkan opsi pesan antar ke kampus.</p>
                </div>
                <input type="hidden" name="allow_delivery" value="0">
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="allow_delivery" value="1" x-model="allowDelivery" {{ $allowDelivery ? 'checked' : '' }} class="sr-only">
                    <span class="relative inline-flex h-6 w-11 rounded-full border-2 border-transparent transition-colors"
                          :class="allowDelivery ? 'bg-emerald-500' : 'bg-gray-300'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition"
                              :class="allowDelivery ? 'translate-x-5' : 'translate-x-0'"></span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-gray-50 border border-gray-200">
                <div>
                    <p class="text-sm font-bold text-gray-900">Warung Populer</p>
                    <p class="text-[11px] text-gray-500">Tampilkan di bagian rekomendasi populer.</p>
                </div>
                <input type="hidden" name="is_popular" value="0">
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="is_popular" value="1" x-model="isPopular" {{ $isPopular ? 'checked' : '' }} class="sr-only">
                    <span class="relative inline-flex h-6 w-11 rounded-full border-2 border-transparent transition-colors"
                          :class="isPopular ? 'bg-orange-500' : 'bg-gray-300'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition"
                              :class="isPopular ? 'translate-x-5' : 'translate-x-0'"></span>
                    </span>
                </label>
            </div>
        </div>
    </div>

    <!-- Media Avatar & Banner -->
    <div class="pt-4 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="space-y-2">
            <label for="avatar" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                Logo / Avatar Toko (Upload)
            </label>
            <input type="file" id="avatar" name="avatar" accept="image/*" class="w-full text-xs text-gray-600">
            <input type="url"
                   name="avatar_url"
                   value="{{ old('avatar_url') }}"
                   placeholder="Atau tempel URL gambar avatar (https://...)"
                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('avatar')
                <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-2">
            <label for="banner_image" class="block text-xs font-bold uppercase tracking-wider text-gray-700">
                Banner Toko (Upload)
            </label>
            <input type="file" id="banner_image" name="banner_image" accept="image/*" class="w-full text-xs text-gray-600">
            <input type="url"
                   name="banner_image_url"
                   value="{{ old('banner_image_url') }}"
                   placeholder="Atau tempel URL banner toko (https://...)"
                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('banner_image')
                <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
