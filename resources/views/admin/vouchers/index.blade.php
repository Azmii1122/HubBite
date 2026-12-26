@extends('layouts.admin')

@section('title', 'Manajemen Voucher')

@section('content')
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200 text-orange-600 text-xs font-bold mb-2">
                <span>Promo & Diskon</span>
            </div>
            <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Manajemen Voucher</h1>
            <p class="text-sm text-gray-500 mt-1">Generate kode voucher baru, pantau voucher aktif maupun tidak aktif, atur toggle aktivasi, edit, atau hapus voucher.</p>
        </div>

        <a href="{{ route('admin.vouchers.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-orange-500 hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm shadow-orange-500/20 transition shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Generate Voucher Baru</span>
        </a>
    </div>

    <!-- Summary Filter Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <a href="{{ route('admin.vouchers.index', ['status' => 'semua', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'semua' ? 'border-orange-500 ring-2 ring-orange-500/10' : 'border-gray-200 hover:border-orange-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Voucher</span>
                <span class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center font-bold text-sm">All</span>
            </div>
            <p class="text-2xl font-extrabold text-gray-900 mt-3">{{ $statusCounts['semua'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Seluruh kode voucher di database</p>
        </a>

        <a href="{{ route('admin.vouchers.index', ['status' => 'active', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'active' ? 'border-emerald-500 ring-2 ring-emerald-500/10' : 'border-gray-200 hover:border-emerald-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Voucher Masih Aktif</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">ON</span>
            </div>
            <p class="text-2xl font-extrabold text-emerald-600 mt-3">{{ $statusCounts['active'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Aktif, berlaku, dan kuota tersedia</p>
        </a>

        <a href="{{ route('admin.vouchers.index', ['status' => 'inactive', 'search' => $search]) }}"
           class="bg-white rounded-2xl p-5 border {{ $selectedStatus === 'inactive' ? 'border-rose-500 ring-2 ring-rose-500/10' : 'border-gray-200 hover:border-rose-300' }} shadow-sm transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Voucher Tidak Aktif</span>
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm">OFF</span>
            </div>
            <p class="text-2xl font-extrabold text-rose-600 mt-3">{{ $statusCounts['inactive'] ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-1">Nonaktif, kedaluwarsa, terjadwal, atau habis</p>
        </a>
    </div>

    <!-- Search & Status Filter Toolbar -->
    <div class="bg-white rounded-2xl border border-gray-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('admin.vouchers.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
            <div class="relative flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari berdasarkan kode voucher, nama promo, atau deskripsi..."
                       class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:border-orange-500 focus:outline-none transition">
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select name="status"
                        onchange="this.form.submit()"
                        class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-semibold text-gray-700 focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                    <option value="semua" {{ $selectedStatus === 'semua' ? 'selected' : '' }}>
                        Semua Voucher ({{ $statusCounts['semua'] ?? 0 }})
                    </option>
                    <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>
                        Masih Aktif ({{ $statusCounts['active'] ?? 0 }})
                    </option>
                    <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>
                        Tidak Aktif ({{ $statusCounts['inactive'] ?? 0 }})
                    </option>
                </select>

                <button type="submit"
                        class="px-5 py-2.5 bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold rounded-xl transition">
                    Cari
                </button>

                @if($search !== '' || $selectedStatus !== 'semua')
                    <a href="{{ route('admin.vouchers.index') }}"
                       class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-semibold rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Vouchers Table -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Kode & Nama Voucher</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nilai Diskon</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Kuota & Berlaku</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Toggle Aktif</th>
                        <th class="px-6 py-3.5 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($vouchers as $voucher)
                        @php
                            $effectiveStatus = $voucher->effectiveStatus();
                            $badgeStyle = match($effectiveStatus) {
                                'active' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                'expired' => 'bg-red-100 text-red-700 border-red-200',
                                'scheduled' => 'bg-blue-100 text-blue-700 border-blue-200',
                                'exhausted' => 'bg-amber-100 text-amber-700 border-amber-200',
                                default => 'bg-gray-100 text-gray-600 border-gray-200',
                            };
                        @endphp
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 font-mono text-xs font-extrabold text-orange-700 tracking-wide">
                                        {{ $voucher->code }}
                                    </span>
                                    <button type="button"
                                            onclick="copyVoucherCode(@js($voucher->code), this)"
                                            class="px-2 py-1 rounded-md bg-gray-100 hover:bg-gray-200 text-[11px] font-bold text-gray-600 transition"
                                            title="Salin kode voucher">
                                        Salin
                                    </button>
                                </div>
                                <p class="text-sm font-bold text-gray-900 mt-1.5">{{ $voucher->name }}</p>
                                @if($voucher->description)
                                    <p class="text-xs text-gray-500 mt-0.5 line-clamp-1">{{ $voucher->description }}</p>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm font-extrabold text-gray-900">{{ $voucher->formattedDiscount() }}</span>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Min. belanja Rp {{ number_format((float) $voucher->min_order_amount, 0, ',', '.') }}
                                </p>
                                @if($voucher->discount_type === \App\Models\Voucher::TYPE_PERCENTAGE && $voucher->max_discount !== null)
                                    <p class="text-[11px] text-orange-600 font-semibold mt-0.5">
                                        Maks. Rp {{ number_format((float) $voucher->max_discount, 0, ',', '.') }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600">
                                <p class="font-bold text-gray-800">
                                    Kuota: {{ $voucher->used_count }} / {{ $voucher->usage_limit ?? '∞' }}
                                </p>
                                <p class="text-[11px] text-gray-500 mt-1">
                                    @if($voucher->starts_at || $voucher->expires_at)
                                        {{ $voucher->starts_at ? $voucher->starts_at->format('d M Y H:i') : 'Sekarang' }}
                                        &ndash;
                                        {{ $voucher->expires_at ? $voucher->expires_at->format('d M Y H:i') : 'Selamanya' }}
                                    @else
                                        Tanpa batas waktu
                                    @endif
                                </p>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border uppercase {{ $badgeStyle }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $effectiveStatus === 'active' ? 'bg-emerald-500' : 'bg-current opacity-60' }}"></span>
                                    {{ $voucher->effectiveStatusLabel() }}
                                </span>
                                @if($voucher->is_active && $effectiveStatus !== 'active')
                                    <span class="block text-[11px] text-gray-400 mt-1">
                                        Toggle ON ({{ strtolower($voucher->effectiveStatusLabel()) }})
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <form method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}" class="inline-flex items-center justify-center">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            role="switch"
                                            aria-checked="{{ $voucher->is_active ? 'true' : 'false' }}"
                                            aria-label="Toggle status aktif voucher {{ $voucher->code }}"
                                            class="inline-flex items-center gap-2.5 group focus:outline-none">
                                        <span class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out {{ $voucher->is_active ? 'bg-emerald-500 group-hover:bg-emerald-600' : 'bg-gray-300 group-hover:bg-gray-400' }}">
                                            <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out {{ $voucher->is_active ? 'translate-x-5' : 'translate-x-0' }}"></span>
                                        </span>
                                        <span class="text-xs font-bold {{ $voucher->is_active ? 'text-emerald-700' : 'text-gray-500' }}">
                                            {{ $voucher->is_active ? 'ON' : 'OFF' }}
                                        </span>
                                    </button>
                                </form>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ route('admin.vouchers.edit', $voucher) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold transition">
                                        Edit
                                    </a>

                                    <button type="button"
                                            onclick="openDeleteVoucherModal(@js($voucher->code), @js($voucher->name), @js(route('admin.vouchers.destroy', $voucher)))"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 font-bold transition">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="max-w-sm mx-auto">
                                    <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center mx-auto mb-3 font-extrabold">
                                        %
                                    </div>
                                    <p class="text-sm font-bold text-gray-800">Belum ada voucher ditemukan</p>
                                    <p class="text-xs text-gray-400 mt-1">Klik tombol <strong>Generate Voucher Baru</strong> untuk membuat kode promo pertama atau ubah filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vouchers->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                {{ $vouchers->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Konfirmasi Hapus Voucher -->
    <div id="deleteVoucherModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center font-extrabold text-lg mb-4">
                !
            </div>
            <h3 class="text-lg font-extrabold text-gray-900">Hapus Voucher?</h3>
            <p class="text-sm text-gray-500 mt-1">
                Apakah Anda yakin ingin menghapus voucher <span id="deleteVoucherLabel" class="font-bold text-gray-900"></span>? Data akan dihapus permanen dari database.
            </p>

            <form id="deleteVoucherForm" method="POST" class="mt-6 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button"
                        onclick="closeDeleteVoucherModal()"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-bold shadow-sm transition">
                    Ya, Hapus Voucher
                </button>
            </form>
        </div>
    </div>

    <script>
        function openDeleteVoucherModal(code, name, actionUrl) {
            document.getElementById('deleteVoucherLabel').textContent = code + ' (' + name + ')';
            document.getElementById('deleteVoucherForm').setAttribute('action', actionUrl);
            const modal = document.getElementById('deleteVoucherModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDeleteVoucherModal() {
            const modal = document.getElementById('deleteVoucherModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function copyVoucherCode(code, btn) {
            if (!navigator.clipboard) {
                return;
            }

            navigator.clipboard.writeText(code).then(function () {
                const originalText = btn.textContent;
                btn.textContent = 'Tersalin!';
                setTimeout(function () {
                    btn.textContent = originalText;
                }, 1200);
            });
        }
    </script>
@endsection
