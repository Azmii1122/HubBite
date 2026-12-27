@extends('layouts.admin')

@section('title', 'Tambah Menu Baru (Admin)')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('admin.menus.index') }}"
               class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-orange-600 transition mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Moderasi Menu</span>
            </a>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Tambah Menu Baru</h1>
            <p class="text-sm text-gray-500 mt-1">Tambahkan menu baru secara langsung ke warung pilihan Anda.</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 p-6 sm:p-8 shadow-sm">
            <form method="POST" action="{{ route('admin.menus.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                @include('admin.menus._form', [
                    'stores' => $stores,
                    'categories' => $categories,
                    'preselectedStoreId' => $preselectedStoreId,
                ])

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.menus.index') }}"
                       class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold shadow-sm shadow-orange-500/20 transition">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
