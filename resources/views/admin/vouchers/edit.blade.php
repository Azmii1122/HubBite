@extends('layouts.admin')

@section('title', 'Edit Voucher - ' . $voucher->code)

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('admin.vouchers.index') }}"
               class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-orange-600 transition mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Daftar Voucher</span>
            </a>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">
                        Edit Voucher: {{ $voucher->code }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">Perbarui kode, nilai diskon, batas pemakaian, masa berlaku, atau status aktif voucher.</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-3 py-1 rounded-xl bg-gray-100 text-gray-600 text-xs font-bold">
                        ID #{{ $voucher->id }}
                    </span>
                    <span class="px-3 py-1 rounded-xl bg-orange-50 text-orange-700 text-xs font-bold">
                        Dipakai {{ $voucher->used_count }}x
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-sm">
            <form method="POST" action="{{ route('admin.vouchers.update', $voucher) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @include('admin.vouchers._form', [
                    'voucher' => $voucher,
                    'discountTypes' => $discountTypes,
                ])

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.vouchers.index') }}"
                       class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-sm shadow-orange-500/20 transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
