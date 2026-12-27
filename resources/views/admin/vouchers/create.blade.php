@extends('layouts.admin')

@section('title', 'Tambah Voucher')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        form: { code: '', name: '', description: '', discount_type: 'percentage', discount_value: 10, min_order_amount: 0, max_discount: '', usage_limit: '', is_active: true },
        submitting: false,
        async generateCode() {
            try {
                const res = await HubBiteApi.post('/admin/vouchers/generate-code', { prefix: 'HB', length: 8 });
                this.form.code = res.data.code;
                Alpine.store('toast').success(res.message);
            } catch (err) {
                Alpine.store('toast').error(err.message);
            }
        },
        async submit() {
            this.submitting = true;
            try {
                const payload = { ...this.form };
                if (payload.max_discount === '') payload.max_discount = null;
                if (payload.usage_limit === '') payload.usage_limit = null;
                const res = await HubBiteApi.post('/admin/vouchers', payload);
                Alpine.store('toast').success(res.message);
                window.location.href = '{{ route('admin.vouchers.index') }}';
            } catch (err) {
                Alpine.store('toast').error(err.message);
            } finally {
                this.submitting = false;
            }
        }
     }">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-extrabold text-gray-900">Tambah Voucher Baru</h1>
        <a href="{{ route('admin.vouchers.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Kode Voucher</label>
            <div class="flex gap-2">
                <input type="text" x-model="form.code" required class="flex-1 rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm uppercase">
                <button type="button" @click="generateCode()" class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold">Generate</button>
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Promo</label>
            <input type="text" x-model="form.name" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Tipe Diskon</label>
                <select x-model="form.discount_type" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
                    <option value="percentage">Persentase (%)</option>
                    <option value="fixed">Nominal (Rp)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nilai Diskon</label>
                <input type="number" x-model="form.discount_value" min="1" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Min. Order (Rp)</label>
                <input type="number" x-model="form.min_order_amount" min="0" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Maks. Diskon</label>
                <input type="number" x-model="form.max_discount" min="0" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Batas Kuota</label>
                <input type="number" x-model="form.usage_limit" min="1" class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm">
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-sm font-semibold"><input type="checkbox" x-model="form.is_active"> Aktif</label>
        <div>
            <button type="submit" :disabled="submitting" class="bg-orange-500 text-white px-6 py-2.5 rounded-xl text-sm font-bold">
                <span x-show="!submitting">Simpan Voucher</span>
                <span x-show="submitting" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
@endsection
