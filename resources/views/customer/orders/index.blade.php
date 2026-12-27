<x-app-layout>
    <x-slot name="title">Riwayat Pesanan - HubBite</x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-black text-gray-900 tracking-tight">Riwayat Pesanan</h1>
                <p class="text-sm text-gray-500">Pantau status pesanan makananmu dan berikan rating setelah pesanan selesai</p>
            </div>
            <a href="{{ route('customer.dashboard') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                <i class="fa-solid fa-plus"></i> Pesan Menu Baru
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @if($orders->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-sm">
                <div class="w-16 h-16 bg-orange-50 text-brand-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Belum Ada Pesanan</h3>
                <p class="text-xs text-gray-400 mt-1 mb-6">Kamu belum pernah memesan makanan melalui HubBite.</p>
                <a href="{{ route('customer.dashboard') }}" class="inline-block bg-brand-500 hover:bg-brand-600 text-white font-bold px-6 py-2.5 rounded-2xl text-xs transition-colors shadow-md">
                    Pesan Sekarang
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($orders as $ord)
                    <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between pb-4 border-b border-gray-100 gap-2">
                            <div>
                                <span class="text-xs font-mono font-bold text-gray-400">{{ $ord->order_code }}</span>
                                <h3 class="text-base font-bold text-gray-900 mt-0.5">
                                    {{ $ord->store->store_name ?? 'HubBite Resto' }}
                                </h3>
                                <p class="text-[11px] text-gray-400">{{ $ord->created_at?->format('d M Y, H:i') }} WIB</p>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase
                                    @if($ord->order_status === 'completed') bg-emerald-50 text-emerald-600 border border-emerald-200
                                    @elseif($ord->order_status === 'cooking') bg-blue-50 text-blue-600 border border-blue-200
                                    @elseif($ord->order_status === 'ready') bg-indigo-50 text-indigo-600 border border-indigo-200
                                    @elseif(in_array($ord->order_status, ['declined', 'cancelled'])) bg-red-50 text-red-600 border border-red-200
                                    @else bg-amber-50 text-amber-600 border border-amber-200
                                    @endif">
                                    {{ $ord->order_status }}
                                </span>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600 uppercase">
                                    {{ $ord->payment_method }} ({{ $ord->payment_status }})
                                </span>
                            </div>
                        </div>

                        <div class="py-4 space-y-2">
                            @foreach($ord->items as $it)
                                <div class="flex items-center justify-between text-xs text-gray-600">
                                    <span>{{ $it->quantity }}x {{ $it->menu_name }}</span>
                                    <span class="font-semibold text-gray-800">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between text-xs text-gray-400 pt-1">
                                <span>Ongkir ({{ $ord->delivery_type }})</span>
                                <span>Rp {{ number_format($ord->delivery_fee, 0, ',', '.') }}</span>
                            </div>
                            @if($ord->voucher_code && (float) $ord->discount_amount > 0)
                                <div class="flex items-center justify-between text-xs text-emerald-600 font-semibold">
                                    <span>Diskon Voucher ({{ $ord->voucher_code }})</span>
                                    <span>- Rp {{ number_format((float) $ord->discount_amount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-400">Total Pembayaran</span>
                            <span class="text-base font-black text-brand-600">
                                Rp {{ number_format($ord->total, 0, ',', '.') }}
                            </span>
                        </div>

                        {{-- Rating & Review Section (Hanya untuk pesanan selesai / completed) --}}
                        @if($ord->order_status === \App\Models\Order::STATUS_COMPLETED)
                            <div class="mt-4 pt-4 border-t border-gray-100"
                                 x-data="{
                                     rating: {{ $ord->review?->rating ?? 0 }},
                                     hoverRating: 0,
                                     editing: false,
                                     showForm: false
                                 }">
                                @if($ord->review)
                                    {{-- Existing Review View --}}
                                    <div x-show="!editing" class="rounded-2xl bg-brand-50/60 border border-brand-100 p-4 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5">
                                                @for($s = 1; $s <= 5; $s++)
                                                    <i class="fa-solid fa-star text-sm {{ $s <= $ord->review->rating ? 'text-amber-400' : 'text-gray-300' }}"></i>
                                                @endfor
                                                <span class="ml-1 text-xs font-extrabold text-gray-800">{{ $ord->review->rating }}/5</span>
                                            </div>

                                            <div class="flex items-center gap-3">
                                                <button type="button"
                                                        @click="editing = true"
                                                        class="text-xs font-bold text-brand-600 hover:text-brand-700">
                                                    <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
                                                </button>
                                                <form method="POST"
                                                      action="{{ route('customer.reviews.destroy', $ord->review) }}"
                                                      onsubmit="return confirm('Hapus rating dan ulasan ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-bold text-red-500 hover:text-red-700">
                                                        <i class="fa-solid fa-trash mr-1"></i>Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        @if($ord->review->comment)
                                            <p class="text-xs text-gray-700 leading-relaxed">{{ $ord->review->comment }}</p>
                                        @else
                                            <p class="text-xs text-gray-400 italic">Tidak ada komentar tambahan.</p>
                                        @endif
                                    </div>

                                    {{-- Edit Existing Review Form --}}
                                    <form x-show="editing" x-cloak method="POST" action="{{ route('customer.reviews.update', $ord->review) }}" class="rounded-2xl bg-gray-50 border border-gray-200 p-4 space-y-3">
                                        @csrf
                                        @method('PUT')
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-gray-700">Edit Rating & Ulasan</span>
                                            <button type="button" @click="editing = false" class="text-xs font-semibold text-gray-400 hover:text-gray-600">Batal</button>
                                        </div>

                                        <input type="hidden" name="rating" :value="rating" required>
                                        <div class="flex items-center gap-1.5">
                                            @for($s = 1; $s <= 5; $s++)
                                                <button type="button"
                                                        @click="rating = {{ $s }}"
                                                        @mouseenter="hoverRating = {{ $s }}"
                                                        @mouseleave="hoverRating = 0"
                                                        class="text-xl transition-transform hover:scale-110 focus:outline-none">
                                                    <i class="fa-solid fa-star"
                                                       :class="(hoverRating || rating) >= {{ $s }} ? 'text-amber-400' : 'text-gray-300'"></i>
                                                </button>
                                            @endfor
                                            <span class="ml-2 text-xs font-bold text-gray-600" x-text="rating > 0 ? rating + ' / 5 Bintang' : 'Pilih bintang (wajib)'"></span>
                                        </div>

                                        <textarea name="comment"
                                                  rows="2"
                                                  placeholder="Tulis komentar tentang makanan (opsional)..."
                                                  class="w-full rounded-xl border-gray-200 text-xs text-gray-900 focus:border-brand-500 focus:ring-brand-500">{{ old('comment', $ord->review->comment) }}</textarea>

                                        <div class="flex justify-end">
                                            <button type="submit"
                                                    :disabled="rating < 1"
                                                    class="bg-brand-500 hover:bg-brand-600 disabled:opacity-50 text-white px-4 py-2 rounded-xl text-xs font-bold transition">
                                                Simpan Perubahan
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    {{-- Prompt to Give Rating --}}
                                    <div x-show="!showForm" class="flex items-center justify-between">
                                        <span class="text-xs text-gray-500">Pesanan sudah selesai. Bagaimana makanannya?</span>
                                        <button type="button"
                                                @click="showForm = true"
                                                class="border border-brand-500 text-brand-600 hover:bg-brand-500 hover:text-white px-4 py-1.5 rounded-xl text-xs font-bold transition">
                                            ★ Beri Rating
                                        </button>
                                    </div>

                                    {{-- Create New Review Form --}}
                                    <form x-show="showForm" x-cloak method="POST" action="{{ route('customer.orders.review.store', $ord) }}" class="rounded-2xl bg-brand-50/50 border border-brand-100 p-4 space-y-3">
                                        @csrf
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-gray-800">Beri Rating Pesanan Ini</span>
                                            <button type="button" @click="showForm = false" class="text-xs font-semibold text-gray-400 hover:text-gray-600">Tutup</button>
                                        </div>

                                        <input type="hidden" name="rating" :value="rating > 0 ? rating : ''" required>
                                        <div class="flex items-center gap-1.5">
                                            @for($s = 1; $s <= 5; $s++)
                                                <button type="button"
                                                        @click="rating = {{ $s }}"
                                                        @mouseenter="hoverRating = {{ $s }}"
                                                        @mouseleave="hoverRating = 0"
                                                        class="text-2xl transition-transform hover:scale-110 focus:outline-none">
                                                    <i class="fa-solid fa-star"
                                                       :class="(hoverRating || rating) >= {{ $s }} ? 'text-amber-400' : 'text-gray-300'"></i>
                                                </button>
                                            @endfor
                                            <span class="ml-2 text-xs font-bold text-gray-600" x-text="rating > 0 ? rating + ' / 5 Bintang' : 'Pilih 1-5 bintang'"></span>
                                        </div>

                                        <textarea name="comment"
                                                  rows="2"
                                                  placeholder="Ceritakan pengalaman atau rasa makanannya (opsional)..."
                                                  class="w-full rounded-xl border-gray-200 bg-white text-xs text-gray-900 focus:border-brand-500 focus:ring-brand-500"></textarea>

                                        <div class="flex justify-end">
                                            <button type="submit"
                                                    :disabled="rating < 1"
                                                    class="bg-brand-500 hover:bg-brand-600 disabled:opacity-50 text-white px-5 py-2 rounded-xl text-xs font-bold transition">
                                                Kirim Rating
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
