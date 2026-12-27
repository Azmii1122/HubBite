<x-seller-layout title="Pengaturan Toko - HubBite Seller">
    @php
        $hasOperationalErrors = $errors->hasAny(['store_name', 'address', 'description', 'opening_time', 'closing_time', 'banner_image', 'banner_image_url']);
        $initialTab = request()->query('tab')
            ?? ($hasOperationalErrors ? 'operational' : 'account');
        if (! in_array($initialTab, ['account', 'operational'], true)) {
            $initialTab = 'account';
        }
    @endphp

    <div class="p-6 md:p-8 max-w-4xl mx-auto space-y-6"
         x-data="{
             activeTab: '{{ $initialTab }}',
             bannerPreview: '{{ $store->banner_image }}'
         }">
        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-extrabold text-text-primary tracking-tight">Pengaturan Toko</h1>
            <p class="text-xs text-text-secondary mt-0.5">
                Kelola identitas pemilik, keamanan akun, serta operasional dan banner toko yang tampil di halaman pembeli.
            </p>
        </div>

        {{-- 2-Tab Navigation --}}
        <div class="bg-white rounded-2xl border border-border p-1.5 inline-flex flex-wrap gap-1.5">
            <button type="button"
                    @click="activeTab = 'account'"
                    :class="activeTab === 'account' ? 'bg-hubbite text-white shadow-sm' : 'text-text-secondary hover:text-text-primary hover:bg-gray-50'"
                    class="px-5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                Akun &amp; Identitas Pemilik
            </button>

            <button type="button"
                    @click="activeTab = 'operational'"
                    :class="activeTab === 'operational' ? 'bg-hubbite text-white shadow-sm' : 'text-text-secondary hover:text-text-primary hover:bg-gray-50'"
                    class="px-5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                Operasional &amp; Banner Toko
            </button>
        </div>

        {{-- TAB 1: AKUN & IDENTITAS PEMILIK TOKO --}}
        <div x-show="activeTab === 'account'" x-cloak class="space-y-6">
            {{-- Identitas Pemilik & Kontak --}}
            <div class="bg-white rounded-3xl border border-border p-6 md:p-8 shadow-sm">
                <div class="border-b border-border pb-4 mb-6">
                    <h2 class="text-base font-extrabold text-text-primary">Identitas Pemilik &amp; Kontak</h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Perbarui nama pemilik toko, alamat email login, serta nomor kontak/WhatsApp toko.
                    </p>
                </div>

                <form method="POST" action="{{ route('seller.settings.account') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="owner_name" class="block text-xs font-bold text-text-primary mb-1.5">Nama Pemilik *</label>
                            <input id="owner_name"
                                   type="text"
                                   name="name"
                                   value="{{ old('name', $user->name) }}"
                                   required
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                            @error('name') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="owner_email" class="block text-xs font-bold text-text-primary mb-1.5">Email Akun *</label>
                            <input id="owner_email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
                                   required
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                            @error('email') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="store_contact" class="block text-xs font-bold text-text-primary mb-1.5">Kontak / WhatsApp Toko *</label>
                        <input id="store_contact"
                               type="text"
                               name="contact"
                               value="{{ old('contact', $store->contact) }}"
                               required
                               placeholder="Contoh: 081234567890"
                               class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                        @error('contact') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4 border-t border-border flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-hubbite hover:bg-hubbite-dark text-white text-xs font-bold transition">
                            Simpan Identitas &amp; Kontak
                        </button>
                    </div>
                </form>
            </div>

            {{-- Ubah Kata Sandi Pemilik --}}
            <div class="bg-white rounded-3xl border border-border p-6 md:p-8 shadow-sm">
                <div class="border-b border-border pb-4 mb-6">
                    <h2 class="text-base font-extrabold text-text-primary">Ubah Kata Sandi</h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Amankan akun seller HubBite kamu dengan mengganti kata sandi secara berkala.
                    </p>
                </div>

                <form method="POST" action="{{ route('seller.settings.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="seller_current_password" class="block text-xs font-bold text-text-primary mb-1.5">Kata Sandi Saat Ini *</label>
                        <input id="seller_current_password"
                               type="password"
                               name="current_password"
                               required
                               placeholder="Masukkan kata sandi saat ini"
                               class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                        @if($errors->updatePassword->has('current_password'))
                            <p class="text-xs text-danger mt-1">{{ $errors->updatePassword->first('current_password') }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="seller_new_password" class="block text-xs font-bold text-text-primary mb-1.5">Kata Sandi Baru *</label>
                            <input id="seller_new_password"
                                   type="password"
                                   name="password"
                                   required
                                   placeholder="Minimal 8 karakter"
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                            @if($errors->updatePassword->has('password'))
                                <p class="text-xs text-danger mt-1">{{ $errors->updatePassword->first('password') }}</p>
                            @endif
                        </div>

                        <div>
                            <label for="seller_password_confirmation" class="block text-xs font-bold text-text-primary mb-1.5">Konfirmasi Kata Sandi Baru *</label>
                            <input id="seller_password_confirmation"
                                   type="password"
                                   name="password_confirmation"
                                   required
                                   placeholder="Ulangi kata sandi baru"
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-border flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition">
                            Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- TAB 2: OPERASIONAL & BANNER TOKO --}}
        <div x-show="activeTab === 'operational'" x-cloak>
            <div class="bg-white rounded-3xl border border-border p-6 md:p-8 shadow-sm">
                <div class="border-b border-border pb-4 mb-6">
                    <h2 class="text-base font-extrabold text-text-primary">Operasional &amp; Banner Toko</h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Atur nama toko, deskripsi, jam buka-tutup, dan banner yang ditampilkan di halaman detail warung pada pembeli.
                    </p>
                </div>

                <form method="POST"
                      action="{{ route('seller.settings.update') }}"
                      enctype="multipart/form-data"
                      class="space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Banner Preview & Upload --}}
                    <div class="space-y-3">
                        <label class="block text-xs font-bold text-text-primary">Banner Toko (Tampil di Detail Toko Pembeli)</label>

                        <div class="relative h-44 w-full rounded-2xl overflow-hidden border border-border bg-gray-100">
                            <img :src="bannerPreview" alt="Preview Banner Toko" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent flex items-end p-4">
                                <div class="text-white">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-orange-200">Preview Banner Pembeli</span>
                                    <p class="text-base font-extrabold">{{ $store->store_name }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="banner_image" class="block text-xs font-semibold text-text-secondary mb-1">Upload Gambar Banner (JPG/PNG/WEBP, maks 4MB)</label>
                                <input id="banner_image"
                                       type="file"
                                       name="banner_image"
                                       accept="image/jpeg,image/png,image/jpg,image/webp"
                                       @change="
                                           const file = $event.target.files[0];
                                           if (file) {
                                               const reader = new FileReader();
                                               reader.onload = (e) => { bannerPreview = e.target.result; };
                                               reader.readAsDataURL(file);
                                           }
                                       "
                                       class="w-full text-xs text-text-secondary file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-hubbite-light file:text-hubbite hover:file:bg-brand-100">
                                @error('banner_image') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="banner_image_url" class="block text-xs font-semibold text-text-secondary mb-1">Atau Masukkan URL Banner</label>
                                <input id="banner_image_url"
                                       type="url"
                                       name="banner_image_url"
                                       value="{{ old('banner_image_url') }}"
                                       @input="if ($event.target.value) bannerPreview = $event.target.value"
                                       placeholder="https://contoh.com/banner-warung.jpg"
                                       class="w-full px-4 py-2 bg-gray-50 border border-border rounded-xl text-xs focus:bg-white focus:border-hubbite focus:ring-hubbite">
                                @error('banner_image_url') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="store_name" class="block text-xs font-bold text-text-primary mb-1.5">Nama Toko / Warung *</label>
                        <input id="store_name"
                               type="text"
                               name="store_name"
                               value="{{ old('store_name', $store->store_name) }}"
                               required
                               class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                        @error('store_name') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="store_description" class="block text-xs font-bold text-text-primary mb-1.5">Deskripsi Toko</label>
                        <textarea id="store_description"
                                  name="description"
                                  rows="3"
                                  placeholder="Ceritakan menu unggulan dan ciri khas warung kamu..."
                                  class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">{{ old('description', $store->description) }}</textarea>
                        @error('description') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="store_address" class="block text-xs font-bold text-text-primary mb-1.5">Alamat Lengkap *</label>
                        <textarea id="store_address"
                                  name="address"
                                  rows="2"
                                  required
                                  class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">{{ old('address', $store->address) }}</textarea>
                        @error('address') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="opening_time" class="block text-xs font-bold text-text-primary mb-1.5">Jam Buka *</label>
                            <input id="opening_time"
                                   type="time"
                                   name="opening_time"
                                   value="{{ old('opening_time', $store->opening_time) }}"
                                   required
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                            @error('opening_time') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="closing_time" class="block text-xs font-bold text-text-primary mb-1.5">Jam Tutup *</label>
                            <input id="closing_time"
                                   type="time"
                                   name="closing_time"
                                   value="{{ old('closing_time', $store->closing_time) }}"
                                   required
                                   class="w-full px-4 py-2.5 bg-gray-50 border border-border rounded-xl text-sm focus:bg-white focus:border-hubbite focus:ring-hubbite">
                            @error('closing_time') <p class="text-xs text-danger mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-4 border-t border-border flex justify-end">
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-hubbite hover:bg-hubbite-dark text-white text-xs font-bold transition">
                            Simpan Operasional &amp; Banner
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-seller-layout>
