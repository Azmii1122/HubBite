@extends('layouts.admin')

@section('title', 'Edit Voucher')

@section('content')
<div class="max-w-2xl space-y-6"
     x-data="{
        voucherId: @js($voucherId),
        form: { code: '', name: '', description: '', discount_type: 'percentage', discount_value: 10, min_order_amount: 0, max_discount: '', usage_limit: '', is_active: true },
        loading: true,
        submitting: false,
        async init() {
            try {
                const res = await HubBiteApi.get(`/admin/vouchers/${this.voucherId}`);
                const v = res.data;
                this.form = {
                    code: v.code || '',
                    name: v.name || '',
                    description: v.description || '',
                    discount_type: v.discount_type || 'percentage',
                    discount_value: v.discount_value || 0,
                    min_order_amount: v.min_order_amount || 0,
                    max_discount: v.max_discount ?? '',
                    usage_limit: v.usage_limit ?? '',
                    is_active: Boolean(v.is_active),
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
                const payload = { ...this.form };
                if (payload.max_discount === '') payload.max_discount = null;
                if (payload.usage_limit === '') payload.usage_limit = null;
                const res = await HubBiteApi.put(`/admin/vouchers/${this.voucherId}`, payload);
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
        <h1 class="text-2xl font-extrabold text-gray-900">Edit Voucher</h1>
        <a href="{{ route('admin.vouchers.index') }}" class="text-sm font-bold text-gray-500">← Kembali</a>
    </div>

    <form x-show="!loading" x-cloak @submit.prevent="submit()" class="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Kode Voucher</label>
            <input type="text" x-model="form.code" required class="w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm uppercase">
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
                <span x-show="!submitting">Perbarui Voucher</span>
                <span x-show="submitting" x-cloak>Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
@endsection
