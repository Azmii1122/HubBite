<x-seller-layout title="Reviews & Ratings - HubBite Seller">
    <div class="p-6 lg:p-8 max-w-6xl mx-auto space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-text-primary tracking-tight">Reviews &amp; Ratings</h1>
                <p class="text-sm text-text-secondary mt-0.5">
                    Pantau semua ulasan dan rating bintang dari pembeli untuk {{ $store->store_name }}
                </p>
            </div>
            <div class="inline-flex items-center gap-2 bg-white border border-border rounded-xl px-4 py-2 text-xs font-bold text-text-secondary">
                <span class="text-amber-500 text-base">★</span>
                <span class="text-text-primary text-sm font-extrabold">{{ number_format($averageRating, 1) }}</span>
                <span>({{ $totalReviews }} ulasan)</span>
            </div>
        </div>

        {{-- Summary & Star Distribution --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Average Rating Card --}}
            <div class="lg:col-span-4 bg-white rounded-2xl border border-border p-6 flex flex-col justify-center items-center text-center space-y-2">
                <span class="text-xs font-bold uppercase tracking-wider text-text-secondary">Rata-Rata Rating Toko</span>
                <div class="text-5xl font-black text-text-primary">{{ number_format($averageRating, 1) }}</div>
                <div class="flex items-center gap-1 text-amber-400 text-lg">
                    @for($s = 1; $s <= 5; $s++)
                        <span>{{ $s <= round($averageRating) ? '★' : '☆' }}</span>
                    @endfor
                </div>
                <p class="text-xs text-text-secondary">Berdasarkan {{ $totalReviews }} ulasan pembeli</p>
            </div>

            {{-- Star Breakdown Card --}}
            <div class="lg:col-span-8 bg-white rounded-2xl border border-border p-6 space-y-3">
                <h2 class="text-sm font-bold text-text-primary">Distribusi Bintang</h2>
                <div class="space-y-2.5">
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $count = $starCounts[$star] ?? 0;
                            $percent = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
                        @endphp
                        <a href="{{ route('seller.reviews.index', array_filter(['rating' => $star, 'search' => $search])) }}"
                           class="flex items-center gap-3 group">
                            <span class="w-14 text-xs font-bold text-text-secondary group-hover:text-hubbite shrink-0">{{ $star }} Bintang</span>
                            <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-hubbite rounded-full transition-all" style="width: {{ $percent }}%"></div>
                            </div>
                            <span class="w-12 text-right text-xs font-bold text-text-primary shrink-0">{{ $count }}</span>
                        </a>
                    @endfor
                </div>
            </div>
        </div>

        {{-- Filter & Search --}}
        <div class="bg-white rounded-2xl border border-border p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('seller.reviews.index', array_filter(['search' => $search])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $selectedRating === 'all' ? 'bg-hubbite text-white' : 'bg-gray-100 text-text-secondary hover:bg-gray-200' }}">
                    Semua ({{ $totalReviews }})
                </a>
                @for($star = 5; $star >= 1; $star--)
                    <a href="{{ route('seller.reviews.index', array_filter(['rating' => $star, 'search' => $search])) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $selectedRating === (string) $star ? 'bg-hubbite text-white' : 'bg-gray-100 text-text-secondary hover:bg-gray-200' }}">
                        ★ {{ $star }} ({{ $starCounts[$star] ?? 0 }})
                    </a>
                @endfor
            </div>

            <form method="GET" action="{{ route('seller.reviews.index') }}" class="flex items-center gap-2 w-full md:w-auto">
                @if($selectedRating !== 'all')
                    <input type="hidden" name="rating" value="{{ $selectedRating }}">
                @endif
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari pembeli, komentar, atau kode order..."
                       class="w-full md:w-64 rounded-xl border-border text-xs px-3.5 py-2 focus:border-hubbite focus:ring-hubbite">
                <button type="submit" class="bg-hubbite hover:bg-hubbite-dark text-white px-4 py-2 rounded-xl text-xs font-bold shrink-0 transition">
                    Cari
                </button>
            </form>
        </div>

        {{-- Reviews List --}}
        @if($reviews->isEmpty())
            <div class="bg-white rounded-2xl border border-border p-12 text-center space-y-2">
                <div class="text-4xl text-amber-300">★</div>
                <h3 class="text-base font-bold text-text-primary">Belum Ada Ulasan</h3>
                <p class="text-xs text-text-secondary">
                    Ulasan dan rating dari pembeli yang menyelesaikan pesanan akan otomatis muncul di halaman ini.
                </p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($reviews as $review)
                    <div class="bg-white rounded-2xl border border-border p-5 space-y-3 hover:border-brand-200 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-hubbite-light text-hubbite font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($review->buyer?->username ?? 'P', 0, 2)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-text-primary">{{ $review->buyer?->username ?? 'Pembeli HubBite' }}</p>
                                    <p class="text-xs text-text-secondary">
                                        Order <span class="font-mono font-semibold">{{ $review->order?->order_code ?? '-' }}</span>
                                        &bull; {{ $review->created_at?->format('d M Y, H:i') }} WIB
                                    </p>
                                </div>
                            </div>

                            <div class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full self-start sm:self-center">
                                @for($s = 1; $s <= 5; $s++)
                                    <span class="text-sm {{ $s <= $review->rating ? 'text-amber-400' : 'text-gray-300' }}">★</span>
                                @endfor
                                <span class="ml-1 text-xs font-extrabold text-amber-700">{{ $review->rating }}/5</span>
                            </div>
                        </div>

                        @if($review->comment)
                            <p class="text-sm text-text-primary leading-relaxed bg-gray-50 rounded-xl px-4 py-3">
                                "{{ $review->comment }}"
                            </p>
                        @else
                            <p class="text-xs text-text-secondary italic">Pembeli memberikan rating tanpa komentar tertulis.</p>
                        @endif

                        @if($review->order && $review->order->items->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[11px] font-semibold text-text-secondary mr-1">Menu dipesan:</span>
                                @foreach($review->order->items as $item)
                                    <span class="px-2.5 py-0.5 rounded-lg bg-hubbite-light text-hubbite-dark text-[11px] font-bold">
                                        {{ $item->quantity }}x {{ $item->menu_name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</x-seller-layout>
