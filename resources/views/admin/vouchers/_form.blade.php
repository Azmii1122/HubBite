@php
    $isEdit = isset($voucher);
    $initialCode = old('code', $isEdit ? $voucher->code : ($suggestedCode ?? ''));
    $initialDiscountType = old('discount_type', $isEdit ? $voucher->discount_type : \App\Models\Voucher::TYPE_FIXED);
    $initialIsActive = (bool) old('is_active', $isEdit ? $voucher->is_active : true);
    $startsAtValue = old('starts_at', $isEdit && $voucher->starts_at ? $voucher->starts_at->format('Y-m-d\TH:i') : '');
    $expiresAtValue = old('expires_at', $isEdit && $voucher->expires_at ? $voucher->expires_at->format('Y-m-d\TH:i') : '');
@endphp

<div x-data="{
        code: @js($initialCode),
        prefix: 'HB',
        discountType: @js($initialDiscountType),
        isActive: @js($initialIsActive),
        isGenerating: false,
        generateError: '',
        async generateCode() {
            this.isGenerating = true;
            this.generateError = '';
            try {
                const res = await fetch(@js(route('admin.vouchers.generate-code')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ prefix: this.prefix })
                });
                const data = await res.json();
                if (res.ok && data.success && data.code) {
                    this.code = data.code;
                } else {
                    this.generateError = data.message || 'Gagal men-generate kode voucher.';
                }
            } catch (err) {
                this.generateError = 'Terjadi kesalahan jaringan saat men-generate kode.';
            } finally {
                this.isGenerating = false;
            }
        }
    }"
    class="space-y-6">

    <!-- Kode Voucher & Generator -->
    <div class="p-5 rounded-2xl bg-orange-50/50 border border-orange-200/80 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <label for="code" class="block text-xs font-bold uppercase tracking-wider text-gray-800">
                    Kode Voucher {{ $isEdit ? '*' : '(Bisa Otomatis / Custom)' }}
                </label>
                <p class="text-xs text-gray-500 mt-0.5">
                    @if($isEdit)
                        Anda dapat mengubah kode voucher secara manual atau klik tombol Generate Ulang.
                    @else
                        Klik tombol <strong>Generate Kode</strong> untuk membuat kode unik otomatis, atau kosongkan agar dibuat otomatis saat disimpan.
                    @endif
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
            <div class="sm:col-span-3">
                <label for="code_prefix" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">
                    Prefix Generator
                </label>
                <input type="text"
                       id="code_prefix"
                       x-model="prefix"
                       maxlength="10"
                       placeholder="HB"
                       class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-mono uppercase focus:ring-2 focus:ring-orange-500 focus:outline-none">
            </div>

            <div class="sm:col-span-6">
                <label for="code" class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1">
                    Kode Voucher
                </label>
                <input type="text"
                       id="code"
                       name="code"
                       x-model="code"
                       @if($isEdit) required @endif
                       maxlength="50"
                       placeholder="Contoh: HB-HEMAT20"
                       class="w-full px-4 py-2.5 bg-white border @error('code') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm font-mono font-bold uppercase tracking-wider text-gray-900 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                @error('code')
                    <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
                @enderror
                <p x-show="generateError" x-text="generateError" class="text-xs font-semibold text-red-600 mt-1.5"></p>
            </div>

            <div class="sm:col-span-3 sm:pt-5">
                <button type="button"
                        @click="generateCode()"
                        :disabled="isGenerating"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 disabled:opacity-60 text-white text-sm font-bold shadow-sm transition">
                    <svg class="w-4 h-4" :class="isGenerating ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span x-text="isGenerating ? 'Generating...' : '{{ $isEdit ? 'Generate Ulang' : 'Generate Kode' }}'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Nama & Deskripsi -->
    <div class="grid grid-cols-1 gap-5">
        <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Nama Voucher / Promo *
            </label>
            <input type="text"
                   id="name"
                   name="name"
                   value="{{ old('name', $isEdit ? $voucher->name : '') }}"
                   required
                   placeholder="Contoh: Diskon Akhir Bulan Mahasiswa 20%"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('name') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('name')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Deskripsi / Syarat & Ketentuan (Opsional)
            </label>
            <textarea id="description"
                      name="description"
                      rows="2"
                      placeholder="Contoh: Berlaku untuk semua gerai di Campus Hub dengan minimal belanja Rp 20.000."
                      class="w-full px-4 py-2.5 bg-gray-50 border @error('description') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">{{ old('description', $isEdit ? $voucher->description : '') }}</textarea>
            @error('description')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Tipe Diskon -->
    <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2.5">
            Tipe Diskon *
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($discountTypes as $typeKey => $typeLabel)
                <label class="relative flex flex-col justify-between p-4 rounded-2xl border cursor-pointer transition"
                       :class="discountType === '{{ $typeKey }}' ? 'border-orange-500 bg-orange-50/60 ring-2 ring-orange-500/15' : 'border-gray-200 bg-gray-50/50 hover:border-orange-300'">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-sm font-extrabold text-gray-900">{{ $typeLabel }}</span>
                        <input type="radio"
                               name="discount_type"
                               value="{{ $typeKey }}"
                               x-model="discountType"
                               class="text-orange-500 focus:ring-orange-500">
                    </div>
                    <p class="text-xs text-gray-500">
                        {{ $typeKey === \App\Models\Voucher::TYPE_FIXED
                            ? 'Potongan harga langsung dalam Rupiah, misal Rp 5.000.'
                            : 'Potongan dalam persen (1% - 100%) dengan opsi batas maksimal potongan.' }}
                    </p>
                </label>
            @endforeach
        </div>
        @error('discount_type')
            <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    <!-- Nilai Diskon, Min Belanja, Maks Diskon -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div>
            <label for="discount_value" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                <span x-text="discountType === 'percentage' ? 'Nilai Diskon (%) *' : 'Nominal Diskon (Rp) *'"></span>
            </label>
            <input type="number"
                   id="discount_value"
                   name="discount_value"
                   value="{{ old('discount_value', $isEdit ? (float) $voucher->discount_value : '') }}"
                   step="any"
                   min="0.01"
                   :max="discountType === 'percentage' ? 100 : null"
                   required
                   :placeholder="discountType === 'percentage' ? 'Contoh: 20' : 'Contoh: 5000'"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('discount_value') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('discount_value')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="min_order_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Minimal Belanja (Rp)
            </label>
            <input type="number"
                   id="min_order_amount"
                   name="min_order_amount"
                   value="{{ old('min_order_amount', $isEdit ? (float) $voucher->min_order_amount : 0) }}"
                   step="any"
                   min="0"
                   placeholder="0"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('min_order_amount') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('min_order_amount')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div x-show="discountType === 'percentage'" x-cloak>
            <label for="max_discount" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Maks. Potongan (Rp)
            </label>
            <input type="number"
                   id="max_discount"
                   name="max_discount"
                   value="{{ old('max_discount', $isEdit && $voucher->max_discount !== null ? (float) $voucher->max_discount : '') }}"
                   step="any"
                   min="0"
                   placeholder="Opsional, misal: 15000"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('max_discount') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('max_discount')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Kuota & Periode Berlaku -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-2 border-t border-gray-100">
        <div>
            <label for="usage_limit" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Batas Kuota (Opsional)
            </label>
            <input type="number"
                   id="usage_limit"
                   name="usage_limit"
                   value="{{ old('usage_limit', $isEdit ? $voucher->usage_limit : '') }}"
                   min="1"
                   placeholder="Kosong = tak terbatas"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('usage_limit') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('usage_limit')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="starts_at" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Mulai Berlaku (Opsional)
            </label>
            <input type="datetime-local"
                   id="starts_at"
                   name="starts_at"
                   value="{{ $startsAtValue }}"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('starts_at') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('starts_at')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="expires_at" class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">
                Berakhir Pada (Opsional)
            </label>
            <input type="datetime-local"
                   id="expires_at"
                   name="expires_at"
                   value="{{ $expiresAtValue }}"
                   class="w-full px-4 py-2.5 bg-gray-50 border @error('expires_at') border-red-400 @else border-gray-200 @enderror rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
            @error('expires_at')
                <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Toggle Status Aktif -->
    <div class="pt-4 border-t border-gray-100">
        <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-gray-50 border border-gray-200">
            <div>
                <p class="text-sm font-bold text-gray-900">Aktifkan Voucher</p>
                <p class="text-xs text-gray-500 mt-0.5">
                    Nyalakan toggle ini agar voucher berstatus aktif di database dan siap dipakai.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <input type="hidden" name="is_active" value="0">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           x-model="isActive"
                           {{ $initialIsActive ? 'checked' : '' }}
                           class="sr-only">
                    <span class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out"
                          :class="isActive ? 'bg-emerald-500' : 'bg-gray-300'">
                        <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                              :class="isActive ? 'translate-x-5' : 'translate-x-0'"></span>
                    </span>
                </label>
                <span class="text-xs font-extrabold uppercase w-16"
                      :class="isActive ? 'text-emerald-600' : 'text-gray-500'"
                      x-text="isActive ? 'Aktif' : 'Nonaktif'"></span>
            </div>
        </div>
        @error('is_active')
            <p class="text-xs font-semibold text-red-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>
</div>
